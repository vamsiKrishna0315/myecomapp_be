<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

final class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    private array $metaData = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->metaData = [
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'meta_keywords' => $data['meta_keywords'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'noindex' => (bool) ($data['noindex'] ?? false),
            'status' => true,
        ];

        unset(
            $data['meta_title'],
            $data['meta_description'],
            $data['meta_keywords'],
            $data['canonical_url'],
            $data['noindex'],
        );

        $data['slug'] = ltrim((string) ($data['slug'] ?? ''), '/');

        if (! ($data['show_in_footer'] ?? false)) {
            $data['footer_group'] = null;
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $hasMeta = collect($this->metaData)
            ->except('status')
            ->contains(fn ($value): bool => filled($value) || $value === true);

        if ($hasMeta) {
            $this->record->updateMeta($this->metaData);
        }
    }
}

