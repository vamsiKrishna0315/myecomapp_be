<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CookieConsentLog extends Model
{
    public const ACTION_ACCEPT_ALL = 'accept_all';

    public const ACTION_REJECT_ALL = 'reject_all';

    public const ACTION_CUSTOM = 'custom';

    protected $fillable = [
        'consent_id',
        'customer_id',
        'policy_version',
        'action',
        'preferences',
        'user_agent',
        'consented_at',
    ];

    protected $casts = [
        'preferences' => 'array',
        'consented_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}

