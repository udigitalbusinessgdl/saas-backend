<?php

namespace App\Models\Concerns;

use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trait que vincula un modelo Eloquent al tenant activo del request.
 *
 * Aplica:
 *   - Global scope TenantScope (filtrado automático por tenant_id)
 *   - Observer en `creating` que setea tenant_id desde app('tenant') si no está
 *     ya definido en el modelo.
 *
 * Si app('tenant') no está bound y tenant_id no se setea manualmente, el INSERT
 * fallará por el constraint NOT NULL en DB. Esto es defensa de último recurso.
 *
 * Para crear un modelo en un tenant específico desde código (ej. seeders,
 * super-admin actions, comandos):
 *
 *   app()->instance('tenant', $tenant);
 *   Product::create([...]);
 *
 *   o pasarlo explícitamente:
 *
 *   Product::create([..., 'tenant_id' => $tenantId]);
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model): void {
            if (empty($model->tenant_id) && app()->bound('tenant')) {
                $model->tenant_id = app('tenant')->id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
