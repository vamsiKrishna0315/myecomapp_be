<?php

declare(strict_types=1);

namespace App\Contracts\Storage;

interface FileStorageServiceInterface
{
    /**
     * Retrieve the file contents.
     * If the file exists locally, reads from local cache.
     * If missing locally, downloads from the Supabase main bucket, saves atomically, and returns contents.
     */
    public function get_file(string $filePath): string;

    /**
     * Camel-case alias for get_file.
     */
    public function getFile(string $filePath): string;

    /**
     * Get the absolute local path to the cached file.
     * If the file is not yet cached locally, it is downloaded and cached first.
     */
    public function getLocalPath(string $filePath): string;

    /**
     * Check if the file exists either locally or in the Supabase main bucket.
     */
    public function has(string $filePath): bool;

    /**
     * Check if the file is currently present in the local cache.
     */
    public function hasLocal(string $filePath): bool;

    /**
     * Synchronize files from the Supabase main bucket to the local cache directory.
     *
     * @return array{discovered: int, downloaded: int, updated: int, skipped: int, failed: int, errors: array<string, string>}
     */
    public function sync(bool $force = false, ?string $prefix = null): array;

    /**
     * Get the configured absolute local cache directory.
     */
    public function getCacheDirectory(): string;
}
