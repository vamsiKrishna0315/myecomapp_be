<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

final class PolicyPagesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Us',
                'type' => Page::TYPE_PAGE,
                'footer_group' => Page::FOOTER_GROUP_QUICK_LINKS,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 1,
                'status' => true,
                'excerpt' => 'Learn about Yu Meat Store, our sourcing standards, and our 0°C–4°C cold-chain freshness promise.',
                'content' => <<<'HTML'
<h2>Freshness You Can Trust</h2>
<p>Yu Meat Store delivers hygienically processed meats, poultry, and seafood straight to your doorstep with end-to-end 0°C–4°C cold-chain assurance.</p>
<h3>Our Quality Standards</h3>
<ul>
  <li>Carefully sourced from trusted local farms and partners.</li>
  <li>Cleaned, cut to order, and hygienically sealed.</li>
  <li>Delivered quickly to preserve freshness and nutrition.</li>
</ul>
<p>Have a question or feedback? Reach out through our Contact page anytime.</p>
HTML,
                'meta_title' => 'About Us | Yu Meat Store',
                'meta_description' => 'Discover Yu Meat Store and our commitment to fresh, hygienic meat, poultry, and seafood delivery.',
            ],
            [
                'slug' => 'shipping-policy',
                'title' => 'Shipping Policy',
                'type' => Page::TYPE_POLICY,
                'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 1,
                'status' => true,
                'excerpt' => 'Delivery slots, cold-chain handling, service areas, and shipping fee details.',
                'content' => <<<'HTML'
<h2>Delivery Areas &amp; Timings</h2>
<p>We currently deliver across our active service zones during store operating hours. Available delivery slots are displayed during checkout based on your address.</p>
<h2>Cold-Chain Packaging</h2>
<p>All orders are packed in temperature-controlled packaging maintained between 0°C and 4°C to ensure freshness until handover.</p>
<h2>Delivery Delays</h2>
<p>Weather, traffic, or peak demand may occasionally cause short delays. You can track live order progress from your Orders page.</p>
HTML,
                'meta_title' => 'Shipping Policy | Yu Meat Store',
                'meta_description' => 'Learn about delivery zones, cold-chain handling, and shipping timings at Yu Meat Store.',
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund Policy',
                'type' => Page::TYPE_POLICY,
                'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 2,
                'status' => true,
                'excerpt' => 'How cancellations, replacements, and refunds work for your orders.',
                'content' => <<<'HTML'
<h2>Cancellations</h2>
<p>Orders may be cancelled before processing begins from your Orders page. Once cutting or dispatch has started, cancellations may not be possible.</p>
<h2>Quality Issues &amp; Refunds</h2>
<p>If an item arrives damaged, incorrect, or below our freshness standards, please contact us within 2 hours of delivery with order details and photos.</p>
<h2>Refund Timeline</h2>
<p>Approved refunds for online payments are initiated promptly and typically reflect within 5–7 business days depending on your bank or payment provider.</p>
HTML,
                'meta_title' => 'Refund Policy | Yu Meat Store',
                'meta_description' => 'Read our cancellation, replacement, and refund policy for Yu Meat Store orders.',
            ],
            [
                'slug' => 'privacy-policy',
                'title' => 'Privacy Policy',
                'type' => Page::TYPE_POLICY,
                'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 3,
                'status' => true,
                'excerpt' => 'How we collect, use, store, and protect your personal information.',
                'content' => <<<'HTML'
<h2>Information We Collect</h2>
<p>We collect details you provide directly—such as your name, mobile number, email address, and delivery address—to process orders and provide customer support.</p>
<h2>How We Use Your Information</h2>
<ul>
  <li>Fulfill, deliver, and update you on your orders.</li>
  <li>Verify accounts and prevent fraud.</li>
  <li>Respond to support inquiries and improve our services.</li>
</ul>
<h2>Data Protection &amp; Your Rights</h2>
<p>We do not sell your personal information. You may update your profile details in your account or contact us to request assistance with your data.</p>
HTML,
                'meta_title' => 'Privacy Policy | Yu Meat Store',
                'meta_description' => 'Understand how Yu Meat Store collects, uses, and protects your personal data.',
            ],
            [
                'slug' => 'terms-of-service',
                'title' => 'Terms of Service',
                'type' => Page::TYPE_POLICY,
                'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 4,
                'status' => true,
                'excerpt' => 'Terms governing account usage, orders, pricing, and delivery.',
                'content' => <<<'HTML'
<h2>Use of Service</h2>
<p>By browsing or placing an order on Yu Meat Store, you agree to provide accurate account and delivery information and use the platform lawfully.</p>
<h2>Pricing &amp; Availability</h2>
<p>Product prices, weights, and availability may change without prior notice. Final totals including applicable taxes and discounts are shown at checkout.</p>
<h2>Order Acceptance</h2>
<p>We reserve the right to cancel or adjust orders in case of stock constraints, pricing errors, or unserviceable delivery addresses, with full refund where applicable.</p>
HTML,
                'meta_title' => 'Terms of Service | Yu Meat Store',
                'meta_description' => 'Review the terms and conditions for using Yu Meat Store and placing orders.',
            ],
            [
                'slug' => 'cookie-policy',
                'title' => 'Cookie Policy',
                'type' => Page::TYPE_POLICY,
                'footer_group' => Page::FOOTER_GROUP_SUPPORT_POLICY,
                'show_in_footer' => true,
                'is_system' => true,
                'sort_order' => 5,
                'status' => true,
                'excerpt' => 'What cookies and local storage technologies we use and how to manage preferences.',
                'content' => <<<'HTML'
<h2>What Are Cookies?</h2>
<p>Cookies and similar browser storage technologies help the site remember your session, cart, delivery location, and privacy preferences.</p>
<h2>Categories We Use</h2>
<ul>
  <li><strong>Strictly Necessary:</strong> Required for login, cart, checkout, and security.</li>
  <li><strong>Functional:</strong> Remembers your delivery location, referrals, and UI preferences.</li>
  <li><strong>Analytics:</strong> Helps us measure performance and improve our store (only when enabled by you).</li>
  <li><strong>Marketing:</strong> Used for relevant promotions and campaign measurement (only when enabled by you).</li>
</ul>
<h2>Managing Your Preferences</h2>
<p>You can update or withdraw your consent at any time using the <strong>Cookie Settings</strong> link in the website footer.</p>
HTML,
                'meta_title' => 'Cookie Policy | Yu Meat Store',
                'meta_description' => 'Learn how Yu Meat Store uses cookies and how you can manage your cookie preferences.',
            ],
        ];

        foreach ($pages as $data) {
            $metaTitle = $data['meta_title'];
            $metaDescription = $data['meta_description'];
            unset($data['meta_title'], $data['meta_description']);

            $page = Page::query()->firstOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['published_at' => $now])
            );

            if (! $page->meta()->exists()) {
                $page->updateMeta([
                    'meta_title' => $metaTitle,
                    'meta_description' => $metaDescription,
                    'status' => true,
                ]);
            }
        }
    }
}

