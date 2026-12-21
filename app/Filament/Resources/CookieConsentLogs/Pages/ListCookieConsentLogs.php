<?php

declare(strict_types=1);

namespace App\Filament\Resources\CookieConsentLogs\Pages;

use App\Filament\Resources\CookieConsentLogs\CookieConsentLogResource;
use Filament\Resources\Pages\ListRecords;

final class ListCookieConsentLogs extends ListRecords
{
    protected static string $resource = CookieConsentLogResource::class;
}

