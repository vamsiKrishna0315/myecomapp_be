<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\CookieConsentSetting;
use App\Models\Page as CmsPage;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

final class CookieConsentSettings extends Page implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];

    protected string $view = 'filament.pages.cookie-consent-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Build My Site';

    protected static ?string $navigationLabel = 'Cookie Consent';

    public static function getNavigationLabel(): string
    {
        return 'Cookie Consent';
    }

    public function getTitle(): string
    {
        return 'Cookie Consent Settings';
    }

    public function mount(): void
    {
        $settings = CookieConsentSetting::current();

        $this->form->fill([
            'is_enabled' => (bool) $settings->is_enabled,
            'version' => $settings->version,
            'banner_position' => $settings->banner_position,
            'consent_expiry_days' => $settings->consent_expiry_days,
            'banner_title' => $settings->banner_title,
            'banner_message' => $settings->banner_message,
            'accept_all_label' => $settings->accept_all_label,
            'reject_all_label' => $settings->reject_all_label,
            'customize_label' => $settings->customize_label,
            'privacy_policy_slug' => $settings->privacy_policy_slug,
            'cookie_policy_slug' => $settings->cookie_policy_slug,
            'categories' => $settings->resolvedCategories(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $policyOptions = fn (): array => CmsPage::query()
            ->published()
            ->where('type', CmsPage::TYPE_POLICY)
            ->orderBy('title')
            ->pluck('title', 'slug')
            ->all();

        return $schema
            ->components([
                Section::make('Banner Configuration')
                    ->schema([
                        Grid::make(4)
                            ->schema([
                                Toggle::make('is_enabled')
                                    ->label('Enable Banner')
                                    ->default(true)
                                    ->inline(false),

                                TextInput::make('version')
                                    ->label('Policy Version')
                                    ->helperText('Bump (e.g. 1.0 → 1.1) to re-prompt all visitors.')
                                    ->required()
                                    ->maxLength(32),

                                Select::make('banner_position')
                                    ->label('Banner Position')
                                    ->options([
                                        'bottom' => 'Bottom Bar',
                                        'bottom-left' => 'Bottom Left Card',
                                    ])
                                    ->required(),

                                TextInput::make('consent_expiry_days')
                                    ->label('Expiry (Days)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(730)
                                    ->required(),
                            ]),

                        TextInput::make('banner_title')
                            ->label('Banner Title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('banner_message')
                            ->label('Banner Message')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),

                        Grid::make(3)
                            ->schema([
                                TextInput::make('accept_all_label')
                                    ->label('Accept All Label')
                                    ->required()
                                    ->maxLength(64),

                                TextInput::make('reject_all_label')
                                    ->label('Reject Non-Essential Label')
                                    ->required()
                                    ->maxLength(64),

                                TextInput::make('customize_label')
                                    ->label('Preferences Button Label')
                                    ->required()
                                    ->maxLength(64),
                            ]),

                        Grid::make(2)
                            ->schema([
                                Select::make('privacy_policy_slug')
                                    ->label('Privacy Policy Page')
                                    ->options($policyOptions)
                                    ->searchable()
                                    ->nullable(),

                                Select::make('cookie_policy_slug')
                                    ->label('Cookie Policy Page')
                                    ->options($policyOptions)
                                    ->searchable()
                                    ->nullable(),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('Consent Categories')
                    ->description('The "necessary" category is always enforced as required and enabled.')
                    ->schema([
                        Repeater::make('categories')
                            ->schema([
                                Grid::make(4)
                                    ->schema([
                                        TextInput::make('key')
                                            ->required()
                                            ->maxLength(32),
                                        TextInput::make('title')
                                            ->required()
                                            ->maxLength(100),
                                        Toggle::make('required')
                                            ->label('Required')
                                            ->inline(false),
                                        Toggle::make('default')
                                            ->label('Default On')
                                            ->inline(false),
                                    ]),
                                Textarea::make('description')
                                    ->rows(2)
                                    ->required()
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(0)
                            ->reorderable()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        // Always keep `necessary` locked as required & enabled
        if (isset($state['categories']) && is_array($state['categories'])) {
            $state['categories'] = collect($state['categories'])
                ->map(function (array $cat): array {
                    if (($cat['key'] ?? '') === 'necessary') {
                        $cat['required'] = true;
                        $cat['default'] = true;
                    }

                    return $cat;
                })
                ->values()
                ->all();
        }

        $setting = CookieConsentSetting::query()->first();

        if ($setting) {
            $setting->update($state);
        } else {
            CookieConsentSetting::query()->create($state);
        }

        Notification::make()
            ->title('Cookie consent settings saved.')
            ->success()
            ->send();
    }
}

