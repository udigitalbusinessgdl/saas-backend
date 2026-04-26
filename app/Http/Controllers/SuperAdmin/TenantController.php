<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\StoreTenantRequest;
use App\Http\Requests\SuperAdmin\UpdateTenantRequest;
use App\Models\Tenant;
use App\Services\User\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(private readonly UserManagementService $users) {}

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
        $result = DB::transaction(function () use ($data, $adminPassword, $request) {
            $tenant = Tenant::create([
                'slug'          => $data['slug'],
                'name'          => $data['name'],
                'status'        => $data['status'],
                'primary_color' => $data['primary_color'],
                'accent_color'  => $data['accent_color'],
                'logo_url'      => $data['logo_url'] ?? null,
            ]);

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
        $tenant->update($request->validated());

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
}
