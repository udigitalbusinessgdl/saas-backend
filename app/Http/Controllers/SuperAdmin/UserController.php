<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\ResetSuperAdminPasswordRequest;
use App\Http\Requests\SuperAdmin\StoreSuperAdminRequest;
use App\Http\Requests\SuperAdmin\UpdateSuperAdminRequest;
use App\Models\User;
use App\Services\User\UserManagementService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(private readonly UserManagementService $service) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'active');   // active | archived

        $superAdmins = User::where('is_super_admin', true)
            ->when($filter === 'active',   fn ($q) => $q->whereNull('deleted_at'))
            ->when($filter === 'archived', fn ($q) => $q->onlyTrashed())
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'active'   => User::where('is_super_admin', true)->whereNull('deleted_at')->count(),
            'archived' => User::where('is_super_admin', true)->onlyTrashed()->count(),
        ];

        return view('super-admin.users.index', compact('superAdmins', 'counts', 'filter'));
    }

    public function create(): View
    {
        return view('super-admin.users.create');
    }

    public function store(StoreSuperAdminRequest $request): RedirectResponse
    {
        $data     = $request->validated();
        $password = $this->resolvePassword($data);

        $user = $this->service->createSuperAdmin([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $password,
        ], createdBy: $request->user());

        return redirect()
            ->route('super-admin.users.credentials', $user)
            ->with('generated_credentials', [
                'email'    => $user->email,
                'password' => $password,
                'mode'     => 'created',
            ]);
    }

    public function edit(User $user): View
    {
        $this->ensureIsSuperAdmin($user);

        return view('super-admin.users.edit', compact('user'));
    }

    public function update(UpdateSuperAdminRequest $request, User $user): RedirectResponse
    {
        $this->ensureIsSuperAdmin($user);

        $user->update(['name' => $request->validated('name')]);

        return redirect()
            ->route('super-admin.users.index')
            ->with('success', "Super-admin {$user->name} actualizado.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->ensureIsSuperAdmin($user);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'No puedes eliminarte a ti mismo.');
        }

        try {
            $this->service->removeSuperAdmin($user);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('super-admin.users.index')
            ->with('success', "Super-admin {$user->name} archivado.");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->ensureIsSuperAdmin($user);

        $this->service->restoreSuperAdmin($user);

        return redirect()
            ->route('super-admin.users.index')
            ->with('success', "Super-admin {$user->name} restaurado.");
    }

    /**
     * Hard-delete: libera el email del soft-deleted. Solo para super-admin
     * que ya está archivado y nunca se va a restaurar.
     */
    public function forceDelete(int $id): RedirectResponse
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->ensureIsSuperAdmin($user);

        if (! $user->trashed()) {
            return back()->with('error', 'Solo puedes eliminar permanentemente super-admins archivados.');
        }

        $email = $user->email;
        $this->service->forceDeleteUser($user);

        return redirect()
            ->route('super-admin.users.index', ['filter' => 'archived'])
            ->with('success', "Super-admin con email {$email} eliminado permanentemente.");
    }

    public function resetPasswordForm(User $user): View
    {
        $this->ensureIsSuperAdmin($user);

        if ($user->hasLoggedIn()) {
            abort(403, 'Este super-admin ya inició sesión. Solo él puede cambiar su password.');
        }

        return view('super-admin.users.reset-password', compact('user'));
    }

    public function resetPassword(ResetSuperAdminPasswordRequest $request, User $user): RedirectResponse
    {
        $this->ensureIsSuperAdmin($user);

        $data     = $request->validated();
        $password = $this->resolvePassword($data);

        try {
            $this->service->resetPassword($user, $password);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('super-admin.users.credentials', $user)
            ->with('generated_credentials', [
                'email'    => $user->email,
                'password' => $password,
                'mode'     => 'reset',
            ]);
    }

    public function showCredentials(User $user): View|RedirectResponse
    {
        $this->ensureIsSuperAdmin($user);

        $creds = session('generated_credentials');

        if (! $creds || ($creds['email'] ?? null) !== $user->email) {
            return redirect()
                ->route('super-admin.users.index')
                ->with('error', 'Las credenciales ya no están disponibles.');
        }

        return view('super-admin.users.credentials', [
            'user'  => $user,
            'creds' => $creds,
        ]);
    }

    private function resolvePassword(array $data): string
    {
        return $data['password_mode'] === 'generate'
            ? $this->service->generatePassword()
            : $data['password'];
    }

    private function ensureIsSuperAdmin(User $user): void
    {
        if (! $user->isSuperAdmin()) {
            abort(404);
        }
    }
}
