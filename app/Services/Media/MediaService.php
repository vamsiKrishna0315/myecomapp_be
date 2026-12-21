<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Enums\MediaCategory;
use App\Services\Storage\SupabaseStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class MediaService
{
    public function __construct(
        private readonly MediaProviderInterface $provider,
        private readonly MediaPathPolicy $pathPolicy,
        private readonly ?SupabaseStorageService $storageService = null
    ) {}

    public function getFile(string $path): string
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($path);

        if ($this->storageService !== null) {
            return $this->storageService->getFile($normalizedPath);
        }

        return Storage::disk((string) config('media.local.disk', 'public'))->get($normalizedPath) ?? '';
    }

    public function get_file(string $path): string
    {
        return $this->getFile($path);
    }

    public function publicUrl(string $path): string
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($path);

        if ($this->shouldServeFromCache($normalizedPath)) {
            return url('/media/'.$normalizedPath);
        }

        return $this->provider->publicUrl($normalizedPath);
    }

    public function upload(UploadedFile $file, MediaCategory $category, ?string $filename = null): string
    {
        $category = $this->pathPolicy->assertUploadCategory($category);

        Log::info('Media service upload requested', [
            'provider' => $this->provider::class,
            'category' => $category->value,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        $contents = @file_get_contents($file->getRealPath());
        $path = $this->provider->upload($file, $category, $filename);

        if ($this->isSupabaseActive() && $this->storageService !== null && $contents !== false) {
            try {
                $this->storageService->putLocal($path, $contents);
            } catch (Throwable $e) {
                Log::warning('Media service write-through cache save failed', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Media service upload completed', [
            'provider' => $this->provider::class,
            'category' => $category->value,
            'path' => $path,
        ]);

        return $path;
    }

    public function delete(string $path): bool
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($path);

        Log::debug('Media service delete requested', [
            'provider' => $this->provider::class,
            'path' => $normalizedPath,
        ]);

        $deleted = $this->provider->delete($normalizedPath);

        if ($deleted && $this->isSupabaseActive() && $this->storageService !== null) {
            try {
                $this->storageService->deleteLocal($normalizedPath);
            } catch (Throwable $e) {
                Log::warning('Media service cache delete failed', [
                    'path' => $normalizedPath,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::debug('Media service delete completed', [
            'provider' => $this->provider::class,
            'path' => $normalizedPath,
            'deleted' => $deleted,
        ]);

        return $deleted;
    }

    public function exists(string $path): bool
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($path);

        Log::debug('Media service existence check requested', [
            'provider' => $this->provider::class,
            'path' => $normalizedPath,
        ]);

        $exists = $this->provider->exists($normalizedPath);

        Log::debug('Media service existence check completed', [
            'provider' => $this->provider::class,
            'path' => $normalizedPath,
            'exists' => $exists,
        ]);

        return $exists;
    }

    /**
     * @return array<int, string>
     */
    public function publicCategories(): array
    {
        return $this->pathPolicy->publicCategories();
    }

    /**
     * @return array<int, string>
     */
    public function privateCategories(): array
    {
        return $this->pathPolicy->privateCategories();
    }

    private function isSupabaseActive(): bool
    {
        return mb_strtolower((string) config('media.default', 'local')) === 'supabase';
    }

    private function shouldServeFromCache(string $normalizedPath): bool
    {
        if (! $this->isSupabaseActive() || ! (bool) config('media.supabase.serve_from_cache', false)) {
            return false;
        }

        $firstSegment = explode('/', $normalizedPath)[0] ?? '';

        return in_array($firstSegment, $this->pathPolicy->publicCategories(), true);
    }
}
