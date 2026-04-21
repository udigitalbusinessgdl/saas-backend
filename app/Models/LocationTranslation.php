<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationTranslation extends Model
{
    protected $fillable = [
        'location_id',
        'lang_code',
        'name',
        'description',
        'hours_text',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
