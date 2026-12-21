<?php

declare(strict_types=1);

use App\Models\CookieConsentLog;
use App\Models\CookieConsentSetting;
use App\Models\Page;
use App\Models\Store;
use App\Models\StoreContactInfo;
use Database\Seeders\CookieConsentSettingSeeder;
use Database\Seeders\PolicyPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('seeds default policy pages and cookie consent settings idempotently', function (): void {
    $this->seed(PolicyPagesSeeder::class);
    $this->seed(CookieConsentSettingSeeder::class);

    expect(Page::query()->count())->toBe(6);
    expect(Page::query()->forFooter()->where('footer_group', Page::FOOTER_GROUP_QUICK_LINKS)->count())->toBe(1);
    expect(Page::query()->forFooter()->where('footer_group', Page::FOOTER_GROUP_SUPPORT_POLICY)->count())->toBe(5);
    expect(CookieConsentSetting::query()->count())->toBe(1);

    // Customize a page and re-seed — admin edits must not be overwritten
    $privacy = Page::query()->where('slug', 'privacy-policy')->firstOrFail();
    $privacy->update(['content' => '<p>Custom Privacy Body</p>']);

    $this->seed(PolicyPagesSeeder::class);
    $this->seed(CookieConsentSettingSeeder::class);

    expect(Page::query()->count())->toBe(6);
    expect($privacy->fresh()->content)->toBe('<p>Custom Privacy Body</p>');
    expect(CookieConsentSetting::query()->count())->toBe(1);
});

it('returns lightweight footer_pages and cookie_consent config in site-data', function (): void {
    $this->seed(PolicyPagesSeeder::class);
    $this->seed(CookieConsentSettingSeeder::class);

    // Draft page should not appear in footer_pages
    Page::query()->create([
        'title' => 'Hidden Draft',
        'slug' => 'hidden-draft',
        'content' => '<p>Secret</p>',
        'type' => Page::TYPE_POLICY,
        'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
        'show_in_footer' => true,
        'status' => false,
    ]);

    $response = $this->getJson('/api/v1/customer/site/site-data');

    $response->assertSuccessful()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.footer_pages.quick_links.0.slug', 'about')
        ->assertJsonCount(5, 'data.footer_pages.support_policy')
        ->assertJsonMissing(['content'])
        ->assertJsonPath('data.cookie_consent.enabled', true)
        ->assertJsonPath('data.cookie_consent.version', '1.0')
        ->assertJsonPath('data.cookie_consent.categories.0.key', 'necessary')
        ->assertJsonPath('data.cookie_consent.categories.0.required', true);
});

it('fetches published pages by slug and returns 404 for drafts or missing slugs', function (): void {
    $this->seed(PolicyPagesSeeder::class);

    Page::query()->create([
        'title' => 'Draft Policy',
        'slug' => 'draft-policy',
        'content' => '<p>Draft</p>',
        'type' => Page::TYPE_POLICY,
        'status' => false,
    ]);

    $this->getJson('/api/v1/customer/site/pages?footer_group=support_policy')
        ->assertSuccessful()
        ->assertJsonCount(5, 'data');

    $this->getJson('/api/v1/customer/site/pages/privacy-policy')
        ->assertSuccessful()
        ->assertJsonPath('data.slug', 'privacy-policy')
        ->assertJsonPath('data.title', 'Privacy Policy')
        ->assertJsonPath('data.seo.title', 'Privacy Policy | Yu Meat Store');

    $this->getJson('/api/v1/customer/site/pages/draft-policy')->assertNotFound();
    $this->getJson('/api/v1/customer/site/pages/non-existent-page')->assertNotFound();
});

it('returns standalone cookie consent config and records consent logs forcing necessary true', function (): void {
    $this->seed(CookieConsentSettingSeeder::class);

    $this->getJson('/api/v1/customer/site/cookie-consent')
        ->assertSuccessful()
        ->assertJsonPath('data.version', '1.0')
        ->assertJsonPath('data.links.privacy_policy', '/privacy-policy')
        ->assertJsonPath('data.links.cookie_policy', '/cookie-policy');

    $consentId = (string) Str::uuid();

    // Even if caller tries to set necessary=false, server enforces necessary=true
    $this->postJson('/api/v1/customer/site/cookie-consent', [
        'consent_id' => $consentId,
        'policy_version' => '1.0',
        'action' => CookieConsentLog::ACTION_CUSTOM,
        'preferences' => [
            'necessary' => false,
            'functional' => true,
            'analytics' => false,
            'marketing' => false,
        ],
    ])->assertCreated()
        ->assertJsonPath('data.preferences.necessary', true)
        ->assertJsonPath('data.preferences.functional', true)
        ->assertJsonPath('data.preferences.analytics', false);

    // Reject all forces non-essential categories false while keeping necessary true
    $this->postJson('/api/v1/customer/site/cookie-consent', [
        'consent_id' => $consentId,
        'policy_version' => '1.0',
        'action' => CookieConsentLog::ACTION_REJECT_ALL,
        'preferences' => [
            'necessary' => false,
            'functional' => true,
            'analytics' => true,
            'marketing' => true,
        ],
    ])->assertCreated()
        ->assertJsonPath('data.preferences.necessary', true)
        ->assertJsonPath('data.preferences.functional', false)
        ->assertJsonPath('data.preferences.analytics', false)
        ->assertJsonPath('data.preferences.marketing', false);

    expect(CookieConsentLog::query()->count())->toBe(2);

    // Validation failure check
    $this->postJson('/api/v1/customer/site/cookie-consent', [
        'consent_id' => 'not-a-uuid',
        'action' => 'invalid',
    ])->assertStatus(422);
});

it('returns store contact details using valid store address columns', function (): void {
    $store = Store::query()->create([
        'name' => 'Test Meat Store',
        'email' => 'store@example.com',
        'phone' => '9999999999',
        'address_1' => 'Line 1',
        'address_2' => 'Line 2',
        'city' => 'Anakapalli',
        'distict' => 'AKP',
        'state' => 'Andhra Pradesh',
        'pincode' => '531001',
        'country' => 'India',
        'total_address' => 'Line 1, Line 2, Anakapalli, AKP, Andhra Pradesh, 531001, India',
        'status' => 1,
    ]);

    StoreContactInfo::query()->create([
        'store_id' => $store->id,
        'phone' => '8888888888',
        'whatsapp_number' => '8888888888',
        'email' => 'support@example.com',
        'business_hours' => '6 AM - 10 PM',
        'status' => 1,
        'show_live' => 1,
    ]);

    $this->getJson('/api/v1/customer/site/store-contact')
        ->assertSuccessful()
        ->assertJsonPath('data.store_name', 'Test Meat Store')
        ->assertJsonPath('data.store_address', 'Line 1, Line 2, Anakapalli, AKP, Andhra Pradesh, 531001, India')
        ->assertJsonPath('data.phone', '8888888888');
});

