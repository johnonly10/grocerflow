<?php

use App\Services\IT\BackupService;
use App\Services\IT\SystemHealthService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('grocerflow:backup', function (BackupService $backups) {
    $record = $backups->run();
    $this->line("{$record->file_name}: {$record->status}");

    return $record->status === 'completed' ? 0 : 1;
})->purpose('Back up the database');

Artisan::command('grocerflow:health', fn (SystemHealthService $health) => $health->record())->purpose('Save the results of the health checks');

Schedule::command('grocerflow:backup')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('grocerflow:health')->everyFiveMinutes()->withoutOverlapping();
