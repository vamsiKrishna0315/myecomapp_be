<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /** @var array<string, mixed> */
    private array $metaData = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (Page $record): bool => $record->is_system),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $meta = $this->record->meta;

        if ($meta) {
            $data['meta_title'] = $meta->meta_title;
            $data['meta_description'] = $meta->meta_description;
            $data['meta_keywords'] = $meta->meta_keywords;
            $data['canonical_url'] = $meta->canonical_url;
            $data['noindex'] = (bool) $meta->noindex;
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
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

        $data['slug'] = $this->record->is_system
            ? ltrim((string) $this->record->slug, '/')
            : ltrim((string) ($data['slug'] ?? ''), '/');

        if (! ($data['show_in_footer'] ?? false)) {
            $data['footer_group'] = null;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $hasMeta = collect($this->metaData)
            ->except('status')
            ->contains(fn ($value): bool => filled($value) || $value === true);

        if ($hasMeta || $this->record->meta()->exists()) {
            $this->record->updateMeta($this->metaData);
        }
    }
}

