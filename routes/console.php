<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Update best sellers daily at midnight
Schedule::command('products:update-best-sellers')->daily();

// Synchronize Supabase Storage bucket to local cache once every 24 hours
$syncSchedule = (string) config('media.supabase.sync_schedule', 'daily');
$syncTimezone = (string) config('media.supabase.sync_timezone', 'UTC');

$syncEvent = Schedule::command('storage:sync-supabase')->timezone($syncTimezone);

if ($syncSchedule === 'daily' || $syncSchedule === '') {
    $syncEvent->daily();
} else {
    $syncEvent->cron($syncSchedule);
}
