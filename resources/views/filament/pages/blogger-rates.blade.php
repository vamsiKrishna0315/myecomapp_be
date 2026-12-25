<x-filament-panels::page>
    <style>
        .br-wrap { display: flex; flex-direction: column; gap: 1.5rem; }
        .br-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.35rem 1.5rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
        .dark .br-card { background: #18181b; border-color: #27272a; }
        .br-title { font-size: 1.05rem; font-weight: 800; color: #111827; margin: 0; }
        .dark .br-title { color: #f4f4f5; }
        .br-sub { font-size: 0.85rem; color: #64748b; margin-top: 0.25rem; }
        .br-gift-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 1rem; align-items: end; }
        .br-field { display: flex; flex-direction: column; gap: 0.3rem; }
        .br-field label { font-size: 0.78rem; font-weight: 700; color: #374151; }
        .dark .br-field label { color: #e4e4e7; }
        .br-input { width: 100%; border: 1px solid #d1d5db; border-radius: 0.6rem; padding: 0.55rem 0.75rem; font-size: 0.9rem; background: #fff; color: #111827; }
        .dark .br-input { background: #09090b; border-color: #3f3f46; color: #f4f4f5; }
        .br-btn { display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700; border-radius: 0.6rem; padding: 0.58rem 1.1rem; cursor: pointer; border: 1px solid #4f46e5; background: #4f46e5; color: #fff; }
        .br-btn:hover { opacity: 0.92; }

        .br-pills { display: flex; flex-wrap: wrap; gap: 0.55rem; }
        .br-pill { border: 1px solid #e2e8f0; background: #fff; color: #334155; font-size: 0.82rem; font-weight: 700; padding: 0.48rem 0.95rem; border-radius: 999px; cursor: pointer; transition: all 0.15s; }
        .dark .br-pill { background: #18181b; border-color: #3f3f46; color: #e4e4e7; }
        .br-pill-active { background: #4f46e5; border-color: #4f46e5; color: #fff; }

        .br-table-wrap { overflow-x: auto; margin-top: 1rem; border: 1px solid #e5e7eb; border-radius: 0.85rem; }
        .dark .br-table-wrap { border-color: #27272a; }
        .br-table { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
        .br-table thead { background: #faf7f0; }
        .dark .br-table thead { background: #27272a; }
        .br-table th { text-align: left; font-size: 0.7rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase; color: #64748b; padding: 0.75rem 1rem; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .dark .br-table th { color: #a1a1aa; border-color: #3f3f46; }
        .br-table td { padding: 0.75rem 1rem; border-bottom: 1px solid #f1f5f9; color: #111827; vertical-align: middle; }
        .dark .br-table td { border-color: #27272a; color: #f4f4f5; }
        .br-table tr:last-child td { border-bottom: none; }
        .br-comm-input { width: 120px; border: 1px solid #d1d5db; border-radius: 0.55rem; padding: 0.42rem 0.6rem; font-size: 0.88rem; background: #fff; color: #111827; }
        .dark .br-comm-input { background: #09090b; border-color: #3f3f46; color: #f4f4f5; }
        .br-empty { padding: 2rem; text-align: center; color: #6b7280; font-size: 0.9rem; }
        .br-toggle { display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; font-weight: 600; cursor: pointer; margin-top: 0.75rem; }
    </style>

    <div class="br-wrap">
        {{-- Free Gift Configuration Card --}}
        <div class="br-card">
            <h2 class="br-title">Free gift for blogger orders</h2>
            <p class="br-sub">
                Customers who use a blogger's code and order Rs {{ number_format((float) $freeGiftMinOrderAmount, 0) }} or more get this free. Change it from time to time.
            </p>

            <form wire:submit="saveFreeGift">
                <label class="br-toggle">
                    <input type="checkbox" wire:model="isEnabled" />
                    <span>Blogger program enabled</span>
                </label>

                <div class="br-gift-grid">
                    <div class="br-field">
                        <label>Free gift (item name)</label>
                        <input
                            type="text"
                            wire:model="freeGiftItemName"
                            class="br-input"
                            placeholder="For example, Chicken lollipop"
                        />
                    </div>
                    <div class="br-field">
                        <label>Minimum order (Rs)</label>
                        <input
                            type="number"
                            step="1"
                            min="0"
                            wire:model="freeGiftMinOrderAmount"
                            class="br-input"
                        />
                    </div>
                </div>

                <div style="margin-top:1rem;">
                    <button type="submit" class="br-btn">Save free gift</button>
                </div>
            </form>
        </div>

        {{-- Category Filter Pills --}}
        <div class="br-pills">
            @foreach ($categories as $category)
                <button
                    type="button"
                    wire:click="selectCategory({{ $category->id }})"
                    class="br-pill {{ $selectedCategoryId === $category->id ? 'br-pill-active' : '' }}"
                >
                    {{ $category->category_name }}
                </button>
            @endforeach
        </div>

        {{-- Commission Rates Per Item Table --}}
        <div class="br-card">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem;">
                <div>
                    <h2 class="br-title">Blogger commission per item</h2>
                    <p class="br-sub">Rs earned for the blogger on each unit sold. Enter 0 for no commission.</p>
                </div>
                @if (count($rateRows) > 0)
                    <button type="button" wire:click="saveRates" class="br-btn">
                        Save rates
                    </button>
                @endif
            </div>

            <div class="br-table-wrap">
                @if (count($rateRows) === 0)
                    <div class="br-empty">
                        No products found in this category.
                    </div>
                @else
                    <table class="br-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Unit</th>
                                <th>Item Price (Rs)</th>
                                <th>Blogger Commission (Rs)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rateRows as $index => $row)
                                <tr wire:key="rate-{{ $row['product_id'] }}-{{ $row['unit_label'] }}">
                                    <td style="font-weight:700;">{{ mb_strtoupper($row['product_name']) }}</td>
                                    <td>{{ $row['unit_label'] }}</td>
                                    <td>{{ rtrim(rtrim(number_format((float) $row['item_price'], 2, '.', ''), '0'), '.') }}</td>
                                    <td>
                                        <input
                                            type="number"
                                            step="0.5"
                                            min="0"
                                            wire:model="rateRows.{{ $index }}.commission_amount"
                                            class="br-comm-input"
                                        />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if (count($rateRows) > 0)
                <div style="margin-top:1rem;">
                    <button type="button" wire:click="saveRates" class="br-btn">
                        Save rates
                    </button>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>

