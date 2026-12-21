<?php

declare(strict_types=1);

namespace App\Support\Filament;

use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PanelBranding
{
    public static function store(): ?Store
    {
        try {
            if (! Schema::hasTable('stores')) {
                return null;
            }

            return Store::query()->where('status', 1)->first() ?? Store::query()->first();
        } catch (Throwable) {
            return null;
        }
    }

    public static function name(): string
    {
        $store = self::store();
        $name = trim((string) ($store?->name ?? ''));

        if ($name !== '') {
            return $name;
        }

        return (string) config('app.name', 'Yu Meat Store');
    }

    public static function logoUrl(): ?string
    {
        try {
            $store = self::store();
            $url = $store?->logo_url;

            return filled($url) ? (string) $url : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function faviconUrl(): ?string
    {
        try {
            $store = self::store();
            $url = $store?->favicon_url;

            return filled($url) ? (string) $url : null;
        } catch (Throwable) {
            return null;
        }
    }

    public static function view(): View
    {
        return view('filament.components.brand', [
            'name' => self::name(),
            'logoUrl' => self::logoUrl(),
        ]);
    }
}

