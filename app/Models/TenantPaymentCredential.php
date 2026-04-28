<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TenantPaymentCredential extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'provider',
        'publishable_key',
        'secret_key',
        'webhook_secret',
        'enabled',
        'last_validated_at',
        'account_id',
        'updated_by',
    ];

    /**
     * Encrypted at the cast level. Si APP_KEY se rota, las creds quedan
     * inaccesibles — ver ADR 0011.
     */
    protected function casts(): array
    {
        return [
            'publishable_key'   => 'encrypted',
            'secret_key'        => 'encrypted',
            'webhook_secret'    => 'encrypted',
            'enabled'           => 'boolean',
            'last_validated_at' => 'datetime',
        ];
    }
}
