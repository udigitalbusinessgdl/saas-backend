<?php

use App\Models\Tenant;

if (! function_exists('tenant')) {
    /**
     * Devuelve el tenant activo del request, o null si no hay contexto.
     *
     * El binding lo realiza IdentifyTenantFromSession (admin) o
     * IdentifyTenantFromHeader (API). Las rutas de super-admin no bindean
     * tenant salvo durante impersonación.
     */
    function tenant(): ?Tenant
    {
        return app()->bound('tenant') ? app('tenant') : null;
    }
}
