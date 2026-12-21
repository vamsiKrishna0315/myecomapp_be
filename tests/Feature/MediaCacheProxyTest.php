<?php

declare(strict_types=1);

use App\Enums\MediaCategory;
use App\Services\Media\MediaPathPolicy;
use App\Services\Media\MediaService;
use App\Services\Media\Providers\SupabaseProvider;
use App\Services\Storage\SupabaseStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->tempCacheDir = sys_get_temp_dir().'/yumeat_media_cache_test_'.uniqid();
    mkdir($this->tempCacheDir, 0755, true);

    Config::set('media.default', 'supabase');
    Config::set('media.supabase.url', 'https://project.supabase.co');
    Config::set('media.supabase.service_role_key', 'test-key');
    Config::set('media.supabase.public_bucket', 'yumeat-assets');
    Config::set('media.supabase.cache_dir', $this->tempCacheDir);
    Config::set('media.supabase.serve_from_cache', true);

    // Re-bind singletons so tempCacheDir is picked up cleanly
    $this->app->singleton(SupabaseStorageService::class, function ($app): SupabaseStorageService {
        return new SupabaseStorageService(
            $app->make(SupabaseProvider::class),
            $app->make(MediaPathPolicy::class),
            $this->tempCacheDir,
            1
        );
    });
    $this->app->forgetInstance(MediaService::class);
    $this->app->singleton(MediaService::class, function ($app): MediaService {
        return new MediaService(
            $app->make(SupabaseProvider::class),
            $app->make(MediaPathPolicy::class),
            $app->make(SupabaseStorageService::class)
        );
    });
});

afterEach(function (): void {
    if (is_dir($this->tempCacheDir)) {
        File::deleteDirectory($this->tempCacheDir);
    }
});

it('serves cached public images with ETag and immutable cache headers', function (): void {
    $storage = app(SupabaseStorageService::class);
    $storage->putLocal('banners/hero.jpg', 'fake-jpeg-bytes');

    $response = $this->get('/media/banners/hero.jpg');

    $response->assertOk();
    $response->assertHeader('Cache-Control');
    expect($response->headers->get('Cache-Control'))->toContain('immutable');
    $etag = $response->headers->get('ETag');
    expect($etag)->not->toBeNull();

    // Conditional request returns 304
    $this->withHeaders(['If-None-Match' => $etag])
        ->get('/media/banners/hero.jpg')
        ->assertStatus(304);
});

it('downloads from supabase on cache miss and persists locally', function (): void {
    Http::fake([
        'https://project.supabase.co/storage/v1/object/yumeat-assets/products/chicken.jpg' => Http::response(
            'remote-image-bytes',
            200,
            ['Content-Type' => 'image/jpeg', 'ETag' => '"abc123"']
        ),
    ]);

    $response = $this->get('/media/products/chicken.jpg');

    $response->assertOk();
    expect(file_exists($this->tempCacheDir.'/products/chicken.jpg'))->toBeTrue();
    expect(file_get_contents($this->tempCacheDir.'/products/chicken.jpg'))->toBe('remote-image-bytes');

    Http::assertSentCount(1);

    // Second request hits local cache with zero remote calls
    $this->get('/media/products/chicken.jpg')->assertOk();
    Http::assertSentCount(1);
});

it('blocks private categories, dotfiles, and traversal paths', function (): void {
    $storage = app(SupabaseStorageService::class);
    $storage->putLocal('drivers/id.jpg', 'private-bytes');
    $storage->putLocal('user-documents/doc.pdf', 'private-doc');

    $this->get('/media/drivers/id.jpg')->assertNotFound();
    $this->get('/media/user-documents/doc.pdf')->assertNotFound();
    $this->get('/media/.sync_manifest.json')->assertNotFound();
    $this->get('/media/banners/../drivers/id.jpg')->assertNotFound();
});

it('switches publicUrl based on serve_from_cache flag and keeps private urls off /media', function (): void {
    $media = app(MediaService::class);

    expect($media->publicUrl('banners/hero.jpg'))->toEndWith('/media/banners/hero.jpg');
    expect($media->publicUrl('user-documents/doc.pdf'))->toBe('https://project.supabase.co/storage/v1/object/public/yumeat-assets/user-documents/doc.pdf');

    Config::set('media.supabase.serve_from_cache', false);
    expect($media->publicUrl('banners/hero.jpg'))->toBe('https://project.supabase.co/storage/v1/object/public/yumeat-assets/banners/hero.jpg');
});

it('writes through to local cache on upload and removes on delete', function (): void {
    Http::fake([
        'https://project.supabase.co/storage/v1/object/yumeat-assets/banners/*' => Http::response(['Key' => 'ok'], 200),
    ]);

    $media = app(MediaService::class);
    $file = UploadedFile::fake()->image('new-banner.jpg', 100, 100);

    $path = $media->upload($file, MediaCategory::Banners, 'new-banner.jpg');

    expect($path)->toBe('banners/new-banner.jpg');
    expect(file_exists($this->tempCacheDir.'/banners/new-banner.jpg'))->toBeTrue();

    $deleted = $media->delete($path);
    expect($deleted)->toBeTrue();
    expect(file_exists($this->tempCacheDir.'/banners/new-banner.jpg'))->toBeFalse();
});

