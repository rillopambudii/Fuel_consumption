<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PRD §8.3 / NFR-ENV-2 — refit baseline BBM terjadwal (tanpa daemon).
// Aktif bila host menjalankan `php artisan schedule:run` (mis. cron menit-an).
Schedule::command('fuel:fit-baselines')
    ->dailyAt('02:00')
    ->withoutOverlapping();
