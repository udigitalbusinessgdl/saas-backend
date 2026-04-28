<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Lead capturado desde la API pública (CTA en ficha de producto).
 *
 * Always tenant-scoped vía BelongsToTenant. `product_id` puede ser null si
 * el producto fue borrado después de crear el lead — el histórico sobrevive.
 */
class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'product_id',
        'name',
        'email',
        'phone',
        'message',
        'status',
        'contacted_at',
        'contacted_by',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'status'       => LeadStatus::class,
            'contacted_at' => 'datetime',
            'meta'         => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function contactedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'contacted_by');
    }

    /**
     * Cita generada desde este lead vía "Generar cita". Asunción MVP:
     * 1 lead = 1 cita. Si en el futuro se necesitan múltiples reuniones por
     * lead, migrar a hasMany sin romper el contrato actual (la única vista
     * que la consume usa `$lead->appointment` como objeto único).
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }
}
