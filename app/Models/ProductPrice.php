<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductPrice extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $fillable = [
        'product_id',
        'price_amount',      // renombrado de amount (migración 013)
        'cost_amount',       // costo interno, nullable
        'currency_code',
        'is_current',
        'notes',
        'created_by',        // renombrado de set_by (migración 013)
        'deleted_by',
    ];

    protected function casts(): array
    {
        return [
            'price_amount' => 'decimal:2',
            'cost_amount'  => 'decimal:2',
            'is_current'   => 'boolean',
        ];
    }

    // ─── Relationships ────────────────────────────────────────────────────────

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Usuario que registró este precio (antes: setByUser / set_by).
     */
    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public function formattedAmount(): string
    {
        return '$'.number_format((float) $this->price_amount, 2).' '.$this->currency_code;
    }

    /**
     * Margen bruto si cost_amount está disponible.
     */
    public function margin(): ?float
    {
        if ($this->cost_amount === null) {
            return null;
        }

        return (float) $this->price_amount - (float) $this->cost_amount;
    }
}
