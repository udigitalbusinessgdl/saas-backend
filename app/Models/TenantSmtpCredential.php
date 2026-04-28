<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class TenantSmtpCredential extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'host',
        'port',
        'encryption',
        'username',
        'password',
        'from_address',
        'from_name',
        'enabled',
        'last_validated_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'password'          => 'encrypted',
            'enabled'           => 'boolean',
            'port'              => 'integer',
            'last_validated_at' => 'datetime',
        ];
    }
}
