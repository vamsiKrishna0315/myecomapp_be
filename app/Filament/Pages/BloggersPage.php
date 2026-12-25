<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Blogger;
use App\Models\BloggerOrder;
use App\Models\BloggerPayout;
use App\Services\BloggerCommissionService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

final class BloggersPage extends Page
{
    protected string $view = 'filament.pages.bloggers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Bloggers';

    protected static ?string $navigationLabel = 'Bloggers';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'bloggers';

    /** @var array<int, array{amount: string, paid_by: string, reference: string}> */
    public array $payoutForms = [];

    /** @var array<string, string> */
    public array $newBlogger = [
        'name' => '',
        'username' => '',
        'phone' => '',
        'email' => '',
        'code' => '',
        'status' => Blogger::STATUS_ACTIVE,
        'notes' => '',
    ];

    public bool $showCreateForm = false;

    public bool $showInactive = false;

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('ViewAny:Blogger') ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $pending = Blogger::query()->pending()->count();

            return $pending > 0 ? (string) $pending : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getTitle(): string
    {
        return 'Bloggers';
    }

    public function mount(): void
    {
        $this->initPayoutForms();
    }

    public function toggleCreateForm(): void
    {
        $this->showCreateForm = ! $this->showCreateForm;
    }

    public function createBlogger(): void
    {
        $name = trim($this->newBlogger['name'] ?? '');
        if ($name === '') {
            Notification::make()->title('Blogger name is required.')->danger()->send();

            return;
        }

        $username = trim($this->newBlogger['username'] ?? '');
        if ($username !== '' && Blogger::query()->where('username', $username)->exists()) {
            Notification::make()->title('That username is already taken.')->danger()->send();

            return;
        }

        $service = app(BloggerCommissionService::class);
        $code = mb_strtoupper(trim($this->newBlogger['code'] ?? ''));
        if ($code === '') {
            $code = $service->generateUniqueCode($name);
        } elseif (Blogger::query()->where('code', $code)->exists()) {
            Notification::make()->title('That blogger code is already in use.')->danger()->send();

            return;
        }

        $status = in_array($this->newBlogger['status'] ?? '', [Blogger::STATUS_PENDING, Blogger::STATUS_ACTIVE], true)
            ? $this->newBlogger['status']
            : Blogger::STATUS_ACTIVE;

        $blogger = Blogger::query()->create([
            'name' => $name,
            'username' => $username !== '' ? $username : null,
            'phone' => trim($this->newBlogger['phone'] ?? '') ?: null,
            'email' => trim($this->newBlogger['email'] ?? '') ?: null,
            'code' => $code,
            'status' => $status,
            'notes' => trim($this->newBlogger['notes'] ?? '') ?: null,
            'approved_at' => $status === Blogger::STATUS_ACTIVE ? now() : null,
        ]);

        $this->payoutForms[$blogger->id] = [
            'amount' => '',
            'paid_by' => BloggerPayout::METHOD_CASH,
            'reference' => '',
        ];

        $this->newBlogger = [
            'name' => '',
            'username' => '',
            'phone' => '',
            'email' => '',
            'code' => '',
            'status' => Blogger::STATUS_ACTIVE,
            'notes' => '',
        ];
        $this->showCreateForm = false;

        Notification::make()
            ->title("Blogger {$blogger->name} added with code {$blogger->code}.")
            ->success()
            ->send();
    }

    public function approveBlogger(int $bloggerId): void
    {
        $blogger = Blogger::query()->find($bloggerId);
        if (! $blogger) {
            return;
        }

        $blogger->update([
            'status' => Blogger::STATUS_ACTIVE,
            'approved_at' => now(),
            'deactivated_at' => null,
        ]);

        Notification::make()
            ->title("{$blogger->name} approved and activated.")
            ->success()
            ->send();
    }

    public function switchOffBlogger(int $bloggerId): void
    {
        $blogger = Blogger::query()->find($bloggerId);
        if (! $blogger) {
            return;
        }

        $blogger->update([
            'status' => Blogger::STATUS_INACTIVE,
            'deactivated_at' => now(),
        ]);

        Notification::make()
            ->title("{$blogger->name} switched off.")
            ->warning()
            ->send();
    }

