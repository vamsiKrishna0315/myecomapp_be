<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Page;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

final class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page Content')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Page $record): void {
                                        if ($record?->is_system || filled($get('slug'))) {
                                            return;
                                        }

                                        $set('slug', Str::slug((string) $state));
                                    }),

                                TextInput::make('slug')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->disabled(fn (?Page $record): bool => (bool) $record?->is_system)
                                    ->dehydrated()
                                    ->helperText('URL slug without leading slash, e.g. privacy-policy. Locked for system pages.'),
                            ]),

                        Textarea::make('excerpt')
                            ->label('Summary / Excerpt')
                            ->rows(2)
                            ->maxLength(500)
                            ->helperText('Short summary shown below the title and used as fallback meta description.')
                            ->columnSpanFull(),

                        RichEditor::make('content')
                            ->label('Body Content')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'strike',
                                'h2',
                                'h3',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                                'link',
                                'undo',
                                'redo',
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make('Publishing & Footer Placement')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Select::make('type')
                                    ->options([
                                        Page::TYPE_PAGE => 'Page',
                                        Page::TYPE_POLICY => 'Policy',
                                    ])
                                    ->default(Page::TYPE_POLICY)
                                    ->required(),

                                Select::make('footer_group')
                                    ->label('Footer Section')
                                    ->options([
                                        Page::FOOTER_GROUP_QUICK_LINKS => 'Quick Links',
                                        Page::FOOTER_GROUP_SUPPORT_POLICY => 'Support & Policy',
                                    ])
                                    ->placeholder('Not shown in footer')
                                    ->visible(fn (Get $get): bool => (bool) $get('show_in_footer'))
                                    ->required(fn (Get $get): bool => (bool) $get('show_in_footer')),

                                TextInput::make('sort_order')
                                    ->label('Sort Order')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0),
                            ]),

                        Grid::make(3)
                            ->schema([
                                Toggle::make('status')
                                    ->label('Published')
                                    ->default(true)
                                    ->onColor('success')
                                    ->offColor('danger'),

                                Toggle::make('show_in_footer')
                                    ->label('Show in Footer')
                                    ->default(true)
                                    ->live(),

                                DateTimePicker::make('published_at')
                                    ->label('Effective / Published Date')
                                    ->default(now()),
                            ]),
                    ])
                    ->columnSpanFull(),

                Section::make('SEO Meta')
                    ->description('Stored in meta_tags and returned automatically in the API response.')
                    ->collapsible()
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('meta_title')
                                    ->label('Meta Title')
                                    ->maxLength(255),

                                TextInput::make('meta_keywords')
                                    ->label('Meta Keywords')
                                    ->maxLength(255),
                            ]),

                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->rows(2)
                            ->maxLength(500)
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('canonical_url')
                                    ->label('Canonical URL')
                                    ->url()
                                    ->maxLength(500),

                                Toggle::make('noindex')
                                    ->label('Hide from search engines (noindex)')
                                    ->default(false),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}

