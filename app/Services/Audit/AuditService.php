<?php

namespace App\Services\Audit;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AuditService
{
    /**
     * Registra una acción de auditoría.
     *
     * @param  Model       $subject    Entidad afectada.
     * @param  string      $action     Acción: created|updated|published|archived|restored|deleted.
     * @param  User|null   $user       Usuario que ejecutó la acción.
     * @param  array       $before     Estado del registro ANTES de la acción (snapshot).
     * @param  array       $after      Estado del registro DESPUÉS de la acción (snapshot).
     * @param  array       $meta       Datos auxiliares (IP, contexto extra, etc.).
     */
    public static function log(
        Model $subject,
        string $action,
        ?User $user,
        array $before = [],
        array $after = [],
        array $meta = [],
    ): void {
        DB::table('audit_logs')->insert([
            'user_id'        => $user?->id,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id'   => $subject->getKey(),
            'action'         => $action,
            'before_json'    => $before ? json_encode($before) : null,
            'after_json'     => $after  ? json_encode($after)  : null,
            'meta'           => $meta   ? json_encode($meta)   : null,
            'created_at'     => now(),
        ]);
    }
}
