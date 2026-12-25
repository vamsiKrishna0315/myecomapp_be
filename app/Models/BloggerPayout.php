<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class BloggerPayout extends Model
{
    public const METHOD_CASH = 'cash';

    public const METHOD_UPI = 'upi';

    public const METHOD_BANK_TRANSFER = 'bank_transfer';

    public const METHOD_OTHER = 'other';

    protected $fillable = [
        'blogger_id',
        'amount',
        'paid_by',
        'reference',
        'recorded_by',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * @return array<string, string>
     */
    public static function paymentMethods(): array
    {
        return [
            self::METHOD_CASH => 'Cash',
            self::METHOD_UPI => 'UPI',
            self::METHOD_BANK_TRANSFER => 'Bank Transfer',
            self::METHOD_OTHER => 'Other',
        ];
    }

    public function blogger(): BelongsTo
    {
        return $this->belongsTo(Blogger::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}

