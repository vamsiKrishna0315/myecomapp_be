<?php

declare(strict_types=1);

namespace App\Filament\Resources\CookieConsentLogs;

use App\Filament\Resources\CookieConsentLogs\Pages\ListCookieConsentLogs;
use App\Filament\Resources\CookieConsentLogs\Tables\CookieConsentLogsTable;
use App\Models\CookieConsentLog;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class CookieConsentLogResource extends Resource
{
    protected static ?string $model = CookieConsentLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Build My Site';

    protected static ?string $navigationLabel = 'Cookie Consent Logs';

    protected static ?string $modelLabel = 'Consent Log';

    protected static ?string $pluralModelLabel = 'Cookie Consent Logs';

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can('ViewAny:CookieConsentLog') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return CookieConsentLogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCookieConsentLogs::route('/'),
        ];
    }
}

