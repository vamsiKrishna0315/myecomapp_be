<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Storage;

use App\Services\Media\MediaPathPolicy;
use App\Services\Media\Providers\SupabaseProvider;
use App\Services\Storage\SupabaseStorageService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

final class SupabaseStorageServiceTest extends TestCase
{
    private string $tempCacheDir;

    private MediaPathPolicy $pathPolicy;

    private SupabaseProvider $supabaseProvider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempCacheDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'supabase_test_cache_'.bin2hex(random_bytes(6));
        @mkdir($this->tempCacheDir, 0755, true);

        Config::set('media.supabase.url', 'https://test-project.supabase.co');
        Config::set('media.supabase.service_role_key', 'test-service-key');
        Config::set('media.supabase.public_bucket', 'yumeat-assets');
        Config::set('media.supabase.storage_path', 'storage/v1/object');

        $this->pathPolicy = new MediaPathPolicy();
        $this->supabaseProvider = new SupabaseProvider($this->pathPolicy);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempCacheDir)) {
            File::deleteDirectory($this->tempCacheDir);
        }

        parent::tearDown();
    }

    public function test_a_cached_file_is_read_locally_without_a_supabase_download(): void
    {
        // 1. Prepare an existing file in the local cache
        $filePath = 'banners/hero.jpg';
        $fullPath = $this->tempCacheDir.DIRECTORY_SEPARATOR.'banners'.DIRECTORY_SEPARATOR.'hero.jpg';
        @mkdir(dirname($fullPath), 0755, true);
        file_put_contents($fullPath, 'local-cached-content');

        // Prevent any HTTP calls
        Http::fake();

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        $result = $service->get_file($filePath);

        $this->assertSame('local-cached-content', $result);
        $this->assertTrue($service->hasLocal($filePath));

        // Ensure NO HTTP calls were made to Supabase
        Http::assertNothingSent();
    }

    public function test_a_missing_file_is_downloaded_saved_locally_and_returned(): void
    {
        $filePath = 'categories/meat.png';
        $expectedContent = 'remote-image-content-binary';

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/categories/meat.png' => Http::response(
                $expectedContent,
                200,
                [
                    'ETag' => '"etag-meat-123"',
                    'Content-Type' => 'image/png',
                    'Last-Modified' => 'Mon, 19 Oct 2026 10:00:00 GMT',
                ]
            ),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        $this->assertFalse($service->hasLocal($filePath));

        $result = $service->get_file($filePath);

        // Verify returned content matches
        $this->assertSame($expectedContent, $result);

        // Verify file is saved locally with preserved folder structure
        $localPath = $service->getLocalPath($filePath);
        $this->assertFileExists($localPath);
        $this->assertSame($expectedContent, file_get_contents($localPath));
        $this->assertTrue($service->hasLocal($filePath));

        // Verify exact HTTP request sent to Supabase
        Http::assertSent(function ($request) {
            return $request->url() === 'https://test-project.supabase.co/storage/v1/object/yumeat-assets/categories/meat.png'
                && $request->hasHeader('Authorization', 'Bearer test-service-key')
                && $request->method() === 'GET';
        });
    }

    public function test_a_repeated_request_uses_the_existing_local_copy(): void
    {
        $filePath = 'products/item.jpg';
        $content = 'initial-downloaded-content';

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/products/item.jpg' => Http::response(
                $content,
                200,
                ['ETag' => '"etag-1"']
            ),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        // First request triggers download
        $firstResult = $service->get_file($filePath);
        $this->assertSame($content, $firstResult);
        Http::assertSentCount(1);

        // Second request reads from local copy without calling Supabase again
        $secondResult = $service->get_file($filePath);
        $this->assertSame($content, $secondResult);
        Http::assertSentCount(1);
    }

    public function test_the_daily_sync_downloads_new_files_and_refreshes_changed_files(): void
    {
        // Setup existing local file with old content
        $existingPath = 'old.jpg';
        $fullPath = $this->tempCacheDir.DIRECTORY_SEPARATOR.'old.jpg';
        file_put_contents($fullPath, 'old-banner-content');

        Http::fake([
            // Supabase listing endpoint
            'https://test-project.supabase.co/storage/v1/object/list/yumeat-assets' => Http::response([
                [
                    'name' => 'old.jpg',
                    'id' => 'id-1',
                    'updated_at' => '2026-10-19T12:00:00Z',
                    'created_at' => '2026-10-18T12:00:00Z',
                    'metadata' => [
                        'size' => 18,
                        'eTag' => '"new-etag-old"',
                        'mimetype' => 'image/jpeg',
                    ],
                ],
                [
                    'name' => 'fresh.jpg',
                    'id' => 'id-2',
                    'updated_at' => '2026-10-19T12:00:00Z',
                    'created_at' => '2026-10-19T12:00:00Z',
                    'metadata' => [
                        'size' => 18,
                        'eTag' => '"etag-fresh"',
                        'mimetype' => 'image/jpeg',
                    ],
                ],
            ], 200),

            // Downloads
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/old.jpg' => Http::response(
                'new-banner-content',
                200,
                ['ETag' => '"new-etag-old"']
            ),
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/fresh.jpg' => Http::response(
                'fresh-meat-product',
                200,
                ['ETag' => '"etag-fresh"']
            ),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        $result = $service->sync();

        $this->assertSame(2, $result['discovered']);
        $this->assertSame(1, $result['downloaded']); // fresh.jpg is new
        $this->assertSame(1, $result['updated']);    // old.jpg had changed etag
        $this->assertSame(0, $result['skipped']);
        $this->assertSame(0, $result['failed']);

        $this->assertSame('new-banner-content', file_get_contents($fullPath));
        $this->assertSame('fresh-meat-product', file_get_contents($this->tempCacheDir.'/fresh.jpg'));
    }

    public function test_unchanged_files_are_skipped_during_sync(): void
    {
        $filePath = 'logo.png';
        $content = 'store-logo-content';
        $fullPath = $this->tempCacheDir.DIRECTORY_SEPARATOR.'logo.png';
        file_put_contents($fullPath, $content);

        // Put initial manifest
        $manifest = [
            'last_synced_at' => '2026-10-19T10:00:00Z',
            'files' => [
                'logo.png' => [
                    'etag' => 'logo-etag-123',
                    'size' => mb_strlen($content),
                    'remote_updated_at' => '2026-10-19T10:00:00Z',
                    'cached_at' => '2026-10-19T10:00:00Z',
                    'sha256' => hash('sha256', $content),
                ],
            ],
        ];
        file_put_contents($this->tempCacheDir.'/.sync_manifest.json', json_encode($manifest));

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/list/yumeat-assets' => Http::response([
                [
                    'name' => 'logo.png',
                    'id' => 'id-logo',
                    'updated_at' => '2026-10-19T10:00:00Z',
                    'metadata' => [
                        'size' => mb_strlen($content),
                        'eTag' => '"logo-etag-123"',
                        'mimetype' => 'image/png',
                    ],
                ],
            ], 200),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        $result = $service->sync();

        $this->assertSame(1, $result['discovered']);
        $this->assertSame(0, $result['downloaded']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(1, $result['skipped']);
        $this->assertSame(0, $result['failed']);

        // Only list was called, no file download occurred
        Http::assertSentCount(1);
    }

    public function test_supabase_errors_and_partial_downloads_are_handled_safely(): void
    {
        // 1. Missing file download failure
        $failingMissingPath = 'reports/missing.pdf';

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/reports/missing.pdf' => Http::response('Server Error', 500),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir,
            maxRetryAttempts: 2
        );

        try {
            $service->getFile($failingMissingPath);
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('failed', mb_strtolower($e->getMessage()));
        }

        // 2. Existing local file safe against corrupted sync update
        $existingPath = 'reports/corrupt.pdf';
        $fullPath = $this->tempCacheDir.DIRECTORY_SEPARATOR.'reports'.DIRECTORY_SEPARATOR.'corrupt.pdf';
        @mkdir(dirname($fullPath), 0755, true);
        file_put_contents($fullPath, 'original-valid-content');

        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/list/yumeat-assets' => Http::response([
                [
                    'name' => 'corrupt.pdf',
                    'path' => $existingPath,
                    'id' => 'id-corrupt',
                    'updated_at' => '2026-10-19T14:00:00Z',
                    'metadata' => [
                        'size' => 9999, // changed remotely
                        'eTag' => '"etag-new-fail"',
                    ],
                ],
            ], 200),
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/corrupt.pdf' => Http::response('Gateway Timeout', 504),
        ]);

        $syncResult = $service->sync();

        $this->assertSame(1, $syncResult['discovered']);
        $this->assertSame(1, $syncResult['failed']);
        $this->assertArrayHasKey('corrupt.pdf', $syncResult['errors']);

        // Original file is completely safe and untouched
        $this->assertSame('original-valid-content', file_get_contents($fullPath));

        // No leftover temporary files exist
        $files = scandir($this->tempCacheDir.DIRECTORY_SEPARATOR.'reports');
        $tmpFiles = array_filter($files, fn ($f) => str_contains($f, '.tmp.'));
        $this->assertEmpty($tmpFiles);
    }

    public function test_local_directory_creation_and_path_traversal_protection(): void
    {
        Http::fake([
            'https://test-project.supabase.co/storage/v1/object/yumeat-assets/deep/nested/folder/2026/report.json' => Http::response(
                '{"status":"ok"}',
                200,
                ['ETag' => '"tag1"']
            ),
        ]);

        $service = new SupabaseStorageService(
            supabaseProvider: $this->supabaseProvider,
            pathPolicy: $this->pathPolicy,
            customCacheDir: $this->tempCacheDir
        );

        // Deep nested directory creation
        $content = $service->get_file('deep/nested/folder/2026/report.json');
        $this->assertSame('{"status":"ok"}', $content);
        $this->assertDirectoryExists($this->tempCacheDir.'/deep/nested/folder/2026');
        $this->assertFileExists($this->tempCacheDir.'/deep/nested/folder/2026/report.json');

        // Path traversal attempts must throw InvalidArgumentException
        $traversalAttempts = [
            '../outside.txt',
            '../../etc/passwd',
            'banners/../../secret.json',
            './relative/path.txt',
            'banners/....//file.txt',
        ];

        foreach ($traversalAttempts as $attempt) {
            try {
                $service->get_file($attempt);
                $this->fail("Failed to block path traversal for: {$attempt}");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('traversal', mb_strtolower($e->getMessage()));
            }
        }
    }
}
