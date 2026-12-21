<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Storage\FileStorageServiceInterface;
use Illuminate\Console\Command;

final class SyncSupabaseStorageCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:sync-supabase
                            {--force : Force download all files even if metadata indicates they are unchanged}
                            {--prefix= : Only sync files under a specific folder/prefix}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize files from Supabase Storage main bucket to the local cache directory';

    public function handle(FileStorageServiceInterface $storageService): int
    {
        $force = (bool) $this->option('force');
        $prefix = $this->option('prefix');
        $prefix = is_string($prefix) && $prefix !== '' ? $prefix : null;

        $this->info('Starting Supabase Storage bucket synchronization...');
        $this->line("Local cache directory: <comment>{$storageService->getCacheDirectory()}</comment>");

        if ($prefix) {
            $this->line("Filtering by prefix: <comment>{$prefix}</comment>");
        }
        if ($force) {
            $this->warn('Force mode enabled: All files will be downloaded regardless of cache status.');
        }

        $result = $storageService->sync($force, $prefix);

        $this->newLine();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Discovered in Supabase', $result['discovered']],
                ['Downloaded (New)', $result['downloaded']],
                ['Updated (Changed)', $result['updated']],
                ['Skipped (Unchanged)', $result['skipped']],
                ['Failed', $result['failed']],
            ]
        );

        if (! empty($result['errors'])) {
            $this->newLine();
            $this->error('Errors encountered during synchronization:');
            foreach ($result['errors'] as $path => $errorMessage) {
                $this->line(" - <error>{$path}</error>: {$errorMessage}");
            }
        }

        if ($result['failed'] > 0) {
            $this->error("Synchronization completed with {$result['failed']} failure(s).");

            return self::FAILURE;
        }

        $this->info('Supabase Storage bucket synchronization completed successfully.');

        return self::SUCCESS;
    }
}
