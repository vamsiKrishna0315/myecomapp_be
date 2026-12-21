<?php

declare(strict_types=1);

namespace App\Services\Media\Providers;

use App\Enums\MediaCategory;
use App\Services\Media\MediaPathPolicy;
use App\Services\Media\MediaProviderInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class SupabaseProvider implements MediaProviderInterface
{
    public function __construct(
        private readonly MediaPathPolicy $pathPolicy
    ) {}

    public function publicUrl(string $path): string
    {
        return mb_rtrim($this->projectUrl(), '/').'/storage/v1/object/public/'.$this->bucket().'/'.$this->pathPolicy->normalizeObjectKey($path);
    }

    public function upload(UploadedFile $file, MediaCategory $category, ?string $filename = null): string
    {
        $filename = $this->pathPolicy->normalizeFilename($filename ?: $file->hashName());
        $path = $this->pathPolicy->objectKey($category, $filename);
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RuntimeException('Unable to read uploaded file contents for Supabase upload.');
        }

        Log::info('Supabase media upload started', [
            'category' => $category->value,
            'bucket' => $this->bucket(),
            'object_key' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        $response = Http::baseUrl($this->projectUrl())
            ->withToken($this->serviceRoleKey())
            ->withHeaders([
                'x-upsert' => 'true',
            ])
            ->withBody($contents, $file->getMimeType() ?: 'application/octet-stream')
            ->post($this->storagePathFor($path));

        if (! $response->successful()) {
            Log::warning('Supabase media upload failed', [
                'category' => $category->value,
                'bucket' => $this->bucket(),
                'object_key' => $path,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new RuntimeException('Supabase media upload failed: '.$response->body());
        }

        Log::info('Supabase media upload finished', [
            'category' => $category->value,
            'bucket' => $this->bucket(),
            'object_key' => $path,
            'status' => $response->status(),
        ]);

        return $path;
    }

    public function delete(string $path): bool
    {
        $objectKey = $this->pathPolicy->normalizeObjectKey($path);

        Log::debug('Supabase media delete requested', [
            'bucket' => $this->bucket(),
            'object_key' => $objectKey,
        ]);

        $response = Http::baseUrl($this->projectUrl())
            ->withToken($this->serviceRoleKey())
            ->delete($this->storagePathFor($objectKey));

        return $response->successful() || $response->status() === 404;
    }

    public function exists(string $path): bool
    {
        $objectKey = $this->pathPolicy->normalizeObjectKey($path);

        Log::debug('Supabase media existence check requested', [
            'bucket' => $this->bucket(),
            'object_key' => $objectKey,
        ]);

        $response = Http::baseUrl($this->projectUrl())
            ->withToken($this->serviceRoleKey())
            ->head($this->storagePathFor($objectKey));

        return $response->successful();
    }

    public function download(string $path): string
    {
        $meta = $this->downloadWithMetadata($path);

        return $meta['content'];
    }

    /**
     * @return array{content: string, etag: ?string, size: int, content_type: ?string, updated_at: ?string}
     */
    public function downloadWithMetadata(string $path): array
    {
        $objectKey = $this->pathPolicy->normalizeObjectKey($path);

        Log::debug('Supabase media download requested', [
            'bucket' => $this->bucket(),
            'object_key' => $objectKey,
        ]);

        $response = Http::baseUrl($this->projectUrl())
            ->withToken($this->serviceRoleKey())
            ->get($this->storagePathFor($objectKey));

        if (! $response->successful()) {
            Log::warning('Supabase media download failed', [
                'bucket' => $this->bucket(),
                'object_key' => $objectKey,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            throw new RuntimeException("Supabase media download failed for [{$objectKey}] with status {$response->status()}: {$response->body()}");
        }

        $etag = $response->header('ETag');
        if ($etag !== null) {
            $etag = mb_trim($etag, '"');
        }

        return [
            'content' => $response->body(),
            'etag' => $etag,
            'size' => mb_strlen($response->body()),
            'content_type' => $response->header('Content-Type'),
            'updated_at' => $response->header('Last-Modified'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listObjects(string $prefix = '', int $limit = 100, int $offset = 0): array
    {
        $normalizedPrefix = $prefix !== '' ? $this->pathPolicy->normalizeObjectKey($prefix) : '';

        $storageBasePath = '/'.mb_trim((string) config('media.supabase.storage_path', 'storage/v1/object'), '/');

        $response = Http::baseUrl($this->projectUrl())
            ->withToken($this->serviceRoleKey())
            ->post($storageBasePath.'/list/'.$this->bucket(), [
                'prefix' => $normalizedPrefix,
                'limit' => $limit,
                'offset' => $offset,
                'sortBy' => [
                    'column' => 'name',
                    'order' => 'asc',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("Supabase list objects failed for prefix [{$normalizedPrefix}] with status {$response->status()}: {$response->body()}");
        }

        return $response->json() ?? [];
    }

    /**
     * Recursively list all files in the bucket.
     *
     * @return array<int, array{name: string, path: string, id: ?string, updated_at: ?string, created_at: ?string, size: int, etag: ?string, mimetype: ?string}>
     */
    public function listAllObjects(string $prefix = ''): array
    {
        $results = [];
        $queue = [$prefix];

        while (! empty($queue)) {
            $currentPrefix = array_shift($queue);
            $offset = 0;
            $limit = 100;

            while (true) {
                $items = $this->listObjects($currentPrefix, $limit, $offset);

                if (empty($items)) {
                    break;
                }

                foreach ($items as $item) {
                    $name = (string) ($item['name'] ?? '');
                    if ($name === '') {
                        continue;
                    }

                    $itemPath = $currentPrefix !== '' ? mb_trim($currentPrefix, '/').'/'.$name : $name;

                    if (($item['id'] ?? null) === null) {
                        $queue[] = $itemPath;
                    } else {
                        $rawEtag = $item['metadata']['eTag'] ?? null;
                        $etag = $rawEtag !== null ? mb_trim((string) $rawEtag, '"') : null;

                        $results[] = [
                            'name' => $name,
                            'path' => $itemPath,
                            'id' => $item['id'] ?? null,
                            'updated_at' => $item['updated_at'] ?? ($item['metadata']['lastModified'] ?? null),
                            'created_at' => $item['created_at'] ?? null,
                            'size' => (int) ($item['metadata']['size'] ?? 0),
                            'etag' => $etag,
                            'mimetype' => $item['metadata']['mimetype'] ?? null,
                        ];
                    }
                }

                if (count($items) < $limit) {
                    break;
                }

                $offset += $limit;
            }
        }

        return $results;
    }

    public function getBucket(): string
    {
        return $this->bucket();
    }

    public function getProjectUrl(): string
    {
        return $this->projectUrl();
    }

    private function projectUrl(): string
    {
        $url = (string) config('media.supabase.url', '');

        if ($url === '') {
            throw new RuntimeException('SUPABASE_URL is required when MEDIA_PROVIDER=supabase.');
        }

        return $url;
    }

    private function serviceRoleKey(): string
    {
        $key = (string) config('media.supabase.service_role_key', '');

        if ($key === '') {
            throw new RuntimeException('SUPABASE_SERVICE_ROLE_KEY is required when MEDIA_PROVIDER=supabase.');
        }

        return $key;
    }

    private function bucket(): string
    {
        $bucket = (string) config('media.supabase.public_bucket', 'yumeat-assets');

        if ($bucket === '') {
            throw new RuntimeException('SUPABASE_PUBLIC_BUCKET is required when MEDIA_PROVIDER=supabase.');
        }

        return $bucket;
    }

    private function storagePathFor(string $path): string
    {
        return '/'.mb_trim((string) config('media.supabase.storage_path', 'storage/v1/object'), '/')
            .'/'.$this->bucket().'/'.$this->normalizePath($path);
    }

    private function normalizePath(string $path): string
    {
        $path = $this->pathPolicy->normalizeObjectKey($path);

        return $path;
    }
}
