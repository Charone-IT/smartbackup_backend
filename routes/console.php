<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Maintenance schedule (requires `php artisan schedule:work` or a cron entry).
Schedule::command('smartbackup:prune-idempotency-keys')->hourly();
Schedule::command('smartbackup:clean-orphaned-storage')->daily();
