<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BloggerOrder extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_EARNED = 'earned';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'blogger_id',
        'order_id',
        'blogger_code',
        'order_subtotal',
        'order_total',
        'free_gift_item_name',
        'commission_amount',
        'commission_breakdown',
        'status',
        'delivered_at',
    ];

    protected $casts = [
        'order_subtotal' => 'decimal:2',
        'order_total' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'commission_breakdown' => 'array',
        'delivered_at' => 'datetime',
    ];

    public function blogger(): BelongsTo
    {
        return $this->belongsTo(Blogger::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Orders::class, 'order_id');
    }
}

