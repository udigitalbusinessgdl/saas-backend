<?php

/**
 * Migración de DATOS:
 *
 *   1. Crea el tipo lead "lead-default" (idempotente) con attributes_schema vacío.
 *   2. Crea el tipo appointment "appointment-default" (idempotente) con attributes_schema vacío.
 *   3. Asigna ambos tipos a TODOS los tenants existentes vía las pivots
 *      tenant_lead_types y tenant_appointment_types.
 *   4. Backfilla leads.lead_type_id = lead-default.id en leads sin tipo.
 *   5. Backfilla appointments.appointment_type_id = appointment-default.id en
 *      appointments sin tipo.
 *
 * Idempotente: si los tipos ya existen, no se crean de nuevo. Si los
 * registros ya tienen tipo, no se sobreescriben.
 *
 * Los tipos default tienen attributes_schema vacío `[]`: solo se exponen los
 * campos comunes en el form público. Si un tenant necesita campos extra, el
 * super-admin crea un tipo nuevo y lo asigna desde la UI.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $leadTypeId        = $this->ensureDefaultType('lead_types', [
            'slug'           => 'lead-default',
            'label'          => 'Lead estándar',
            'singular_label' => 'lead',
            'plural_label'   => 'leads',
            'description'    => 'Tipo inicial creado durante la migración a tipos configurables. Sin atributos dinámicos — solo campos comunes (nombre, email, teléfono, mensaje).',
        ]);

        $appointmentTypeId = $this->ensureDefaultType('appointment_types', [
            'slug'           => 'appointment-default',
            'label'          => 'Cita estándar',
            'singular_label' => 'cita',
            'plural_label'   => 'citas',
            'description'    => 'Tipo inicial creado durante la migración a tipos configurables. Sin atributos dinámicos — solo campos comunes (nombre, email, teléfono, asunto, fecha).',
        ]);

        $tenantIds = DB::table('tenants')->pluck('id');

        foreach ($tenantIds as $tenantId) {
            $this->assignType('tenant_lead_types', 'lead_type_id', $tenantId, $leadTypeId);
            $this->assignType('tenant_appointment_types', 'appointment_type_id', $tenantId, $appointmentTypeId);
        }

        DB::table('leads')
            ->whereNull('lead_type_id')
            ->update(['lead_type_id' => $leadTypeId]);

        DB::table('appointments')
            ->whereNull('appointment_type_id')
            ->update(['appointment_type_id' => $appointmentTypeId]);
    }

    public function down(): void
    {
        // No revertimos data. Re-aplicar es idempotente.
    }

    private function ensureDefaultType(string $table, array $attrs): int
    {
        $id = DB::table($table)->where('slug', $attrs['slug'])->value('id');
        if ($id) {
            return $id;
        }

        return DB::table($table)->insertGetId([
            ...$attrs,
            'attributes_schema' => json_encode([]),
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);
    }

    private function assignType(string $table, string $typeColumn, int $tenantId, int $typeId): void
    {
        $exists = DB::table($table)
            ->where('tenant_id', $tenantId)
            ->where($typeColumn, $typeId)
            ->exists();

        if (! $exists) {
            DB::table($table)->insert([
                'tenant_id'  => $tenantId,
                $typeColumn  => $typeId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
