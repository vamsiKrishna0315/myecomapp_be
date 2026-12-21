<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CookieConsentSetting;
use Illuminate\Database\Seeder;

final class CookieConsentSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (CookieConsentSetting::query()->exists()) {
            return;
        }

        CookieConsentSetting::query()->create([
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
            'categories' => CookieConsentSetting::defaultCategories(),
        ]);
    }
}

