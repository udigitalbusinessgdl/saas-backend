<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'pickup_code',
        'customer_email',
        'customer_name',
        'customer_phone',
        'customer_locale',
        'location_id',
        'pickup_at',
        'status',
        'subtotal_cents',
        'tax_cents',
        'total_cents',
        'currency',
        'payment_intent_id',
        'paid_at',
        'refunded_at',
        'refund_reason',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status'        => OrderStatus::class,
            'pickup_at'     => 'datetime',
            'paid_at'       => 'datetime',
            'refunded_at'   => 'datetime',
            'subtotal_cents'=> 'integer',
            'tax_cents'     => 'integer',
            'total_cents'   => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** Helpers */
    public function isUnattended(): bool
    {
        return in_array($this->status, OrderStatus::unattendedStatuses(), true);
    }

    public function totalAmount(): float
    {
        return $this->total_cents / 100;
    }
}
