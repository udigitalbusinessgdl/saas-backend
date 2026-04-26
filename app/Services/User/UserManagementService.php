<?php

namespace App\Services\User;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Encapsula creación, edición y eliminación de users tanto para super-admin
 * como para tenant-admin.
 *
 * Reglas de negocio críticas centralizadas aquí (no en controllers):
 *   - lastOwnerProtection: tenant siempre tiene ≥ 1 owner activo
 *   - lastSuperAdminProtection: sistema siempre tiene ≥ 1 super-admin
 *   - resetPasswordOnlyBeforeFirstLogin: la regla de oro de seguridad
 *   - locationAdminRequiresLocation: validación de consistencia de role/location
 */
class UserManagementService
{
    /**
     * Genera password aleatoria de 15 chars con al menos una mayúscula,
     * minúscula, número y símbolo. Usa Str::password() de Laravel 10+.
     */
    public function generatePassword(int $length = 15): string
    {
        return Str::password(
            length: $length,
            letters: true,
            numbers: true,
            symbols: true,
            spaces: false,
        );
    }

    /**
     * Crea un super-admin (sin tenant asociado).
     */
    public function createSuperAdmin(array $data, ?User $createdBy = null): User
    {
        return User::create([
            'name'           => $data['name'],
            'email'          => $data['email'],
            'password'       => Hash::make($data['password']),
            'is_super_admin' => true,
            'created_by'     => $createdBy?->id,
        ]);
    }

    /**
     * Crea un user dentro de un tenant con el rol y (si aplica) location dados.
     * Valida que location_admin tenga location_id, y que el location pertenezca
     * al tenant.
     */
    public function createTenantUser(
        Tenant $tenant,
        array $data,
        UserRole $role,
        ?int $locationId = null,
        ?User $createdBy = null,
    ): User {
        $this->assertLocationConsistency($tenant, $role, $locationId);

        return DB::transaction(function () use ($tenant, $data, $role, $locationId, $createdBy): User {
            $user = User::create([
                'name'           => $data['name'],
                'email'          => $data['email'],
                'password'       => Hash::make($data['password']),
                'is_super_admin' => false,
                'created_by'     => $createdBy?->id,
            ]);

            TenantUser::create([
                'tenant_id'   => $tenant->id,
                'user_id'     => $user->id,
                'role'        => $role->value,
                'location_id' => $role === UserRole::LocationAdmin ? $locationId : null,
            ]);

            return $user;
        });
    }

    /**
     * Actualiza nombre + (opcional) email. NO actualiza password — eso es
     * resetPassword (admin) o changeOwnPassword (user).
     */
    public function updateUserBasics(User $user, array $data): void
    {
        $attrs = ['name' => $data['name']];

        if (array_key_exists('email', $data) && $data['email'] !== $user->email) {
            $attrs['email'] = $data['email'];
        }

        $user->update($attrs);
    }

    /**
     * Cambia el rol y/o location asignado de un user en un tenant.
     */
    public function updateTenantUserRole(
        TenantUser $tenantUser,
        UserRole $newRole,
        ?int $locationId = null,
    ): void {
        $this->assertLocationConsistency($tenantUser->tenant, $newRole, $locationId);

        // Si el cambio es a un rol distinto a owner Y este TU era el último
        // owner del tenant, bloquea.
        if ($tenantUser->isOwner() && $newRole !== UserRole::Owner) {
            $this->assertNotLastOwner($tenantUser);
        }

        $tenantUser->update([
            'role'        => $newRole->value,
            'location_id' => $newRole === UserRole::LocationAdmin ? $locationId : null,
        ]);
    }

