<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('pengajuan:tolak-kedaluwarsa')->everyMinute()->withoutOverlapping();
Schedule::command('pengingat:kirim')->hourly()->withoutOverlapping();
Schedule::command('acara:selesai')->daily();