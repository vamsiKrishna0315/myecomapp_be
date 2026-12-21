# Supabase Storage Restoration and Local-First File Caching

## 1. Overview and Architecture

This service implements local-first file caching and synchronization between the existing Supabase Storage **main bucket** (`yumeat-assets`) and a configurable local directory.

- **Primary Source of Truth**: Remote Supabase Storage bucket (`yumeat-assets`).
- **Primary Source for Reads**: Local cache directory (`storage/app/supabase_cache` or custom path).
- **Sync Schedule**: Daily at midnight (every 24 hours), or configured via cron expression.
- **Atomic Operations**: Downloads are written to temporary files and atomically renamed into place. Interrupted downloads never leave partially written or corrupt files in the cache.

---

## 2. Storage Service API

### Interface: `App\Contracts\Storage\FileStorageServiceInterface`
### Implementation: `App\Services\Storage\SupabaseStorageService`

```php
namespace App\Contracts\Storage;

interface FileStorageServiceInterface
{
    /**
     * Case A / Case B file reader.
     * Checks local cache first; if missing, downloads from Supabase, saves atomically, and returns.
     */
    public function get_file(string $filePath): string;

    /**
     * CamelCase alias for get_file.
     */
    public function getFile(string $filePath): string;

    /**
     * Return the absolute local path to the cached file.
     * Automatically downloads to cache if not yet cached.
     */
    public function getLocalPath(string $filePath): string;

    /**
     * Check if the file exists locally or in Supabase.
     */
    public function has(string $filePath): bool;

    /**
     * Check if the file is currently present in the local cache directory.
     */
    public function hasLocal(string $filePath): bool;

    /**
     * Synchronize all or subset of files from Supabase main bucket to local cache.
     *
     * @return array{discovered: int, downloaded: int, updated: int, skipped: int, failed: int, errors: array<string, string>}
     */
    public function sync(bool $force = false, ?string $prefix = null): array;

    /**
     * Return the configured absolute local cache directory.
     */
    public function getCacheDirectory(): string;
}
```

### Dependency Injection & Facade Usage

```php
// Via Container or Service Injection:
use App\Contracts\Storage\FileStorageServiceInterface;
use App\Services\Storage\SupabaseStorageService;

$storage = app(FileStorageServiceInterface::class);
$contents = $storage->get_file('banners/hero.jpg');

// Via MediaService:
use App\Services\Media\MediaService;

$media = app(MediaService::class);
$contents = $media->getFile('categories/chicken.jpg');
```

---

## 3. Read Behavior (Cache Hit vs. Cache Miss)

### Case A: File exists locally (Cache Hit)
1. Checks if normalized path exists in the configured cache directory (`file_exists($localPath)`).
2. Reads the file directly from the local filesystem (`file_get_contents($localPath)`).
3. Returns its content immediately.
4. **No network requests are made to Supabase.**

### Case B: File does not exist locally (Cache Miss)
1. Downloads the requested file from the existing Supabase main bucket using `GET /storage/v1/object/{bucket}/{path}` with bearer authorization.
2. Ensures the local parent directories exist (`mkdir(..., 0755, true)`).
3. Writes the downloaded content atomically via temporary file:
   - File written to `$localPath . '.tmp.' . bin2hex(random_bytes(8))`
   - Once verified, atomically renamed to `$localPath` via `rename(...)`
   - On error or interrupted connection, the temp file is cleaned up (`unlink`) and existing files remain uncorrupted.
4. Records metadata (`etag`, `size`, `remote_updated_at`, `cached_at`, `sha256`) in `.sync_manifest.json`.
5. Reads the newly cached file from local storage and returns its contents to the caller.

---

## 4. Daily Bucket Synchronization Runner

### Entry Point
- Console Command: `php artisan storage:sync-supabase`
- Options:
  - `--force`: Force re-download of all files regardless of cache metadata.
  - `--prefix=`: Limit synchronization to a specific prefix/directory (e.g. `--prefix=banners`).

### Schedule (`routes/console.php`)
```php
// Synchronize Supabase Storage bucket to local cache once every 24 hours
$syncSchedule = (string) config('media.supabase.sync_schedule', 'daily');
$syncTimezone = (string) config('media.supabase.sync_timezone', 'UTC');

$syncEvent = Schedule::command('storage:sync-supabase')->timezone($syncTimezone);

if ($syncSchedule === 'daily' || $syncSchedule === '') {
    $syncEvent->daily();
} else {
    $syncEvent->cron($syncSchedule);
}
```

### Sync Workflow
1. Connects to Supabase Storage via `POST /storage/v1/object/list/{bucket}`.
2. Recursively traverses virtual folder prefixes and handles pagination (100 items per batch).
3. Compares each remote file with the local `.sync_manifest.json` and filesystem:
   - **New file**: Downloaded and saved (`downloaded++`).
   - **Modified file**: ETag, size, or modification timestamp mismatch -> updated atomically (`updated++`).
   - **Unchanged file**: Metadata matches -> skipped without downloading (`skipped++`).
4. Retries failed downloads up to `SUPABASE_SYNC_RETRY_ATTEMPTS` (default: 3) with exponential backoff.
5. Emits summary logs and console output tracking `discovered`, `downloaded`, `updated`, `skipped`, and `failed`.

---

## 5. Storage Layout & Path Traversal Protection

### Layout
```
<SUPABASE_LOCAL_CACHE_DIR>/
├── .sync_manifest.json
├── banners/
│   └── LxIbTC0m3xaaHejUlcwoxYSKGlT0geKCA4uLgvMY.jpg
├── categories/
│   └── 8rHDRS4XIN6wYPXNMtSkPXeFRcdbYPI0ceMmJBqe.png
├── products/
│   └── akS31AP7M3vIeAa6PazdD3PqrTrAVAVo6p1ACmCL.jpg
└── stores/
    └── 2xaoXJKA9CGzhu1ZBAxezJULGMXePfYNouHrOped.webp
```

