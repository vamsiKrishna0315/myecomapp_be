<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('slug')
                    ->searchable()
                    ->copyable()
                    ->formatStateUsing(fn (string $state): string => '/'.ltrim($state, '/')),

                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => $state === Page::TYPE_POLICY ? 'warning' : 'info')
                    ->sortable(),

                TextColumn::make('footer_group')
                    ->label('Footer Section')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        Page::FOOTER_GROUP_QUICK_LINKS => 'Quick Links',
                        Page::FOOTER_GROUP_SUPPORT_POLICY => 'Support & Policy',
                        default => '—',
                    })
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),

                ToggleColumn::make('show_in_footer')
                    ->label('In Footer'),

                ToggleColumn::make('status')
                    ->label('Published'),

                IconColumn::make('is_system')
                    ->label('System')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        Page::TYPE_PAGE => 'Page',
                        Page::TYPE_POLICY => 'Policy',
                    ]),
                SelectFilter::make('footer_group')
                    ->label('Footer Section')
                    ->options([
                        Page::FOOTER_GROUP_QUICK_LINKS => 'Quick Links',
                        Page::FOOTER_GROUP_SUPPORT_POLICY => 'Support & Policy',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        '1' => 'Published',
                        '0' => 'Draft',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Page $record): bool => $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records): void {
                            $records
                                ->reject(fn (Page $record): bool => $record->is_system)
                                ->each->delete();
                        }),
                ]),
            ])
            ->defaultSort('sort_order', 'asc');
    }
}

