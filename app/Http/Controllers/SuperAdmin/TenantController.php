<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreTenantRequest;
use App\Http\Requests\SuperAdmin\UpdateTenantRequest;
use App\Mail\TenantWelcomeMail;
use App\Models\Tenant;
use App\Services\Tenant\TenantBrandingService;
use App\Services\User\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly TenantBrandingService $branding,
    ) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'all');
        $query  = $request->query('q');

        $tenants = Tenant::withTrashed()
            ->withCount('tenantUsers')
            ->when($filter === 'active',    fn ($q) => $q->whereNull('deleted_at')->where('status', 'active'))
            ->when($filter === 'suspended', fn ($q) => $q->whereNull('deleted_at')->where('status', 'suspended'))
            ->when($filter === 'cancelled', fn ($q) => $q->whereNull('deleted_at')->where('status', 'cancelled'))
            ->when($filter === 'archived',  fn ($q) => $q->whereNotNull('deleted_at'))
            ->when($query, fn ($q, $term) => $q->where(function ($w) use ($term) {
                $w->where('name', 'like', "%{$term}%")
                  ->orWhere('slug', 'like', "%{$term}%");
            }))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'all'       => Tenant::withTrashed()->count(),
            'active'    => Tenant::where('status', 'active')->count(),
            'suspended' => Tenant::where('status', 'suspended')->count(),
            'cancelled' => Tenant::where('status', 'cancelled')->count(),
            'archived'  => Tenant::onlyTrashed()->count(),
        ];

        return view('super-admin.tenants.index', compact('tenants', 'counts', 'filter', 'query'));
    }

    public function create(): View
    {
        return view('super-admin.tenants.create');
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $adminPassword = $data['admin_password_mode'] === 'generate'
            ? $this->users->generatePassword()
            : $data['admin_password'];

        // Tenant + admin user + tenant_users pivote en una transacción.
        // Si algo falla, rollback y nada queda inconsistente.
        // El upload del logo y el envío del correo de bienvenida quedan FUERA
        // de la transacción: si fallan, el tenant ya existe y no queremos un
        // rollback que borre la cuenta — flagear errores no críticos al user.
        $result = DB::transaction(function () use ($data, $adminPassword, $request) {
            $tenant = Tenant::create([
                'slug'              => $data['slug'],
                'name'              => $data['name'],
                'status'            => $data['status'],
                'primary_color'     => $data['primary_color'],
                'accent_color'      => $data['accent_color'],
                'default_currency'  => $data['default_currency'] ?? config('currencies.default', 'MXN'),
                'enabled_modules'   => $this->sanitizedModules($data['enabled_modules'] ?? []),
                'supported_locales' => $data['supported_locales'],
                'default_locale'    => $data['default_locale'],
            ]);

            // Sincroniza tipos de producto asignados al tenant (vía pivote).
            // Tenant nuevo: sin productos previos, sync directo.
            $tenant->productTypes()->sync($data['product_type_ids'] ?? []);

            // Tipos de lead y cita: modelo B (0 o 1 tipo activo por tenant).
            // El sync con array vacío desasigna; con [id] asigna el único activo.
            $tenant->leadTypes()->sync(array_filter([$data['lead_type_id'] ?? null]));
            $tenant->appointmentTypes()->sync(array_filter([$data['appointment_type_id'] ?? null]));

            $adminUser = $this->users->createTenantUser(
                tenant: $tenant,
                data: [
                    'name'     => $data['admin_name'],
                    'email'    => $data['admin_email'],
                    'password' => $adminPassword,
                ],
                role: UserRole::Admin,
                createdBy: $request->user(),
            );

            return ['tenant' => $tenant, 'admin' => $adminUser];
        });

        if ($request->hasFile('logo_file')) {
            $this->branding->uploadLogo($result['tenant'], $request->file('logo_file'));
        }

        // Correo de bienvenida via mailer del SISTEMA (no del tenant — el
        // tenant aún no tiene SMTP configurado). Si fue password generada va
        // incluida; si fue manual, solo URL de acceso.
        // Defensive: el envío es best-effort. Si falla, el super-admin todavía
        // ve las credenciales en la pantalla siguiente y puede reenviar manual.
        $this->sendWelcomeEmail(
            tenant: $result['tenant'],
            adminUser: $result['admin'],
            generatedPassword: $data['admin_password_mode'] === 'generate' ? $adminPassword : null,
        );

        return redirect()
            ->route('super-admin.tenants.credentials', $result['tenant'])
            ->with('generated_credentials', [
                'tenant_name' => $result['tenant']->name,
                'tenant_slug' => $result['tenant']->slug,
                'admin_name'  => $result['admin']->name,
                'email'       => $result['admin']->email,
                'password'    => $adminPassword,
            ]);
    }

    public function showCredentials(Tenant $tenant): View|RedirectResponse
    {
        $creds = session('generated_credentials');

        if (! $creds || ($creds['tenant_slug'] ?? null) !== $tenant->slug) {
            return redirect()
                ->route('super-admin.tenants.index')
                ->with('error', 'Las credenciales del admin ya no están disponibles.');
        }

        return view('super-admin.tenants.credentials', compact('tenant', 'creds'));
    }

    public function edit(Tenant $tenant): View
    {
        return view('super-admin.tenants.edit', compact('tenant'));
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validated();

        // Política: no se puede DESASIGNAR un tipo si el tenant tiene productos
        // de ese tipo. Si se intenta, devolvemos error con detalle.
        $newTypeIds      = collect($data['product_type_ids'] ?? [])->map(fn ($id) => (int) $id)->all();
        $currentTypeIds  = $tenant->productTypes()->pluck('product_types.id')->all();
        $removingTypeIds = array_diff($currentTypeIds, $newTypeIds);

        if (! empty($removingTypeIds)) {
            $blockedTypeIds = \App\Models\Product::query()
                ->where('tenant_id', $tenant->id)
                ->whereIn('product_type_id', $removingTypeIds)
                ->pluck('product_type_id')
                ->unique()
                ->values()
                ->all();

            if (! empty($blockedTypeIds)) {
                $blockedLabels = \App\Models\ProductType::whereIn('id', $blockedTypeIds)
                    ->pluck('label')->join(', ');

                return back()
                    ->withInput()
                    ->withErrors(['product_type_ids' =>
                        "No puedes desasignar el tipo: {$blockedLabels}. ".
                        "Hay productos del tenant con ese tipo. Borra/archiva los productos primero."]);
            }
        }

        // Campos básicos (sin logo_url; el branding service lo persiste).
        // Nota i18n: quitar un locale de supported_locales NO borra las
        // traducciones de esa entidad — quedan en DB inactivas y reaparecen
        // si se reactiva el locale (decisión soft documentada en ADR 0017).
        $tenant->update([
            'slug'              => $data['slug'],
            'name'              => $data['name'],
            'status'            => $data['status'],
            'primary_color'     => $data['primary_color'],
            'accent_color'      => $data['accent_color'],
            'default_currency'  => $data['default_currency'] ?? $tenant->default_currency,
            'enabled_modules'   => $this->sanitizedModules($data['enabled_modules'] ?? []),
            'supported_locales' => $data['supported_locales'],
            'default_locale'    => $data['default_locale'],
        ]);

        // Sincroniza tipos asignados después de validar bloqueo.
        $tenant->productTypes()->sync($newTypeIds);

        // ── Lead/Appointment types: misma política de bloqueo de desasignación ──
        $newLeadTypeId        = $data['lead_type_id'] ?? null;
        $currentLeadTypeId    = $tenant->leadTypes()->value('lead_types.id');
        if ($currentLeadTypeId && $currentLeadTypeId !== (int) $newLeadTypeId) {
            $blocked = \App\Models\Lead::where('tenant_id', $tenant->id)
                ->where('lead_type_id', $currentLeadTypeId)
                ->exists();
            if ($blocked) {
                $label = \App\Models\LeadType::whereKey($currentLeadTypeId)->value('label');
                return back()->withInput()->withErrors(['lead_type_id' =>
                    "No puedes desasignar el tipo de lead '{$label}': hay leads del tenant con ese tipo."]);
            }
        }

        $newAppointmentTypeId        = $data['appointment_type_id'] ?? null;
        $currentAppointmentTypeId    = $tenant->appointmentTypes()->value('appointment_types.id');
        if ($currentAppointmentTypeId && $currentAppointmentTypeId !== (int) $newAppointmentTypeId) {
            $blocked = \App\Models\Appointment::where('tenant_id', $tenant->id)
                ->where('appointment_type_id', $currentAppointmentTypeId)
                ->exists();
            if ($blocked) {
                $label = \App\Models\AppointmentType::whereKey($currentAppointmentTypeId)->value('label');
                return back()->withInput()->withErrors(['appointment_type_id' =>
                    "No puedes desasignar el tipo de cita '{$label}': hay citas del tenant con ese tipo."]);
            }
        }

        $tenant->leadTypes()->sync(array_filter([$newLeadTypeId]));
        $tenant->appointmentTypes()->sync(array_filter([$newAppointmentTypeId]));

        // Orden importante: si llegan ambos `logo_file` y `remove_logo=1`, el
        // upload prevalece — el service borra el viejo automáticamente. Si
        // solo llega `remove_logo`, se borra y queda sin logo.
        if ($request->hasFile('logo_file')) {
            $this->branding->uploadLogo($tenant, $request->file('logo_file'));
        } elseif ($request->boolean('remove_logo')) {
            $this->branding->removeLogo($tenant);
        }

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('success', "Tenant '{$tenant->name}' actualizado.");
    }

    public function suspend(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'suspended']);

        return back()->with('success', "Tenant '{$tenant->name}' suspendido.");
    }

    public function activate(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'active']);

        return back()->with('success', "Tenant '{$tenant->name}' reactivado.");
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['status' => 'cancelled']);
        $tenant->delete();

        return redirect()
            ->route('super-admin.tenants.index')
            ->with('success', "Tenant '{$tenant->name}' archivado (soft delete).");
    }

    public function restore(int $id): RedirectResponse
    {
        $tenant = Tenant::withTrashed()->findOrFail($id);
        $tenant->restore();
        $tenant->update(['status' => 'active']);

        return back()->with('success', "Tenant '{$tenant->name}' restaurado.");
    }

    /**
     * Filtra slugs contra el catálogo y deduplica. Defensa adicional: el
     * FormRequest ya valida el `Rule::in`, pero esto blinda contra cambios
     * futuros en validación.
     */
    private function sanitizedModules(array $slugs): array
    {
        $allowed = array_keys(config('modules.modules', []));

        return array_values(array_unique(array_intersect($slugs, $allowed)));
    }

    /**
     * Envía el correo de bienvenida al admin del tenant. No bloqueante:
     * si falla, el super-admin puede ver las credenciales en pantalla y
     * reenviar manual desde la lista de usuarios.
     */
    private function sendWelcomeEmail(Tenant $tenant, $adminUser, ?string $generatedPassword): void
    {
        try {
            Mail::to($adminUser->email)->send(new TenantWelcomeMail(
                tenant: $tenant,
                adminUser: $adminUser,
                generatedPassword: $generatedPassword,
                loginUrl: route('admin.login'),
            ));
        } catch (\Throwable $e) {
            Log::warning('TenantController: no se pudo enviar correo de bienvenida', [
                'tenant_id' => $tenant->id,
                'admin_id'  => $adminUser->id,
                'error'     => $e->getMessage(),
            ]);
        }
    }
}
