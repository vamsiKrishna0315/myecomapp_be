<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Site;

use App\Http\Controllers\Api\V1\ResponseController;
use App\Models\Category;
use App\Models\Combo;
use App\Models\CookieConsentSetting;
use App\Models\FlashBanner;
use App\Models\Feedback;
use App\Models\MetaTag;
use App\Models\Page;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreContactInfo;
use App\Models\WhyUs;
use App\Models\PaymentMethod;
use App\Services\Banners\BannerMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

final class SiteController extends ResponseController
{
    public function __construct(
        private readonly BannerMediaService $bannerMediaService
    ) {}

    /**
     * Get active banners
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getBanners()
    {
        return $this->bannerMediaService->activeBanners();
    }

    /**
     * Get site why Us?
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWhyUs()
    {
        $whyUs = WhyUs::where('status', 1)
            ->where('show_live', 1)
            ->get();

        return $whyUs ?? [];
    }

    /**
     * Get site about Us
     *
     * @return \Illuminate\Http\JsonResponse
     */
    // public function getAboutUs()
    // {
    //     $aboutUs = \App\Models\AboutUs::where('status', 1)
    //                      ->where('show_live', 1)
    //                      ->first();
    //     return $aboutUs ?? [];
    // }

    /**
     * Get site contact Us
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStoreData()
    {
        $storeData = Store::where('status', 1)
            //  ->where('show_live', 1)
            ->first();

        return $storeData ?? [];
    }

    /**
     * Get site terms and conditions and policies
     *
     * @return JsonResponse
     */
    public function getTermsAndConditions(): JsonResponse
    {
        $policies = Page::query()
            ->published()
            ->where('type', Page::TYPE_POLICY)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (Page $page): array => $page->toSummaryArray())
            ->values();

        return $this->returnResponse($policies, 'Policies retrieved successfully');
    }

    /**
     * List published CMS pages and policies (lightweight summaries).
     */
    public function getPages(Request $request): JsonResponse
    {
        $query = Page::query()
            ->published()
            ->orderBy('sort_order')
            ->orderBy('title');

        if ($request->filled('type')) {
            $query->where('type', (string) $request->query('type'));
        }

        if ($request->filled('footer_group')) {
            $query->where('footer_group', (string) $request->query('footer_group'));
        }

        if ($request->boolean('footer_only')) {
            $query->where('show_in_footer', true);
        }

        $pages = $query
            ->get()
            ->map(fn (Page $page): array => $page->toSummaryArray())
            ->values();

        return $this->returnResponse($pages, 'Pages retrieved successfully');
    }

    /**
     * Fetch a single published CMS page or policy by slug.
     */
    public function getPageBySlug(string $slug): JsonResponse
    {
        $normalized = ltrim(trim($slug), '/');

        if ($normalized === '') {
            return $this->sendError('Page not found', 404);
        }

        $page = Page::query()
            ->with('meta')
            ->published()
            ->whereIn('slug', [$normalized, '/'.$normalized])
            ->first();

        if (! $page) {
            return $this->sendError('Page not found', 404);
        }

        return $this->returnResponse($page->toDetailArray(), 'Page retrieved successfully');
    }

    /**
     * Get active cookie consent banner configuration.
     */
    public function getCookieConsentConfig(): JsonResponse
    {
        return $this->returnResponse(
            CookieConsentSetting::current()->toApiPayload(),
            'Cookie consent configuration retrieved successfully'
        );
    }

    /**
     * Get site feedback
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getfeedback()
    {
        $feedback = Feedback::where('status', 1)
            ->where('show_live', 1)
            ->get();

        return $feedback ?? [];
    }

    /**
     * Get site FAQs
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFAQs() {}

    /**
     * Get site metaTags
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMetaTags()
    {
        $metaTags = MetaTag::with('metaable')
            ->where('status', 1)
            ->get();

        return $metaTags ?? [];
    }

    /**
     * Get all site data in a single DB query
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllSiteData()
    {
        $categories = Category::with([
            'meta',
            'products' => function ($q) {
                $q->visibleForCatalog()->with(['cuttypes', 'meta']);
            },
        ])
            ->where('status', 1)
            ->where('is_live', 1)
            ->get();

        $comboCategory = $categories->first(function (Category $category): bool {
            return mb_strtolower((string) $category->category_type) === 'combo'
                || $category->slug === 'combo';
        });

        if ($comboCategory) {
            $combos = Combo::with('comboItems')
                ->get()
                ->map(function (Combo $combo): array {
                    return [
                        'id' => $combo->id,
                        'name' => $combo->name,
                        'description' => $combo->description,
                        'total_price' => $combo->total_price,
                        'currency' => $combo->currency,
                        'status' => $combo->status,
                        'is_visible' => $combo->is_visible,
                        'display_order' => $combo->display_order,
                        'created_at' => $combo->created_at,
                        'updated_at' => $combo->updated_at,
                        'product_ids' => $combo->comboItems
                            ->pluck('product_id')
                            ->unique()
                            ->values()
                            ->all(),
                        'weights' => $combo->comboItems
                            ->pluck('weight')
                            ->values()
                            ->all(),
                        'weight_units' => $combo->comboItems
                            ->pluck('weight_unit')
                            ->values()
                            ->all(),
                        'quantities' => $combo->comboItems
                            ->pluck('quantity')
                            ->values()
                            ->all(),
                    ];
                })
                ->values();

            $comboCategory->setAttribute('combos', $combos);
        }

        $footerPagesCollection = Page::query()
            ->forFooter()
            ->get([
                'id',
                'title',
                'slug',
                'type',
                'footer_group',
                'sort_order',
                'published_at',
                'updated_at',
            ]);

        $footerPages = [
            Page::FOOTER_GROUP_QUICK_LINKS => $footerPagesCollection
                ->where('footer_group', Page::FOOTER_GROUP_QUICK_LINKS)
                ->map(fn (Page $page): array => $page->toSummaryArray())
                ->values()
                ->all(),
            Page::FOOTER_GROUP_SUPPORT_POLICY => $footerPagesCollection
                ->where('footer_group', Page::FOOTER_GROUP_SUPPORT_POLICY)
                ->map(fn (Page $page): array => $page->toSummaryArray())
                ->values()
                ->all(),
        ];

        $data = [
            'banners' => $this->bannerMediaService->activeBanners(),
            'categories' => $categories,
            'why_us' => WhyUs::where('status', 1)
                ->where('show_live', 1)
                ->get(),
            'store_data' => Store::where('status', 1)
                ->first(),
            'store_contact_info' => StoreContactInfo::where('status', 1)
                ->where('show_live', 1)
                ->first(),
            'footer_pages' => $footerPages,
            'cookie_consent' => CookieConsentSetting::current()->toApiPayload(),
            'feedback' => Feedback::where('status', 1)
                ->where('show_live', 1)
                ->get(),
            'meta_tags' => MetaTag::with('metaable')
                ->where('status', 1)
                ->get(),
            'flash_banners' => FlashBanner::where('status', 1)
                ->where('is_live', 1)
                ->latest()
                ->first(),
            'tax' => 18,
            'products' => Product::with(['category.meta', 'cuttypes', 'meta'])
                ->visibleForCatalog()
                ->get(),
            'payment_options' => PaymentMethod::where('is_active', true)
                ->orderBy('sort_order')
                ->get()
                ->map(fn($paymentMethod) => [
                    'value' => $paymentMethod->code,
                    'title' => $paymentMethod->title,
                    'description' => $paymentMethod->description,
                ]),
        ];

        return $this->returnResponse($data, 'Site data retrieved successfully');
    }
}
