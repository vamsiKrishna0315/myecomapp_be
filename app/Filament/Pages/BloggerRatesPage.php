<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\BloggerCommissionRate;
use App\Models\BloggerSetting;
use App\Models\Category;
use App\Models\Product;
use App\Services\BloggerCommissionService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

final class BloggerRatesPage extends Page
{
    protected string $view = 'filament.pages.blogger-rates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyRupee;

    protected static string|UnitEnum|null $navigationGroup = 'Bloggers';

    protected static ?string $navigationLabel = 'Blogger rates';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'blogger-rates';

    public bool $isEnabled = true;

    public string $freeGiftItemName = '';

    public string $freeGiftMinOrderAmount = '1000';

    public ?int $selectedCategoryId = null;

    /** @var array<int, array<string, mixed>> */
    public array $rateRows = [];

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('ViewAny:Blogger') ?? false;
    }

    public function getTitle(): string
    {
        return 'Blogger rates';
    }

    public function mount(): void
    {
        $settings = BloggerSetting::current();
        $this->isEnabled = (bool) $settings->is_enabled;
        $this->freeGiftItemName = (string) ($settings->free_gift_item_name ?? '');
        $this->freeGiftMinOrderAmount = (string) ($settings->free_gift_min_order_amount ?? 1000);

        $firstCategoryId = Category::query()
            ->orderBy('category_name')
            ->value('id');

        $this->selectedCategoryId = $firstCategoryId ? (int) $firstCategoryId : null;
        $this->loadRatesForCategory();
    }

    public function selectCategory(int $categoryId): void
    {
        $this->selectedCategoryId = $categoryId;
        $this->loadRatesForCategory();
    }

    public function saveFreeGift(): void
    {
        $minOrder = max(0, (float) $this->freeGiftMinOrderAmount);
        $giftName = trim($this->freeGiftItemName);

        $payload = [
            'is_enabled' => $this->isEnabled,
            'free_gift_item_name' => $giftName !== '' ? $giftName : null,
            'free_gift_min_order_amount' => $minOrder,
        ];

        $setting = BloggerSetting::query()->first();
        if ($setting) {
            $setting->update($payload);
        } else {
            BloggerSetting::query()->create($payload);
        }

        Notification::make()
            ->title('Free gift settings saved.')
            ->success()
            ->send();
    }

    public function saveRates(): void
    {
        $saved = 0;

        foreach ($this->rateRows as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $unitLabel = trim((string) ($row['unit_label'] ?? ''));
            if ($productId === 0 || $unitLabel === '') {
                continue;
            }

            $commission = max(0, (float) ($row['commission_amount'] ?? 0));
            $itemPrice = max(0, (float) ($row['item_price'] ?? 0));

            BloggerCommissionRate::query()->updateOrCreate(
                [
                    'product_id' => $productId,
                    'unit_label' => $unitLabel,
                ],
                [
                    'unit_value' => $row['unit_value'] ?? null,
                    'unit_type' => (string) ($row['unit_type'] ?? 'kg'),
                    'item_price' => $itemPrice,
                    'commission_amount' => $commission,
                ]
            );
            $saved++;
        }

        Notification::make()
            ->title("Saved {$saved} commission rate(s).")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $categories = Category::query()
            ->orderBy('category_name')
            ->get(['id', 'category_name']);

        return [
            'categories' => $categories,
        ];
    }

    private function loadRatesForCategory(): void
    {
        $this->rateRows = [];

        if (! $this->selectedCategoryId) {
            return;
        }

        $products = Product::query()
            ->where('category_id', $this->selectedCategoryId)
            ->orderBy('name')
            ->get();

        if ($products->isEmpty()) {
            return;
        }

        $existingRates = BloggerCommissionRate::query()
            ->whereIn('product_id', $products->pluck('id'))
            ->get()
            ->groupBy('product_id');

        $service = app(BloggerCommissionService::class);

        foreach ($products as $product) {
            $defaults = $service->defaultUnitsForProduct($product);
            $productRates = $existingRates->get($product->id, collect());
            $seenLabels = [];

            foreach ($defaults as $unit) {
                $existing = $productRates->first(
                    fn (BloggerCommissionRate $r): bool => mb_strtolower($r->unit_label) === mb_strtolower($unit['unit_label'])
                );

                $seenLabels[mb_strtolower($unit['unit_label'])] = true;

                $this->rateRows[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_label' => $unit['unit_label'],
                    'unit_value' => $unit['unit_value'],
                    'unit_type' => $unit['unit_type'],
                    'item_price' => $existing ? (float) $existing->item_price : $unit['item_price'],
                    'commission_amount' => $existing ? (float) $existing->commission_amount : 0,
                ];
            }

            // Include any custom saved unit rates not in default set
            foreach ($productRates as $extra) {
                $key = mb_strtolower($extra->unit_label);
                if (isset($seenLabels[$key])) {
                    continue;
                }

                $this->rateRows[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_label' => $extra->unit_label,
                    'unit_value' => $extra->unit_value !== null ? (float) $extra->unit_value : null,
                    'unit_type' => $extra->unit_type,
                    'item_price' => (float) $extra->item_price,
                    'commission_amount' => (float) $extra->commission_amount,
                ];
            }
        }
    }
}

