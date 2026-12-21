<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Storage\FileStorageServiceInterface;
use Mockery;
use Tests\TestCase;

final class SyncSupabaseStorageCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_executes_the_sync_command_successfully(): void
    {
        $mockStorage = Mockery::mock(FileStorageServiceInterface::class);
        $mockStorage->shouldReceive('getCacheDirectory')
            ->once()
            ->andReturn('/path/to/cache');

        $mockStorage->shouldReceive('sync')
            ->once()
            ->with(false, null)
            ->andReturn([
                'discovered' => 5,
                'downloaded' => 2,
                'updated' => 1,
                'skipped' => 2,
                'failed' => 0,
                'errors' => [],
            ]);

        $this->app->instance(FileStorageServiceInterface::class, $mockStorage);

        $this->artisan('storage:sync-supabase')
            ->expectsOutputToContain('Starting Supabase Storage bucket synchronization...')
            ->expectsOutputToContain('Discovered in Supabase')
            ->expectsOutputToContain('Supabase Storage bucket synchronization completed successfully.')
            ->assertSuccessful();
    }

    public function test_it_passes_force_and_prefix_options_to_service(): void
    {
        $mockStorage = Mockery::mock(FileStorageServiceInterface::class);
        $mockStorage->shouldReceive('getCacheDirectory')
            ->once()
            ->andReturn('/path/to/cache');

        $mockStorage->shouldReceive('sync')
            ->once()
            ->with(true, 'banners')
            ->andReturn([
                'discovered' => 3,
                'downloaded' => 0,
                'updated' => 3,
                'skipped' => 0,
                'failed' => 0,
                'errors' => [],
            ]);

        $this->app->instance(FileStorageServiceInterface::class, $mockStorage);

        $this->artisan('storage:sync-supabase', ['--force' => true, '--prefix' => 'banners'])
            ->expectsOutputToContain('Force mode enabled')
            ->expectsOutputToContain('Filtering by prefix: banners')
            ->assertSuccessful();
    }

    public function test_it_returns_failure_when_any_file_fails(): void
    {
        $mockStorage = Mockery::mock(FileStorageServiceInterface::class);
        $mockStorage->shouldReceive('getCacheDirectory')
            ->once()
            ->andReturn('/path/to/cache');

        $mockStorage->shouldReceive('sync')
            ->once()
            ->with(false, null)
            ->andReturn([
                'discovered' => 2,
                'downloaded' => 1,
                'updated' => 0,
                'skipped' => 0,
                'failed' => 1,
                'errors' => [
                    'corrupted.jpg' => 'Connection dropped by peer',
                ],
            ]);

        $this->app->instance(FileStorageServiceInterface::class, $mockStorage);

        $this->artisan('storage:sync-supabase')
            ->expectsOutputToContain('Synchronization completed with 1 failure(s).')
            ->expectsOutputToContain('corrupted.jpg')
            ->assertFailed();
    }
}
