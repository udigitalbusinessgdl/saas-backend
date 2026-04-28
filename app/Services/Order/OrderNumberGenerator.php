<?php

namespace App\Services\Order;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

/**
 * Genera order_number atómico por (tenant, año).
 *
 * Formato: {TENANT_PREFIX}-{YEAR}-{NNNNNN}, ej. `PA-2026-000123`.
 *
 * Atomicidad: UPSERT con last_number incrementado garantiza que dos requests
 * concurrentes obtengan números distintos. MySQL hace el INSERT...ON
 * DUPLICATE KEY UPDATE de forma atómica con el row lock.
 */
class OrderNumberGenerator
{
    public function generate(Tenant $tenant): string
    {
        $year = (int) now()->year;
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $tenant->slug), 0, 2)) ?: 'TX';

        // Atomic upsert + return new value
        return DB::transaction(function () use ($tenant, $year, $prefix): string {
            // INSERT ... ON DUPLICATE KEY UPDATE last_number = last_number + 1
            DB::statement(
                'INSERT INTO order_counters (tenant_id, year, last_number, created_at, updated_at)
                 VALUES (?, ?, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE last_number = last_number + 1, updated_at = NOW()',
                [$tenant->id, $year]
            );

            $row = DB::table('order_counters')
                ->where('tenant_id', $tenant->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            return sprintf('%s-%d-%06d', $prefix, $year, $row->last_number);
        });
    }
}
