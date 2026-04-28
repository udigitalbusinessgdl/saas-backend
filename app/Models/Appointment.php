<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cita capturada desde la API pública (form independiente, no ligada a producto).
 *
 * En MVP el admin solo puede transicionar entre pending → completed/cancelled.
 * El flujo de aceptar/rechazar con notificación al cliente queda diferido.
 */
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'lead_id',
        'name',
        'email',
        'phone',
        'topic',
        'requested_at',
        'status',
        'decided_at',
        'decided_by',
        'decision_note',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'decided_at'   => 'datetime',
            'status'       => AppointmentStatus::class,
            'meta'         => 'array',
        ];
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Lead origen, si la cita fue generada desde la acción "Generar cita".
     * Null cuando la cita vino del form público (flujo principal hoy).
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
