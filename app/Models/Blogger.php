<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Blogger extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'customer_id',
        'name',
        'username',
        'email',
        'phone',
        'code',
        'status',
        'notes',
        'approved_at',
        'deactivated_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function bloggerOrders(): HasMany
    {
        return $this->hasMany(BloggerOrder::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(BloggerPayout::class)->orderByDesc('paid_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_INACTIVE);
    }

    public function getShareUrlAttribute(): string
    {
        return mb_rtrim((string) config('app.frontend_url', 'http://localhost:3000'), '/').'/?ref='.$this->code;
    }

    public function getEarnedTotalAttribute(): float
    {
        if (array_key_exists('earned_total', $this->attributes)) {
            return (float) ($this->attributes['earned_total'] ?? 0);
        }

        return (float) $this->bloggerOrders()
            ->where('status', BloggerOrder::STATUS_EARNED)
            ->sum('commission_amount');
    }

    public function getPaidTotalAttribute(): float
    {
        if (array_key_exists('paid_total', $this->attributes)) {
            return (float) ($this->attributes['paid_total'] ?? 0);
        }

        return (float) $this->payouts()->sum('amount');
    }

    public function getBalanceAttribute(): float
    {
        return round($this->earned_total - $this->paid_total, 2);
    }
}