### Path Traversal Protection
- `MediaPathPolicy` and `SupabaseStorageService::resolveLocalPath` validate every path.
- Traversal segments (`..`, `.`, `./`, `....`, null bytes `\0`, and URI schemes `http://`, `phar://`) are strictly rejected with `InvalidArgumentException`.
- The resolved path is verified to strictly reside inside the configured cache root directory.

### Frontend Integration (`fast-api/myecomapp_fe`)
If the frontend or local bucket path should be shared with `fast-api/myecomapp_fe`, set:
```env
SUPABASE_LOCAL_CACHE_DIR=../myecomapp_fe/public/supabase_cache
```
Relative paths are automatically resolved from the Laravel project root using `base_path()`.

---

## 6. Configuration Reference

| Environment Variable | Config Key | Default | Description |
|----------------------|------------|---------|-------------|
| `MEDIA_PROVIDER` | `media.default` | `supabase` | Active media provider (`supabase` or `local`). |
| `SUPABASE_URL` | `media.supabase.url` | `""` | Supabase project URL (e.g. `https://xyz.supabase.co`). |
| `SUPABASE_SERVICE_ROLE_KEY` | `media.supabase.service_role_key` | `""` | Supabase Service Role Key for backend storage access. |
| `SUPABASE_PUBLIC_BUCKET` / `SUPABASE_BUCKET` | `media.supabase.public_bucket` | `yumeat-assets` | Existing main bucket name in Supabase Storage. |
| `SUPABASE_STORAGE_PATH` | `media.supabase.storage_path` | `storage/v1/object` | Supabase Storage REST endpoint base path. |
| `SUPABASE_LOCAL_CACHE_DIR` | `media.supabase.cache_dir` | `storage/app/supabase_cache` | Local filesystem directory for file caching. |
| `SUPABASE_SYNC_SCHEDULE` | `media.supabase.sync_schedule` | `daily` | Cron or schedule frequency (`daily` or cron `0 2 * * *`). |
| `SUPABASE_SYNC_TIMEZONE` | `media.supabase.sync_timezone` | `UTC` | Timezone for daily scheduled synchronization. |
| `SUPABASE_SYNC_RETRY_ATTEMPTS` | `media.supabase.sync_retry_attempts` | `3` | Max download retry attempts before logging failure. |

---

## 7. Verification and Test Results

The suite includes 15 automated unit and feature tests covering all requirements:

```bash
./vendor/bin/pest tests/Unit/Services/Storage/SupabaseStorageServiceTest.php tests/Feature/SyncSupabaseStorageCommandTest.php tests/Unit/Services/Media/MediaServiceTest.php
```

### Test Coverage Summary
- `✓ a cached file is read locally without a supabase download` (Case A hit, 0 HTTP calls).
- `✓ a missing file is downloaded saved locally and returned` (Case B miss, download + atomic save).
- `✓ a repeated request uses the existing local copy` (Subsequent request is local cache hit).
- `✓ the daily sync downloads new files and refreshes changed files` (New & updated files synced).
- `✓ unchanged files are skipped during sync` (Zero re-downloads for matching metadata).
- `✓ supabase errors and partial downloads are handled safely` (Retries, no file corruption).
- `✓ local directory creation and path traversal protection` (Recursive folders created, `../` blocked).
- `✓ it executes the sync command successfully` (Artisan command formatting and exit codes).
- `✓ it passes force and prefix options to service` (CLI options passed).
- `✓ it returns failure when any file fails` (Failure status reported).
- `✓ media service provider selection, public urls, and private categories`.

### Live Verification of Local Files

Running `php artisan storage:sync-supabase` synchronizes all files into local storage:

```
storage/app/supabase_cache/
├── banners/
│   └── LxIbTC0m3xaaHejUlcwoxYSKGlT0geKCA4uLgvMY.jpg (516 KB)
├── categories/
│   ├── 8rHDRS4XIN6wYPXNMtSkPXeFRcdbYPI0ceMmJBqe.png (872 KB)
│   ├── ApQbvMjrk9PRhp76T2R8LOIBK7ZoDTzXFAZBM85x.png (965 KB)
│   ├── BQutXMD6v3iaBE7Pou88r99OEBhsH45pCgoUZTB5.png (259 KB)
│   ├── KaB6ju4KwqtP7OHfm0vv8soy1w5OaVnPSzF72IYB.png (729 KB)
│   └── v43QZ7pEW8rNHu4uLMd1Vt7hcCJfdAj4MSdTBBNf.png (809 KB)
├── drivers/
│   └── 0H6ZxsRs2iNTzt6Iap7oQXvbK714aoVg4IprdEJh.png (130 KB)
├── products/
│   ├── akS31AP7M3vIeAa6PazdD3PqrTrAVAVo6p1ACmCL.jpg (44 KB)
│   ├── BEilgD34Z1migMArpMQaUnWRrsHGyzTP3zVpxByR.webp (22 KB)
│   └── iWfHtrlzxIgVShppuLCoHNjsX0SdzViVmYkyVWYg.webp (26 KB)
├── stores/
│   └── 2xaoXJKA9CGzhu1ZBAxezJULGMXePfYNouHrOped.webp (9.7 KB)
├── user-documents/
│   └── 6NhfemRXsl8sAVDezVywZoBpN9hs0dz2L79m7cWT.png (134 KB)
├── why-us/
│   └── 2pX65ueB3qZIAxlHBdaAL7Vf3XGvzpkPsCXNb8US.png (328 KB)
└── .sync_manifest.json (4.8 KB)
```

