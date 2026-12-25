<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class BloggerSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'free_gift_item_name',
        'free_gift_min_order_amount',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'free_gift_min_order_amount' => 'decimal:2',
    ];

    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'is_enabled' => true,
            'free_gift_item_name' => null,
            'free_gift_min_order_amount' => 1000.00,
        ]);
    }
}

