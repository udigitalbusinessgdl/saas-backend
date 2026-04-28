<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class OrderCounter extends Model
{
    use BelongsToTenant;

    protected $fillable = ['year', 'last_number'];

    protected function casts(): array
    {
        return [
            'year'        => 'integer',
            'last_number' => 'integer',
        ];
    }
}
