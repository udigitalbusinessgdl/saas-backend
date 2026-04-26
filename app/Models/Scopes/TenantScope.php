<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtra automáticamente queries de modelos con BelongsToTenant trait al tenant
 * activo del request.
 *
 * Comportamiento:
 *   - Si app('tenant') está bound: filtra WHERE tenant_id = tenant()->id
 *   - Si NO hay tenant en contexto: el scope es no-op
 *
 * Defensa contra leak: la responsabilidad de bindear app('tenant') vive en el
 * middleware IdentifyTenant. Si una ruta /admin/* o /api/v1/* no pasa por ese
 * middleware, las queries devuelven cross-tenant data — ese es un bug del
 * registro de rutas, NO un bug del scope. Tests de integración cubren esto.
 *
 * Para operar cross-tenant intencionalmente (super-admin):
 *   Model::withoutGlobalScope(TenantScope::class)->get();
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound('tenant')) {
            return;
        }

        $tenant = app('tenant');

        $builder->where($model->qualifyColumn('tenant_id'), $tenant->id);
    }
}
