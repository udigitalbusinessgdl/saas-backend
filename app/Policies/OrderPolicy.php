<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class OrderPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }

    public function view(User $user, Order $order): bool
    {
        return $this->canAccessOrder($user, $order);
    }

    public function transition(User $user, Order $order): bool
    {
        // Owner/admin (canDelete) operan cualquier sucursal. Location_admin opera
        // solo pedidos de la suya — sin esto el rol no puede correr el día a día.
        if ($user->isSuperAdmin()) {
            return true;
        }

        $tu = $user->currentTenantUser();
        if (! $tu) {
            return false;
        }

        if ($tu->canDelete()) {
            return true;
        }

        return $tu->isLocationAdmin()
            && $tu->location_id !== null
            && $tu->location_id === $order->location_id;
    }

    public function refund(User $user, Order $order): bool
    {
        // Refund toca dinero — solo owner/admin. Location_admin queda fuera.
        return $this->tenantUserCan($user, 'canDelete');
    }

    /**
     * Restringe vista de detalle a quien tiene scope sobre la orden:
     * super-admin y la mayoría de roles del tenant ven todo; location_admin
     * solo ve pedidos de su sucursal asignada.
     */
    private function canAccessOrder(User $user, Order $order): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $tu = $user->currentTenantUser();
        if (! $tu) {
            return false;
        }

        if ($tu->isLocationAdmin()) {
            return $tu->location_id !== null && $tu->location_id === $order->location_id;
        }

        return true;
    }

    public function manageIntegrations(User $user): bool
    {
        return $this->tenantUserCan($user, 'canManageUsers');
    }
}
