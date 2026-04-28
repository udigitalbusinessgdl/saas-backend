<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * No usa BelongsToTenant: el unique de Stripe es global por event_id.
 * tenant_id se setea pero no participa del scope global porque el webhook
 * se procesa antes de tener tenant en el container.
 */
class ProcessedWebhookEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'provider',
        'event_id',
        'event_type',
        'processed_at',
    ];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
