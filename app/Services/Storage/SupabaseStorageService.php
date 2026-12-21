<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Contracts\Storage\FileStorageServiceInterface;
use App\Services\Media\MediaPathPolicy;
use App\Services\Media\Providers\SupabaseProvider;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class SupabaseStorageService implements FileStorageServiceInterface
{
    private const MANIFEST_FILENAME = '.sync_manifest.json';

    private ?string $resolvedCacheDir = null;

    public function __construct(
        private readonly SupabaseProvider $supabaseProvider,
        private readonly MediaPathPolicy $pathPolicy,
        private readonly ?string $customCacheDir = null,
        private readonly int $maxRetryAttempts = 3
    ) {}

    /**
     * Retrieve the file contents.
     *
     * Case A: If the file already exists locally in the cache directory, read and return it.
     * Case B: If missing locally, download from Supabase, save atomically to local cache,
     *         and read/return the saved local file.
     */
    public function get_file(string $filePath): string
    {
        return $this->getFile($filePath);
    }

    /**
     * Camel-case alias for get_file.
     */
    public function getFile(string $filePath): string
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($filePath);
        $localPath = $this->resolveLocalPath($normalizedPath);

        // Case A: File exists in local cache
        if (file_exists($localPath)) {
            Log::debug('SupabaseStorageService cache HIT', [
                'path' => $normalizedPath,
                'local_path' => $localPath,
            ]);

            $contents = file_get_contents($localPath);
            if ($contents === false) {
                throw new RuntimeException("Unable to read local cached file: {$localPath}");
            }

            return $contents;
        }

        // Case B: File missing locally -> download from Supabase
        Log::info('SupabaseStorageService cache MISS, downloading from Supabase', [
            'path' => $normalizedPath,
            'local_path' => $localPath,
        ]);

        $meta = $this->downloadWithRetry($normalizedPath);
        $this->atomicWrite($localPath, $meta['content']);

        $this->recordManifestEntry($normalizedPath, [
            'etag' => $meta['etag'],
            'size' => $meta['size'],
            'remote_updated_at' => $meta['updated_at'],
            'cached_at' => date('c'),
            'sha256' => hash('sha256', $meta['content']),
        ]);

        // Read saved file from local storage
        $contents = file_get_contents($localPath);
        if ($contents === false) {
            throw new RuntimeException("Unable to read freshly cached file from local storage: {$localPath}");
        }

        return $contents;
    }

    /**
     * Get the absolute local path to the cached file.
     * Ensures the file is downloaded to local cache first if missing.
     */
    public function getLocalPath(string $filePath): string
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($filePath);
        $localPath = $this->resolveLocalPath($normalizedPath);

        if (! file_exists($localPath)) {
            $this->getFile($normalizedPath);
        }

        return $localPath;
    }

    /**
     * Write-through save of uploaded bytes into local cache and manifest.
     */
    public function putLocal(string $filePath, string $contents): string
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($filePath);
        $localPath = $this->resolveLocalPath($normalizedPath);

        $this->atomicWrite($localPath, $contents);

        $this->recordManifestEntry($normalizedPath, [
            'etag' => md5($contents),
            'size' => mb_strlen($contents, '8bit'),
            'remote_updated_at' => date('c'),
            'cached_at' => date('c'),
            'sha256' => hash('sha256', $contents),
        ]);

        Log::debug('SupabaseStorageService write-through cache PUT', [
            'path' => $normalizedPath,
            'local_path' => $localPath,
        ]);

        return $localPath;
    }

    /**
     * Remove a file from local cache and its manifest entry.
     */
    public function deleteLocal(string $filePath): bool
    {
        $normalizedPath = $this->pathPolicy->normalizeObjectKey($filePath);
        $localPath = $this->resolveLocalPath($normalizedPath);

        $deleted = true;
        if (file_exists($localPath)) {
            $deleted = @unlink($localPath);
        }

        $manifest = $this->loadManifest();
        if (isset($manifest['files'][$normalizedPath])) {
            unset($manifest['files'][$normalizedPath]);
            $this->saveManifest($manifest);
        }

        Log::debug('SupabaseStorageService cache DELETE', [
            'path' => $normalizedPath,
            'deleted' => $deleted,
        ]);

        return $deleted;
    }

    /**
     * Check if the file is present in the local cache directory.
     */
    public function hasLocal(string $filePath): bool
    {
        try {
            $normalizedPath = $this->pathPolicy->normalizeObjectKey($filePath);
            $localPath = $this->resolveLocalPath($normalizedPath);

            return file_exists($localPath);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Check if the file exists either locally or remotely in Supabase.
     */
    public function has(string $filePath): bool
    {
        if ($this->hasLocal($filePath)) {
            return true;
        }

        try {
            return $this->supabaseProvider->exists($filePath);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Synchronize files from the Supabase main bucket to local cache.
     *
     * @return array{discovered: int, downloaded: int, updated: int, skipped: int, failed: int, errors: array<string, string>}
     */
    public function sync(bool $force = false, ?string $prefix = null): array
    {
        $manifest = $this->loadManifest();
        $remoteFiles = $this->supabaseProvider->listAllObjects($prefix ?? '');
        $discovered = count($remoteFiles);

        Log::info('Supabase bucket synchronization started', [
            'bucket' => $this->supabaseProvider->getBucket(),
            'prefix' => $prefix ?? '',
            'discovered' => $discovered,
            'force' => $force,
        ]);

        $downloaded = 0;
        $updated = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        foreach ($remoteFiles as $file) {
            $remotePath = $file['path'];

            try {
                $normalizedPath = $this->pathPolicy->normalizeObjectKey($remotePath);
                $localPath = $this->resolveLocalPath($normalizedPath);

                $remoteEtag = $file['etag'];
                $remoteSize = $file['size'];
                $remoteUpdatedAt = $file['updated_at'];

                $isNew = ! file_exists($localPath);

                // Check if file is already up to date locally
                if (! $force && ! $isNew) {
                    if ($this->isLocalFileUpToDate($normalizedPath, $localPath, $remoteEtag, $remoteSize, $remoteUpdatedAt, $manifest)) {
                        $skipped++;

                        continue;
                    }
                }

                // Download with retries and atomic write
                $meta = $this->downloadWithRetry($normalizedPath);
                $this->atomicWrite($localPath, $meta['content']);

                $manifest['files'][$normalizedPath] = [
                    'etag' => $meta['etag'] ?? $remoteEtag,
                    'size' => mb_strlen($meta['content'], '8bit'),
                    'remote_updated_at' => $remoteUpdatedAt,
                    'cached_at' => date('c'),
                    'sha256' => hash('sha256', $meta['content']),
                ];

                if ($isNew) {
                    $downloaded++;
                } else {
                    $updated++;
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[$remotePath] = $e->getMessage();

                Log::error("Supabase sync failed for file: {$remotePath}", [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $manifest['last_synced_at'] = date('c');
        $this->saveManifest($manifest);

        Log::info('Supabase bucket synchronization finished', [
            'discovered' => $discovered,
            'downloaded' => $downloaded,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
        ]);

        return [
            'discovered' => $discovered,
            'downloaded' => $downloaded,
            'updated' => $updated,
            'skipped' => $skipped,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    /**
     * Get the configured absolute local cache directory.
     */
    public function getCacheDirectory(): string
    {
        if ($this->resolvedCacheDir !== null) {
            return $this->resolvedCacheDir;
        }

        $rawDir = $this->customCacheDir
            ?: (string) config('media.supabase.cache_dir', 'storage/app/supabase_cache');

        // Resolve relative paths from Laravel base_path
        if (! Str::startsWith($rawDir, ['/', '\\']) && ! preg_match('/^[a-zA-Z]:[\\\\\/]/', $rawDir)) {
            $rawDir = base_path($rawDir);
        }

        if (! is_dir($rawDir)) {
            if (! @mkdir($rawDir, 0755, true) && ! is_dir($rawDir)) {
                throw new RuntimeException("Unable to create local cache directory: {$rawDir}");
            }
        }

        $real = realpath($rawDir);
        if ($real === false) {
            throw new RuntimeException("Unable to resolve canonical path for cache directory: {$rawDir}");
        }

        $this->resolvedCacheDir = mb_rtrim($real, DIRECTORY_SEPARATOR);

        return $this->resolvedCacheDir;
    }

    /**
     * Resolve and validate a local file path within the cache directory.
     * Strictly prevents directory traversal outside the cache directory.
     */
    public function resolveLocalPath(string $filePath): string
    {
        $normalized = $this->pathPolicy->normalizeObjectKey($filePath);
        $cacheDir = $this->getCacheDirectory();

        $segments = explode('/', $normalized);
        foreach ($segments as $segment) {
            if ($segment === '.' || $segment === '..' || str_contains($segment, '..') || str_starts_with($segment, '.') || str_contains($segment, "\0")) {
                throw new InvalidArgumentException("Path traversal or invalid characters detected in: {$filePath}");
            }
        }

        $relative = implode(DIRECTORY_SEPARATOR, $segments);
        $fullPath = $cacheDir.DIRECTORY_SEPARATOR.$relative;

        // Security check: ensure path starts with cache directory prefix
        if (! str_starts_with($fullPath, $cacheDir.DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException("Resolved path is outside the cache directory: {$filePath}");
        }

        return $fullPath;
    }

    /**
     * Write contents to a file atomically via a temporary file in the same directory.
     */
    public function atomicWrite(string $destinationPath, string $contents): void
    {
        $dir = dirname($destinationPath);
        if (! is_dir($dir)) {
            if (! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
                throw new RuntimeException("Unable to create directory: {$dir}");
            }
        }

        $tempPath = $destinationPath.'.tmp.'.bin2hex(random_bytes(8));

        try {
            $written = file_put_contents($tempPath, $contents);
            if ($written === false || $written !== mb_strlen($contents, '8bit')) {
                throw new RuntimeException("Failed to completely write contents to temporary file: {$tempPath}");
            }

            if (! rename($tempPath, $destinationPath)) {
                throw new RuntimeException("Failed to atomically rename temporary file to destination: {$destinationPath}");
            }
        } catch (Throwable $e) {
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
            throw $e;
        }
    }

    /**
     * Determine if a local file matches the remote metadata.
     *
     * @param  array<string, mixed>  $manifest
     */
    private function isLocalFileUpToDate(
        string $normalizedPath,
        string $localPath,
        ?string $remoteEtag,
        int $remoteSize,
        ?string $remoteUpdatedAt,
        array &$manifest
    ): bool {
        $localSize = filesize($localPath);
        if ($localSize !== $remoteSize) {
            return false;
        }

        $entry = $manifest['files'][$normalizedPath] ?? null;

        // If remote ETag is available, it is the most reliable metadata
        if ($remoteEtag !== null) {
            if (isset($entry['etag'])) {
                return $entry['etag'] === $remoteEtag;
            }

            // If not in manifest yet, verify file content MD5 against remote ETag
            $localMd5 = md5_file($localPath);
            if ($localMd5 === $remoteEtag) {
                $manifest['files'][$normalizedPath] = [
                    'etag' => $remoteEtag,
                    'size' => $remoteSize,
                    'remote_updated_at' => $remoteUpdatedAt,
                    'cached_at' => date('c'),
                    'sha256' => hash_file('sha256', $localPath),
                ];

                return true;
            }

            return false;
        }

        // If no ETag is available, compare remote updated_at with manifest
        if ($remoteUpdatedAt !== null && isset($entry['remote_updated_at'])) {
            return $entry['remote_updated_at'] === $remoteUpdatedAt;
        }

        return false;
    }

    /**
     * Download with automatic retries and exponential backoff.
     *
     * @return array{content: string, etag: ?string, size: int, content_type: ?string, updated_at: ?string}
     */
    private function downloadWithRetry(string $normalizedPath): array
    {
        $attempts = 0;
        $maxAttempts = max(1, $this->maxRetryAttempts);
        $lastException = null;

        while ($attempts < $maxAttempts) {
            $attempts++;
            try {
                return $this->supabaseProvider->downloadWithMetadata($normalizedPath);
            } catch (Throwable $e) {
                $lastException = $e;
                if ($attempts < $maxAttempts) {
                    usleep(100000 * $attempts); // 100ms, 200ms...
                }
            }
        }

        throw new RuntimeException("Failed to download [{$normalizedPath}] after {$maxAttempts} attempts: ".($lastException?->getMessage() ?? 'Unknown error'), 0, $lastException);
    }

    /**
     * Load the sync manifest.
     *
     * @return array{last_synced_at: ?string, files: array<string, array{etag: ?string, size: int, remote_updated_at: ?string, cached_at: string, sha256: string}>}
     */
    private function loadManifest(): array
    {
        $manifestPath = $this->getCacheDirectory().DIRECTORY_SEPARATOR.self::MANIFEST_FILENAME;

        if (file_exists($manifestPath)) {
            $content = file_get_contents($manifestPath);
            if ($content !== false) {
                $decoded = json_decode($content, true);
                if (is_array($decoded)) {
                    return [
                        'last_synced_at' => $decoded['last_synced_at'] ?? null,
                        'files' => $decoded['files'] ?? [],
                    ];
                }
            }
        }

        return [
            'last_synced_at' => null,
            'files' => [],
        ];
    }

    /**
     * Save the sync manifest atomically.
     *
     * @param  array<string, mixed>  $manifest
     */
    private function saveManifest(array $manifest): void
    {
        $manifestPath = $this->getCacheDirectory().DIRECTORY_SEPARATOR.self::MANIFEST_FILENAME;
        $json = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json !== false) {
            $this->atomicWrite($manifestPath, $json);
        }
    }

    /**
     * Record a single file's metadata into the manifest.
     *
     * @param  array<string, mixed>  $entry
     */
    private function recordManifestEntry(string $normalizedPath, array $entry): void
    {
        $manifest = $this->loadManifest();
        $manifest['files'][$normalizedPath] = $entry;
        $this->saveManifest($manifest);
    }
}