    public function reactivateBlogger(int $bloggerId): void
    {
        $blogger = Blogger::query()->find($bloggerId);
        if (! $blogger) {
            return;
        }

        $blogger->update([
            'status' => Blogger::STATUS_ACTIVE,
            'approved_at' => $blogger->approved_at ?? now(),
            'deactivated_at' => null,
        ]);

        Notification::make()
            ->title("{$blogger->name} reactivated.")
            ->success()
            ->send();
    }

    public function recordPayout(int $bloggerId): void
    {
        $blogger = Blogger::query()->find($bloggerId);
        if (! $blogger) {
            return;
        }

        $form = $this->payoutForms[$bloggerId] ?? [];
        $amount = (float) ($form['amount'] ?? 0);

        if ($amount <= 0) {
            Notification::make()
                ->title('Enter a valid payout amount greater than 0.')
                ->danger()
                ->send();

            return;
        }

        $paidBy = (string) ($form['paid_by'] ?? BloggerPayout::METHOD_CASH);
        $reference = isset($form['reference']) ? (string) $form['reference'] : null;

        app(BloggerCommissionService::class)->recordPayout(
            $blogger,
            $amount,
            $paidBy,
            $reference,
            Auth::id()
        );

        $this->payoutForms[$bloggerId] = [
            'amount' => '',
            'paid_by' => BloggerPayout::METHOD_CASH,
            'reference' => '',
        ];

        Notification::make()
            ->title('Payout of Rs '.number_format($amount, 2)." recorded for {$blogger->name}.")
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $bloggers = $this->loadBloggers();

        $activeBloggers = $bloggers->where('status', Blogger::STATUS_ACTIVE)->values();
        $pendingBloggers = $bloggers->where('status', Blogger::STATUS_PENDING)->values();
        $inactiveBloggers = $bloggers->where('status', Blogger::STATUS_INACTIVE)->values();

        foreach ($bloggers as $blogger) {
            if (! isset($this->payoutForms[$blogger->id])) {
                $this->payoutForms[$blogger->id] = [
                    'amount' => '',
                    'paid_by' => BloggerPayout::METHOD_CASH,
                    'reference' => '',
                ];
            }
        }

        $totalOrders = BloggerOrder::query()
            ->where('status', '!=', BloggerOrder::STATUS_CANCELLED)
            ->count();

        $deliveredOrdersQuery = BloggerOrder::query()
            ->where('status', BloggerOrder::STATUS_EARNED);

        $deliveredCount = (clone $deliveredOrdersQuery)->count();
        $deliveredSales = (float) (clone $deliveredOrdersQuery)->sum('order_total');

        $commissionOwed = $activeBloggers->sum(fn (Blogger $b): float => max(0.0, $b->balance));

        return [
            'stats' => [
                'total_orders' => $totalOrders,
                'delivered_orders' => $deliveredCount,
                'delivered_sales' => $deliveredSales,
                'commission_owed' => $commissionOwed,
                'active_bloggers' => $activeBloggers->count(),
                'pending_bloggers' => $pendingBloggers->count(),
            ],
            'activeBloggers' => $activeBloggers,
            'pendingBloggers' => $pendingBloggers,
            'inactiveBloggers' => $inactiveBloggers,
            'paymentMethods' => BloggerPayout::paymentMethods(),
        ];
    }

    /**
     * @return Collection<int, Blogger>
     */
    private function loadBloggers(): Collection
    {
        return Blogger::query()
            ->with([
                'bloggerOrders' => fn ($q) => $q
                    ->with('order:id,order_number,total_amount,subtotal,created_at,delivered_at')
                    ->where('status', BloggerOrder::STATUS_EARNED)
                    ->orderByDesc('delivered_at'),
                'payouts' => fn ($q) => $q->orderByDesc('paid_at')->limit(10),
            ])
            ->withCount([
                'bloggerOrders as delivered_count' => fn ($q) => $q->where('status', BloggerOrder::STATUS_EARNED),
            ])
            ->withSum([
                'bloggerOrders as earned_total' => fn ($q) => $q->where('status', BloggerOrder::STATUS_EARNED),
            ], 'commission_amount')
            ->withSum('payouts as paid_total', 'amount')
            ->orderByDesc('delivered_count')
            ->orderBy('name')
            ->get();
    }

    private function initPayoutForms(): void
    {
        foreach (Blogger::query()->pluck('id') as $id) {
            $this->payoutForms[$id] = [
                'amount' => '',
                'paid_by' => BloggerPayout::METHOD_CASH,
                'reference' => '',
            ];
        }
    }
}

