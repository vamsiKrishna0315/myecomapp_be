<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Blogger;
use App\Models\BloggerCommissionRate;
use App\Models\BloggerOrder;
use App\Models\BloggerPayout;
use App\Models\BloggerSetting;
use App\Models\Orders;
use App\Models\Product;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class BloggerCommissionService
{
    public function generateUniqueCode(string $name): string
    {
        $base = Str::upper((string) preg_replace('/[^A-Za-z]/', '', $name));
        $base = mb_substr($base !== '' ? $base : 'BLOG', 0, 6);

        do {
            $code = $base.random_int(100, 999);
        } while (Blogger::query()->where('code', $code)->exists());

        return $code;
    }

    public function resolveFreeGiftForSubtotal(float $subtotal): ?string
    {
        $settings = BloggerSetting::current();

        if (! $settings->is_enabled || blank($settings->free_gift_item_name)) {
            return null;
        }

        if ($subtotal < (float) $settings->free_gift_min_order_amount) {
            return null;
        }

        return (string) $settings->free_gift_item_name;
    }

    public function attributeOrder(Orders $order, Blogger $blogger): BloggerOrder
    {
        $subtotal = (float) ($order->subtotal ?? 0);
        $total = (float) ($order->total_amount ?? 0);

        return BloggerOrder::query()->updateOrCreate(
            ['order_id' => $order->id],
            [
                'blogger_id' => $blogger->id,
                'blogger_code' => $blogger->code,
                'order_subtotal' => $subtotal,
                'order_total' => $total,
                'free_gift_item_name' => $this->resolveFreeGiftForSubtotal($subtotal),
                'status' => BloggerOrder::STATUS_PENDING,
            ]
        );
    }

    /**
     * Calculate commission for an order using current per-product, per-unit Rs rates.
     *
     * @return array{amount: float, breakdown: array<int, array<string, mixed>>}
     */
    public function calculateOrderCommission(Orders $order): array
    {
        $order->loadMissing('items');

        $totalCommission = 0.0;
        $breakdown = [];

        foreach ($order->items as $item) {
            $productId = (int) ($item->product_id ?? 0);
            if ($productId === 0) {
                continue;
            }

            $rates = BloggerCommissionRate::query()
                ->where('product_id', $productId)
                ->get();

            if ($rates->isEmpty()) {
                continue;
            }

            $rawWeight = (float) ($item->actual_weight ?: $item->ordered_weight ?: 1);
            $rawUnit = mb_strtolower(trim((string) ($item->weight_unit ?? 'kg')));

            $matchedRate = $this->matchRate($rates, $rawWeight, $rawUnit);
            if (! $matchedRate || (float) $matchedRate->commission_amount <= 0) {
                continue;
            }

            $multiplier = $this->computeUnitMultiplier($matchedRate, $rawWeight, $rawUnit);
            $lineCommission = round((float) $matchedRate->commission_amount * $multiplier, 2);

            $totalCommission += $lineCommission;
            $breakdown[] = [
                'order_item_id' => $item->id,
                'product_id' => $productId,
                'product_name' => $item->product_name,
                'ordered_unit' => trim($rawWeight.' '.$rawUnit),
                'matched_rate_unit' => $matchedRate->unit_label,
                'rate_amount' => (float) $matchedRate->commission_amount,
                'multiplier' => round($multiplier, 3),
                'commission' => $lineCommission,
            ];
        }

        return [
            'amount' => round($totalCommission, 2),
            'breakdown' => $breakdown,
        ];
    }

    public function markOrderDelivered(Orders $order): ?BloggerOrder
    {
        $bloggerOrder = BloggerOrder::query()
            ->where('order_id', $order->id)
            ->first();

        if (! $bloggerOrder || $bloggerOrder->status === BloggerOrder::STATUS_CANCELLED) {
            return null;
        }

        // Snapshot once on delivery so later rate edits never rewrite historical payouts.
        if ($bloggerOrder->status === BloggerOrder::STATUS_EARNED) {
            return $bloggerOrder;
        }

        $calc = $this->calculateOrderCommission($order);

        $bloggerOrder->update([
            'order_subtotal' => (float) ($order->subtotal ?? $bloggerOrder->order_subtotal),
            'order_total' => (float) ($order->total_amount ?? $bloggerOrder->order_total),
            'commission_amount' => $calc['amount'],
            'commission_breakdown' => $calc['breakdown'],
            'status' => BloggerOrder::STATUS_EARNED,
            'delivered_at' => $order->delivered_at ?? now(),
        ]);

        return $bloggerOrder->fresh();
    }

    public function markOrderCancelled(Orders $order): ?BloggerOrder
    {
        $bloggerOrder = BloggerOrder::query()
            ->where('order_id', $order->id)
            ->first();

        if (! $bloggerOrder) {
            return null;
        }

        $bloggerOrder->update([
            'commission_amount' => 0,
            'status' => BloggerOrder::STATUS_CANCELLED,
        ]);

        return $bloggerOrder->fresh();
    }

    public function recordPayout(
        Blogger $blogger,
        float $amount,
        string $paidBy,
        ?string $reference = null,
        ?int $recordedBy = null
    ): BloggerPayout {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payout amount must be greater than zero.');
        }

        $methods = array_keys(BloggerPayout::paymentMethods());
        if (! in_array($paidBy, $methods, true)) {
            $paidBy = BloggerPayout::METHOD_OTHER;
        }

        return BloggerPayout::query()->create([
            'blogger_id' => $blogger->id,
            'amount' => round($amount, 2),
            'paid_by' => $paidBy,
            'reference' => filled($reference) ? trim($reference) : null,
            'recorded_by' => $recordedBy,
            'paid_at' => now(),
        ]);
    }

    /**
     * Build standard editable unit rows for a product (does not overwrite existing commissions).
     *
     * @return array<int, array{unit_label: string, unit_value: float, unit_type: string, item_price: float}>
     */
    public function defaultUnitsForProduct(Product $product): array
    {
        $pricePerKg = (float) ($product->price_per_kg ?? 0);
        $pricePerPiece = (float) ($product->price_per_piece ?? 0);
        $basePrice = (float) ($product->price ?? 0);
        $weightUnit = mb_strtolower(trim((string) ($product->weight_unit ?? '')));

        $allowed = is_array($product->allowed_units)
            ? array_map(static fn ($u): string => mb_strtolower(trim((string) $u)), $product->allowed_units)
            : [];

        $hasPiece = $pricePerPiece > 0 || in_array('piece', $allowed, true) || in_array('pieces', $allowed, true) || $weightUnit === 'piece';
        $hasKg = $pricePerKg > 0 || in_array('kg', $allowed, true) || in_array('g', $allowed, true) || in_array('gm', $allowed, true) || in_array('grams', $allowed, true) || in_array($weightUnit, ['kg', 'g', 'gm', 'grams'], true);

        $rows = [];

        if ($hasKg || ! $hasPiece) {
            $kgPrice = $pricePerKg > 0 ? $pricePerKg : $basePrice;
            $rows = [
                ['unit_label' => '250 g', 'unit_value' => 0.250, 'unit_type' => 'kg', 'item_price' => round($kgPrice * 0.25, 2)],
                ['unit_label' => '500 g', 'unit_value' => 0.500, 'unit_type' => 'kg', 'item_price' => round($kgPrice * 0.50, 2)],
                ['unit_label' => '750 g', 'unit_value' => 0.750, 'unit_type' => 'kg', 'item_price' => round($kgPrice * 0.75, 2)],
                ['unit_label' => '1 kg', 'unit_value' => 1.000, 'unit_type' => 'kg', 'item_price' => round($kgPrice, 2)],
            ];
        } elseif ($hasPiece) {
            $piecePrice = $pricePerPiece > 0 ? $pricePerPiece : $basePrice;
            $rows = [
                ['unit_label' => '1 piece', 'unit_value' => 1.000, 'unit_type' => 'piece', 'item_price' => round($piecePrice, 2)],
            ];
        }

        return $rows;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, BloggerCommissionRate>  $rates
     */
    private function matchRate($rates, float $weight, string $unit): ?BloggerCommissionRate
    {
        $rawUnit = mb_strtolower(trim($unit));
        $normalizedUnit = $this->normalizeUnitType($rawUnit);
        $weightInKg = $this->toKg($weight, $rawUnit);

        // 1. Exact label match (e.g. "500 g" or "1 kg" or "1 piece")
        $formattedLabel = $this->formatLabel($weight, $rawUnit);
        $exact = $rates->first(fn (BloggerCommissionRate $r): bool => mb_strtolower($r->unit_label) === mb_strtolower($formattedLabel));
        if ($exact) {
            return $exact;
        }

        // 2. Match exact numeric weight in kg
        if ($normalizedUnit === 'kg' && $weightInKg !== null) {
            $byValue = $rates->first(function (BloggerCommissionRate $r) use ($weightInKg): bool {
                return $r->unit_type === 'kg'
                    && $r->unit_value !== null
                    && abs((float) $r->unit_value - $weightInKg) < 0.001;
            });
            if ($byValue) {
                return $byValue;
            }

            // 3. Fallback to 1 kg rate (proportional)
            $oneKg = $rates->first(fn (BloggerCommissionRate $r): bool => $r->unit_type === 'kg' && $r->unit_value !== null && abs((float) $r->unit_value - 1.0) < 0.001);
            if ($oneKg) {
                return $oneKg;
            }
        }

        // 4. Fallback to piece rate
        if ($normalizedUnit === 'piece') {
            $pieceRate = $rates->first(fn (BloggerCommissionRate $r): bool => $r->unit_type === 'piece');
            if ($pieceRate) {
                return $pieceRate;
            }
        }

        return $rates->first();
    }

    private function computeUnitMultiplier(BloggerCommissionRate $rate, float $weight, string $unit): float
    {
        $rawUnit = mb_strtolower(trim($unit));
        $normalizedUnit = $this->normalizeUnitType($rawUnit);

        if ($normalizedUnit === 'kg' && $rate->unit_type === 'kg' && $rate->unit_value !== null && (float) $rate->unit_value > 0) {
            $weightInKg = $this->toKg($weight, $rawUnit);
            if ($weightInKg !== null) {
                return $weightInKg / (float) $rate->unit_value;
            }
        }

        if ($normalizedUnit === 'piece') {
            return max(1.0, $weight);
        }

        return 1.0;
    }

    private function normalizeUnitType(string $unit): string
    {
        return match (mb_strtolower(trim($unit))) {
            'g', 'gm', 'gms', 'gram', 'grams', 'kg', 'kgs', 'kilogram', 'kilograms' => 'kg',
            'pc', 'pcs', 'piece', 'pieces' => 'piece',
            default => mb_strtolower(trim($unit)) ?: 'kg',
        };
    }

    private function toKg(float $weight, string $rawUnit): ?float
    {
        if (in_array($rawUnit, ['g', 'gm', 'gms', 'gram', 'grams'], true)) {
            return $weight / 1000.0;
        }

        if (in_array($rawUnit, ['kg', 'kgs', 'kilogram', 'kilograms'], true)) {
            return $weight;
        }

        return null;
    }

    private function formatLabel(float $weight, string $rawUnit): string
    {
        $normalizedUnit = $this->normalizeUnitType($rawUnit);

        if ($normalizedUnit === 'kg') {
            $kg = $this->toKg($weight, $rawUnit) ?? $weight;
            if ($kg < 1) {
                return (int) round($kg * 1000).' g';
            }

            return rtrim(rtrim(number_format($kg, 3, '.', ''), '0'), '.').' kg';
        }

        if ($normalizedUnit === 'piece') {
            $count = (int) round($weight);

            return $count === 1 ? '1 piece' : $count.' pieces';
        }

        return trim($weight.' '.$normalizedUnit);
    }
}
