<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Activity log retention: removes entries older than `activitylog.clean_after_days` (365 by default).
Schedule::command('activitylog:clean --force')->daily()->withoutOverlapping();
