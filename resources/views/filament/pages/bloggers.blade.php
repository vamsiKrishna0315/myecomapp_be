<x-filament-panels::page>
    <style>
        .bl-wrap { display: flex; flex-direction: column; gap: 1.5rem; }
        .bl-kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; }
        .bl-kpi { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.25rem 1.35rem; box-shadow: 0 1px 2px rgba(0,0,0,0.03); }
        .dark .bl-kpi { background: #18181b; border-color: #27272a; }
        .bl-kpi-label { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #6b7280; margin-bottom: 0.35rem; }
        .bl-kpi-value { font-size: 1.85rem; font-weight: 800; color: #111827; line-height: 1.15; }
        .dark .bl-kpi-value { color: #f4f4f5; }
        .bl-kpi-sub { font-size: 0.8rem; color: #6b7280; margin-top: 0.35rem; }

        .bl-toolbar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; }
        .bl-section-title { font-size: 1.05rem; font-weight: 700; color: #111827; margin: 0; }
        .dark .bl-section-title { color: #f4f4f5; }

        .bl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem; }
        .bl-card { background: #fffdf8; border: 1px solid #ebe4d5; border-radius: 1rem; padding: 1.25rem; display: flex; flex-direction: column; gap: 0.8rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03); }
        .dark .bl-card { background: #18181b; border-color: #3f3f46; }
        .bl-card-pending { background: #fffbeb; border-color: #fde68a; }
        .dark .bl-card-pending { background: #272112; border-color: #854d0e; }
        .bl-card-inactive { background: #f9fafb; border-color: #e5e7eb; opacity: 0.9; }
        .dark .bl-card-inactive { background: #18181b; border-color: #27272a; }

        .bl-name { font-size: 1.05rem; font-weight: 800; color: #111827; }
        .dark .bl-name { color: #f4f4f5; }
        .bl-meta { font-size: 0.8rem; color: #64748b; line-height: 1.45; }
        .bl-meta strong { color: #334155; }
        .dark .bl-meta strong { color: #e4e4e7; }
        .bl-balance { font-size: 0.85rem; color: #374151; font-weight: 500; }
        .dark .bl-balance { color: #d4d4d8; }
        .bl-balance strong { font-weight: 800; color: #111827; }
        .dark .bl-balance strong { color: #f4f4f5; }

        .bl-details summary { cursor: pointer; font-size: 0.85rem; font-weight: 700; color: #991b1b; list-style: revert; }
        .dark .bl-details summary { color: #fca5a5; }
        .bl-orders-list { margin-top: 0.5rem; border: 1px solid #e5e7eb; border-radius: 0.65rem; background: #fff; overflow: hidden; }
        .dark .bl-orders-list { background: #09090b; border-color: #27272a; }
        .bl-order-row { display: flex; justify-content: space-between; align-items: center; padding: 0.5rem 0.7rem; font-size: 0.78rem; border-bottom: 1px solid #f3f4f6; gap: 0.5rem; }
        .dark .bl-order-row { border-color: #27272a; }
        .bl-order-row:last-child { border-bottom: none; }

        .bl-link { font-size: 0.78rem; color: #475569; word-break: break-all; background: #f8fafc; padding: 0.45rem 0.6rem; border-radius: 0.5rem; border: 1px solid #e2e8f0; }
        .dark .bl-link { background: #09090b; border-color: #27272a; color: #cbd5e1; }

        .bl-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; font-size: 0.82rem; font-weight: 700; border-radius: 0.6rem; padding: 0.5rem 0.9rem; cursor: pointer; border: 1px solid #d1d5db; background: #fff; color: #111827; transition: opacity 0.15s; }
        .bl-btn:hover { opacity: 0.9; }
        .dark .bl-btn { background: #27272a; border-color: #3f3f46; color: #f4f4f5; }
        .bl-btn-primary { background: #4f46e5; border-color: #4f46e5; color: #fff; }
        .bl-btn-success { background: #059669; border-color: #059669; color: #fff; }
        .bl-btn-danger { background: #fff; border-color: #fca5a5; color: #b91c1c; }

        .bl-payout-box { background: #f4efe6; border-radius: 0.75rem; padding: 0.95rem; display: flex; flex-direction: column; gap: 0.65rem; margin-top: 0.25rem; }
        .dark .bl-payout-box { background: #27272a; }
        .bl-field { display: flex; flex-direction: column; gap: 0.25rem; }
        .bl-field label { font-size: 0.75rem; font-weight: 700; color: #374151; }
        .dark .bl-field label { color: #e4e4e7; }
        .bl-input, .bl-select { width: 100%; border: 1px solid #d1d5db; border-radius: 0.55rem; padding: 0.48rem 0.65rem; font-size: 0.85rem; background: #fff; color: #111827; }
        .dark .bl-input, .dark .bl-select { background: #09090b; border-color: #3f3f46; color: #f4f4f5; }

        .bl-create-panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 1rem; padding: 1.25rem; }
        .dark .bl-create-panel { background: #18181b; border-color: #27272a; }
        .bl-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0.85rem; margin-top: 0.85rem; }
        .bl-empty { background: #fff; border: 1px dashed #d1d5db; border-radius: 0.9rem; padding: 1.5rem; text-align: center; color: #6b7280; font-size: 0.9rem; }
        .dark .bl-empty { background: #18181b; border-color: #3f3f46; }
        .bl-badge { display: inline-block; font-size: 0.68rem; font-weight: 700; padding: 0.15rem 0.5rem; border-radius: 999px; background: #fef3c7; color: #92400e; }
    </style>

    <div class="bl-wrap">
        {{-- KPI Cards --}}
        <div class="bl-kpi-grid">
            <div class="bl-kpi">
                <div class="bl-kpi-label">Blogger Orders</div>
                <div class="bl-kpi-value">{{ number_format($stats['total_orders']) }}</div>
                <div class="bl-kpi-sub">{{ $stats['delivered_orders'] }} delivered</div>
            </div>
            <div class="bl-kpi">
                <div class="bl-kpi-label">Blogger Sales</div>
                <div class="bl-kpi-value">Rs {{ number_format($stats['delivered_sales'], 0) }}</div>
                <div class="bl-kpi-sub">Delivered orders</div>
            </div>
            <div class="bl-kpi">
                <div class="bl-kpi-label">Commission Owed</div>
                <div class="bl-kpi-value">Rs {{ number_format($stats['commission_owed'], 0) }}</div>
                <div class="bl-kpi-sub">Across active bloggers</div>
            </div>
            <div class="bl-kpi">
                <div class="bl-kpi-label">Active Bloggers</div>
                <div class="bl-kpi-value">{{ number_format($stats['active_bloggers']) }}</div>
                <div class="bl-kpi-sub">{{ $stats['pending_bloggers'] }} waiting for approval</div>
            </div>
        </div>

        {{-- Top Action Bar --}}
        <div class="bl-toolbar">
            <h2 class="bl-section-title">Manage Bloggers</h2>
            <div style="display:flex; gap:0.6rem; flex-wrap:wrap;">
                <a href="{{ \App\Filament\Pages\BloggerRatesPage::getUrl() }}" class="bl-btn">
                    Configure Blogger Rates
                </a>
                <button type="button" wire:click="toggleCreateForm" class="bl-btn bl-btn-primary">
                    {{ $showCreateForm ? 'Close Form' : '+ Add Blogger' }}
                </button>
            </div>
        </div>

        {{-- Add Blogger Form --}}
        @if ($showCreateForm)
            <div class="bl-create-panel">
                <h3 style="font-size:0.95rem; font-weight:700; margin:0;">Add New Blogger</h3>
                <form wire:submit="createBlogger">
                    <div class="bl-form-grid">
                        <div class="bl-field">
                            <label>Full Name *</label>
                            <input type="text" wire:model="newBlogger.name" class="bl-input" placeholder="e.g. Shahid Khan" required />
                        </div>
                        <div class="bl-field">
                            <label>Handle / Username</label>
                            <input type="text" wire:model="newBlogger.username" class="bl-input" placeholder="e.g. shahidkhan786" />
                        </div>
                        <div class="bl-field">
                            <label>Phone</label>
                            <input type="text" wire:model="newBlogger.phone" class="bl-input" placeholder="9876543210" />
                        </div>
                        <div class="bl-field">
                            <label>Email</label>
                            <input type="email" wire:model="newBlogger.email" class="bl-input" placeholder="blogger@example.com" />
                        </div>
                        <div class="bl-field">
                            <label>Custom Code (optional)</label>
                            <input type="text" wire:model="newBlogger.code" class="bl-input" placeholder="Auto-generated if empty" />
                        </div>
                        <div class="bl-field">
                            <label>Initial Status</label>
                            <select wire:model="newBlogger.status" class="bl-select">
                                <option value="active">Active immediately</option>
                                <option value="pending">Waiting for approval</option>
                            </select>
                        </div>
                    </div>
                    <div class="bl-field" style="margin-top:0.85rem;">
                        <label>Notes (optional)</label>
                        <input type="text" wire:model="newBlogger.notes" class="bl-input" placeholder="Instagram link, city, agreement note..." />
                    </div>
                    <div style="margin-top:1rem; display:flex; gap:0.6rem;">
                        <button type="submit" class="bl-btn bl-btn-primary">Save Blogger</button>
                        <button type="button" wire:click="toggleCreateForm" class="bl-btn">Cancel</button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Waiting for Approval --}}
        @if ($pendingBloggers->isNotEmpty())
            <div>
                <h2 class="bl-section-title" style="margin-bottom:0.85rem;">
                    Waiting for approval ({{ $pendingBloggers->count() }})
                </h2>
                <div class="bl-grid">
                    @foreach ($pendingBloggers as $blogger)
                        <div class="bl-card bl-card-pending" wire:key="pending-{{ $blogger->id }}">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                                <div>
                                    <div class="bl-name">{{ $blogger->name }}</div>
                                    <div class="bl-meta">
                                        @if ($blogger->username) {{ $blogger->username }} · @endif
                                        Code <strong>{{ $blogger->code }}</strong>
                                    </div>
                                </div>
                                <span class="bl-badge">Pending</span>
                            </div>
                            @if ($blogger->phone || $blogger->email)
                                <div class="bl-meta">{{ implode(' · ', array_filter([$blogger->phone, $blogger->email])) }}</div>
                            @endif
                            @if ($blogger->notes)
                                <div class="bl-meta">{{ $blogger->notes }}</div>
                            @endif
                            <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                                <button type="button" wire:click="approveBlogger({{ $blogger->id }})" class="bl-btn bl-btn-success">
                                    Approve
                                </button>
                                <button type="button" wire:click="switchOffBlogger({{ $blogger->id }})" class="bl-btn bl-btn-danger">
                                    Decline
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Active Bloggers --}}
        <div>
            <h2 class="bl-section-title" style="margin-bottom:0.85rem;">Active bloggers</h2>
            @if ($activeBloggers->isEmpty())
                <div class="bl-empty">
                    No active bloggers yet. Click <strong>+ Add Blogger</strong> above to create your first blogger code.
                </div>
            @else
                <div class="bl-grid">
                    @foreach ($activeBloggers as $blogger)
                        <div class="bl-card" wire:key="active-{{ $blogger->id }}">
                            <div>
                                <div class="bl-name">{{ $blogger->name }}</div>
                                <div class="bl-meta">
                                    @if ($blogger->username) {{ $blogger->username }} · @endif
                                    Code <strong>{{ $blogger->code }}</strong> · {{ $blogger->delivered_count }} delivered
                                </div>
                            </div>

                            <div class="bl-balance">
                                <strong>Balance: Rs {{ number_format($blogger->balance, 0) }}</strong>
                                · Earned Rs {{ number_format($blogger->earned_total, 0) }}
                                · Paid Rs {{ number_format($blogger->paid_total, 0) }}
                            </div>

                            <details class="bl-details">
                                <summary>Sales details ({{ $blogger->delivered_count }} delivered)</summary>
                                @if ($blogger->bloggerOrders->isEmpty())
                                    <div class="bl-meta" style="margin-top:0.4rem;">No delivered orders yet.</div>
                                @else
                                    <div class="bl-orders-list">
                                        @foreach ($blogger->bloggerOrders as $bOrder)
                                            <div class="bl-order-row">
                                                <div>
                                                    <div style="font-weight:700;">{{ $bOrder->order?->order_number ?? 'Order #'.$bOrder->order_id }}</div>
                                                    <div class="bl-meta" style="font-size:0.72rem;">
                                                        {{ $bOrder->delivered_at?->format('d M Y') ?? '—' }} · Sale Rs {{ number_format((float) $bOrder->order_total, 0) }}
                                                        @if ($bOrder->free_gift_item_name) · Gift: {{ $bOrder->free_gift_item_name }} @endif
                                                    </div>
                                                </div>
                                                <div style="font-weight:800; color:#059669;">
                                                    +Rs {{ number_format((float) $bOrder->commission_amount, 2) }}
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </details>

                            <div class="bl-link">{{ $blogger->share_url }}</div>

                            <div>
                                <button
                                    type="button"
                                    wire:click="switchOffBlogger({{ $blogger->id }})"
                                    wire:confirm="Switch off {{ $blogger->name }}? Their order and payout history will be kept."
                                    class="bl-btn"
                                >
                                    Switch off
                                </button>
                            </div>

                            {{-- Payout Recording Form --}}
                            <form wire:submit="recordPayout({{ $blogger->id }})" class="bl-payout-box">
                                <div class="bl-field">
                                    <label>Amount (Rs)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="1"
                                        wire:model="payoutForms.{{ $blogger->id }}.amount"
                                        class="bl-input"
                                        placeholder="e.g. {{ max(0, (int) $blogger->balance) ?: 60 }}"
                                        required
                                    />
                                </div>
                                <div class="bl-field">
                                    <label>Paid by</label>
                                    <select wire:model="payoutForms.{{ $blogger->id }}.paid_by" class="bl-select">
                                        @foreach ($paymentMethods as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="bl-field">
                                    <label>Reference (optional)</label>
                                    <input
                                        type="text"
                                        wire:model="payoutForms.{{ $blogger->id }}.reference"
                                        class="bl-input"
                                        placeholder="UPI reference or note"
                                    />
                                </div>
                                <button type="submit" class="bl-btn bl-btn-primary" style="width:fit-content;">
                                    Record payout
                                </button>
                            </form>

                            @if ($blogger->payouts->isNotEmpty())
                                <details class="bl-details">
                                    <summary>Payout history ({{ $blogger->payouts->count() }})</summary>
                                    <div class="bl-orders-list">
                                        @foreach ($blogger->payouts as $payout)
                                            <div class="bl-order-row">
                                                <div>
                                                    <div style="font-weight:700;">{{ $paymentMethods[$payout->paid_by] ?? ucfirst($payout->paid_by) }}</div>
                                                    <div class="bl-meta" style="font-size:0.72rem;">
                                                        {{ $payout->paid_at?->format('d M Y, h:i A') }}
                                                        @if ($payout->reference) · {{ $payout->reference }} @endif
                                                    </div>
                                                </div>
                                                <div style="font-weight:800;">Rs {{ number_format((float) $payout->amount, 2) }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </details>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Inactive / Switched Off Bloggers --}}
        @if ($inactiveBloggers->isNotEmpty())
            <div>
                <button
                    type="button"
                    wire:click="$toggle('showInactive')"
                    class="bl-btn"
                >
                    {{ $showInactive ? 'Hide' : 'Show' }} switched off bloggers ({{ $inactiveBloggers->count() }})
                </button>

                @if ($showInactive)
                    <div class="bl-grid" style="margin-top:0.85rem;">
                        @foreach ($inactiveBloggers as $blogger)
                            <div class="bl-card bl-card-inactive" wire:key="inactive-{{ $blogger->id }}">
                                <div>
                                    <div class="bl-name">{{ $blogger->name }}</div>
                                    <div class="bl-meta">
                                        @if ($blogger->username) {{ $blogger->username }} · @endif
                                        Code <strong>{{ $blogger->code }}</strong> · {{ $blogger->delivered_count }} delivered
                                    </div>
                                </div>
                                <div class="bl-balance">
                                    <strong>Balance: Rs {{ number_format($blogger->balance, 0) }}</strong>
                                    · Earned Rs {{ number_format($blogger->earned_total, 0) }}
                                    · Paid Rs {{ number_format($blogger->paid_total, 0) }}
                                </div>
                                <div>
                                    <button type="button" wire:click="reactivateBlogger({{ $blogger->id }})" class="bl-btn bl-btn-success">
                                        Reactivate
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>

