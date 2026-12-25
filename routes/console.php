<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// FR-11: periksa tiket Resolved setiap 1 jam; tutup yang melewati 48 jam.
Schedule::command('tickets:auto-close')->hourly()->withoutOverlapping();
