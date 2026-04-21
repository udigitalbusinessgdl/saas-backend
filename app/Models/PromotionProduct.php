<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PromotionProduct extends Pivot
{
    public $timestamps = true;

    protected $fillable = [
        'promotion_id',
        'product_id',
        'sort_order',
    ];
}
