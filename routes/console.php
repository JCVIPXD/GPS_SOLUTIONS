<?php

use App\Jobs\CleanupOldGpsData;
use App\Jobs\ProcessGpsPoints;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// FASE 2.2: procesamiento asincrónico del módulo GPS (ver
// ARCHITECTURE_GPS_DETAILED.md / IMPLEMENTATION.md).
Schedule::job(new ProcessGpsPoints)->everyFiveMinutes()->withoutOverlapping()->name('gps:process-points');
Schedule::job(new CleanupOldGpsData)->dailyAt('02:00')->name('gps:cleanup-old-data');
