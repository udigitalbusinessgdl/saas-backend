<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Location;
use App\Models\User;
use App\Services\User\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $service) {}

    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        // Trae users del tenant activo (a través de tenant_users) con su role.
        $tenantUsers = tenant()->tenantUsers()
            ->with(['user', 'location'])
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->get();

        $hasLocations = Location::query()->exists();

        return view('admin.users.index', compact('tenantUsers', 'hasLocations'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $locations    = Location::query()->orderBy('sort_order')->get();
        $allowedRoles = $this->allowedRolesForCaller();

        return view('admin.users.create', compact('locations', 'allowedRoles'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data     = $request->validated();
        $role     = UserRole::from($data['role']);
        $password = $this->resolvePassword($data);

        try {
            $user = $this->service->createTenantUser(
                tenant: tenant(),
                data: [
                    'name'     => $data['name'],
                    'email'    => $data['email'],
                    'password' => $password,
                ],
                role: $role,
                locationId: $data['location_id'] ?? null,
                createdBy: $request->user(),
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.credentials', $user)
            ->with('generated_credentials', [
                'email'    => $user->email,
                'password' => $password,
                'mode'     => 'created',
            ]);
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $tenantUser   = $user->tenantUsers()->where('tenant_id', tenant()->id)->firstOrFail();
        $locations    = Location::query()->orderBy('sort_order')->get();
        $allowedRoles = $this->allowedRolesForCaller();

        return view('admin.users.edit', compact('user', 'tenantUser', 'locations', 'allowedRoles'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data       = $request->validated();
        $tenantUser = $user->tenantUsers()->where('tenant_id', tenant()->id)->firstOrFail();
        $newRole    = UserRole::from($data['role']);

        try {
            $this->service->updateUserBasics($user, [
                'name'  => $data['name'],
                'email' => $data['email'],
            ]);

            $this->service->updateTenantUserRole(
                tenantUser: $tenantUser,
                newRole: $newRole,
                locationId: $data['location_id'] ?? null,
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Usuario {$user->name} actualizado.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        try {
            $this->service->removeUserFromTenant($user, tenant());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Usuario {$user->name} eliminado.");
    }

    public function resetPasswordForm(User $user): View
    {
        $this->authorize('resetPassword', $user);

        return view('admin.users.reset-password', compact('user'));
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $data     = $request->validated();
        $password = $this->resolvePassword($data);

        try {
            $this->service->resetPassword($user, $password);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.users.credentials', $user)
            ->with('generated_credentials', [
                'email'    => $user->email,
                'password' => $password,
                'mode'     => 'reset',
            ]);
    }

    public function showCredentials(User $user): View|RedirectResponse
    {
        $this->authorize('view', $user);

        $creds = session('generated_credentials');

        if (! $creds || ($creds['email'] ?? null) !== $user->email) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'Las credenciales ya no están disponibles. Si necesitas la password, resetéala desde el listado de usuarios.');
        }

        return view('admin.users.credentials', [
            'user'  => $user,
            'creds' => $creds,
        ]);
    }

    /**
     * Resuelve la password según el modo elegido por el admin.
     */
    private function resolvePassword(array $data): string
    {
        return $data['password_mode'] === 'generate'
            ? $this->service->generatePassword()
            : $data['password'];
    }

    /**
     * Roles que el caller puede asignar (owner solo si caller es owner o
     * super-admin; admin puede asignar admin y abajo).
     */
    private function allowedRolesForCaller(): array
    {
        $caller   = auth()->user();
        $callerTU = $caller?->currentTenantUser();

        if ($caller?->isSuperAdmin() || $callerTU?->isOwner()) {
            return UserRole::cases();
        }

        return array_filter(UserRole::cases(), fn ($r) => $r !== UserRole::Owner);
    }
}
