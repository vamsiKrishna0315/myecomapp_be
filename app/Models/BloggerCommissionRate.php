<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BloggerCommissionRate extends Model
{
    protected $fillable = [
        'product_id',
        'unit_label',
        'unit_value',
        'unit_type',
        'item_price',
        'commission_amount',
    ];

    protected $casts = [
        'unit_value' => 'decimal:3',
        'item_price' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

