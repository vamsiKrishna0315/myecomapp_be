<?php

declare(strict_types=1);

namespace App\Filament\Resources\CookieConsentLogs\Tables;

use App\Models\CookieConsentLog;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class CookieConsentLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('consent_id')
                    ->label('Consent ID')
                    ->searchable()
                    ->copyable()
                    ->limit(16),

                TextColumn::make('customer.full_name')
                    ->label('Customer')
                    ->placeholder('Guest')
                    ->searchable(),

                TextColumn::make('policy_version')
                    ->label('Version')
                    ->badge()
                    ->sortable(),

                TextColumn::make('action')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CookieConsentLog::ACTION_ACCEPT_ALL => 'success',
                        CookieConsentLog::ACTION_REJECT_ALL => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),

                TextColumn::make('preferences')
                    ->formatStateUsing(function ($state): string {
                        if (! is_array($state)) {
                            return '—';
                        }

                        return collect($state)
                            ->map(fn ($enabled, $key): string => $key.': '.($enabled ? 'on' : 'off'))
                            ->implode(', ');
                    })
                    ->wrap(),

                TextColumn::make('consented_at')
                    ->label('Consented At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->options([
                        CookieConsentLog::ACTION_ACCEPT_ALL => 'Accept All',
                        CookieConsentLog::ACTION_REJECT_ALL => 'Reject Non-Essential',
                        CookieConsentLog::ACTION_CUSTOM => 'Custom',
                    ]),
                SelectFilter::make('policy_version')
                    ->label('Policy Version')
                    ->options(fn (): array => CookieConsentLog::query()
                        ->distinct()
                        ->orderByDesc('policy_version')
                        ->pluck('policy_version', 'policy_version')
                        ->all()),
            ])
            ->defaultSort('consented_at', 'desc');
    }
}