    /**
     * Resetea la password de un user. Solo permitido si el user nunca se
     * logueó (regla de oro). Este método NO valida — el caller debe
     * verificar antes (vía policy o UI).
     *
     * @throws RuntimeException si el user ya se logueó (defensa de último recurso).
     */
    public function resetPassword(User $user, string $newPassword): void
    {
        if ($user->hasLoggedIn()) {
            throw new RuntimeException(
                'No se puede resetear la password: el usuario ya inició sesión por primera vez. '
                .'Solo el propio usuario puede cambiar su password ahora.'
            );
        }

        // password_changed_at NO está en fillable a propósito — solo el sistema
        // lo toca. Asignación directa para bypassear mass assignment.
        $user->password            = Hash::make($newPassword);
        $user->password_changed_at = null;
        $user->save();
    }

    /**
     * Cambia la password del propio user. Marca password_changed_at para
     * apagar el banner sugerencia "cambia tu password inicial".
     */
    public function changeOwnPassword(User $user, string $newPassword): void
    {
        $user->password            = Hash::make($newPassword);
        $user->password_changed_at = now();
        $user->save();
    }

    /**
     * Quita un user de un tenant: hard-delete del tenant_users + soft-delete
     * del user (ya que en MVP cada user pertenece a un solo tenant).
     *
     * Valida last-owner protection.
     */
    public function removeUserFromTenant(User $user, Tenant $tenant): void
    {
        $tenantUser = TenantUser::where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        if ($tenantUser->isOwner()) {
            $this->assertNotLastOwner($tenantUser);
        }

        DB::transaction(function () use ($tenantUser, $user): void {
            $tenantUser->delete();   // hard delete del pivote
            $user->delete();          // soft delete del user
        });
    }

    /**
     * Soft-delete de un super-admin. Bloquea si es el último activo.
     */
    public function removeSuperAdmin(User $user): void
    {
        if (! $user->isSuperAdmin()) {
            throw new RuntimeException('El usuario no es super-admin.');
        }

        $remainingCount = User::where('is_super_admin', true)
            ->where('id', '!=', $user->id)
            ->whereNull('deleted_at')
            ->count();

        if ($remainingCount === 0) {
            throw new RuntimeException(
                'No se puede eliminar: es el último super-admin activo del sistema.'
            );
        }

        $user->delete();
    }

    /**
     * Restaura un super-admin soft-deleted.
     */
    public function restoreSuperAdmin(User $user): void
    {
        $user->restore();
    }

    /**
     * Hard-delete permanente de un super-admin (libera el email).
     * Solo accesible desde super-admin UI con confirmación explícita.
     */
    public function forceDeleteUser(User $user): void
    {
        $user->forceDelete();
    }

    // ─── Validaciones internas ────────────────────────────────────────────────

    /**
     * Si el rol es location_admin, location_id es obligatorio y debe pertenecer
     * al tenant. Para otros roles, location_id debe ser null.
     */
    private function assertLocationConsistency(Tenant $tenant, UserRole $role, ?int $locationId): void
    {
        if ($role === UserRole::LocationAdmin) {
            if ($locationId === null) {
                throw new RuntimeException('El rol location_admin requiere asignar una sucursal.');
            }

            // Verifica que la location pertenezca al tenant. Bind temporal para
            // que el global scope haga el filtro automático.
            app()->instance('tenant', $tenant);
            $exists = \App\Models\Location::where('id', $locationId)->exists();

            if (! $exists) {
                throw new RuntimeException('La sucursal seleccionada no pertenece a este tenant.');
            }

            return;
        }

        // Otros roles: si recibieron location_id, error de consistencia.
        if ($locationId !== null) {
            throw new RuntimeException(
                'Solo el rol location_admin puede tener una sucursal asignada.'
            );
        }
    }

    /**
     * Bloquea si el TenantUser pasado es el último owner activo del tenant.
     */
    private function assertNotLastOwner(TenantUser $tenantUser): void
    {
        $remainingOwners = TenantUser::where('tenant_id', $tenantUser->tenant_id)
            ->where('role', UserRole::Owner->value)
            ->where('id', '!=', $tenantUser->id)
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->count();

        if ($remainingOwners === 0) {
            throw new RuntimeException(
                'No se puede ejecutar: el tenant requiere al menos 1 owner activo.'
            );
        }
    }
}
