<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class CookieConsentSetting extends Model
{
    protected $fillable = [
        'is_enabled',
        'version',
        'banner_position',
        'consent_expiry_days',
        'banner_title',
        'banner_message',
        'accept_all_label',
        'reject_all_label',
        'customize_label',
        'privacy_policy_slug',
        'cookie_policy_slug',
        'categories',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'consent_expiry_days' => 'integer',
        'categories' => 'array',
    ];

    /**
     * Default cookie consent categories.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultCategories(): array
    {
        return [
            [
                'key' => 'necessary',
                'title' => 'Strictly Necessary',
                'description' => 'Required for core site functions such as authentication, shopping cart, checkout, and security. These cannot be disabled.',
                'required' => true,
                'default' => true,
            ],
            [
                'key' => 'functional',
                'title' => 'Functional',
                'description' => 'Remembers your preferences such as selected delivery location, referral attribution, and display settings.',
                'required' => false,
                'default' => true,
            ],
            [
                'key' => 'analytics',
                'title' => 'Analytics',
                'description' => 'Helps us understand how visitors interact with the store so we can improve products, speed, and usability.',
                'required' => false,
                'default' => false,
            ],
            [
                'key' => 'marketing',
                'title' => 'Marketing',
                'description' => 'Used to show relevant offers, seasonal deals, and measure promotional campaigns.',
                'required' => false,
                'default' => false,
            ],
        ];
    }

    /**
     * Get the singleton cookie consent configuration.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'is_enabled' => true,
            'version' => '1.0',
            'banner_position' => 'bottom',
            'consent_expiry_days' => 180,
            'banner_title' => 'We value your privacy',
            'banner_message' => 'We use essential cookies to keep the store working and optional cookies to improve your shopping experience. You can accept all, reject non-essential cookies, or manage your preferences.',
            'accept_all_label' => 'Accept All',
            'reject_all_label' => 'Reject Non-Essential',
            'customize_label' => 'Manage Preferences',
            'privacy_policy_slug' => 'privacy-policy',
            'cookie_policy_slug' => 'cookie-policy',
            'categories' => self::defaultCategories(),
        ]);
    }

    /**
     * Normalize categories ensuring `necessary` is always required and enabled.
     *
     * @return array<int, array<string, mixed>>
     */
    public function resolvedCategories(): array
    {
        $configured = is_array($this->categories) && count($this->categories) > 0
            ? $this->categories
            : self::defaultCategories();

        $normalized = [];
        $hasNecessary = false;

        foreach ($configured as $category) {
            if (! is_array($category)) {
                continue;
            }

            $key = trim((string) ($category['key'] ?? ''));
            if ($key === '') {
                continue;
            }

            $isNecessary = $key === 'necessary';
            if ($isNecessary) {
                $hasNecessary = true;
            }

            $normalized[] = [
                'key' => $key,
                'title' => (string) ($category['title'] ?? ucfirst($key)),
                'description' => (string) ($category['description'] ?? ''),
                'required' => $isNecessary ? true : (bool) ($category['required'] ?? false),
                'default' => $isNecessary ? true : (bool) ($category['default'] ?? false),
            ];
        }

        if (! $hasNecessary) {
            array_unshift($normalized, self::defaultCategories()[0]);
        }

        return $normalized;
    }

    /**
     * Public API configuration payload for the storefront.
     *
     * @return array<string, mixed>
     */
    public function toApiPayload(): array
    {
        $privacySlug = filled($this->privacy_policy_slug) ? ltrim((string) $this->privacy_policy_slug, '/') : null;
        $cookieSlug = filled($this->cookie_policy_slug) ? ltrim((string) $this->cookie_policy_slug, '/') : null;

        return [
            'enabled' => (bool) $this->is_enabled,
            'version' => (string) ($this->version ?: '1.0'),
            'position' => (string) ($this->banner_position ?: 'bottom'),
            'expiry_days' => max(1, (int) ($this->consent_expiry_days ?: 180)),
            'title' => (string) ($this->banner_title ?: 'We value your privacy'),
            'message' => (string) ($this->banner_message ?: ''),
            'labels' => [
                'accept_all' => (string) ($this->accept_all_label ?: 'Accept All'),
                'reject_all' => (string) ($this->reject_all_label ?: 'Reject Non-Essential'),
                'customize' => (string) ($this->customize_label ?: 'Manage Preferences'),
            ],
            'links' => [
                'privacy_policy' => $privacySlug ? '/'.$privacySlug : null,
                'cookie_policy' => $cookieSlug ? '/'.$cookieSlug : null,
            ],
            'categories' => $this->resolvedCategories(),
        ];
    }
}

