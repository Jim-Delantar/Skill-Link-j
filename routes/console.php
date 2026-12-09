<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every 5 minutes: remind people about group sessions starting within the hour.
// Keep `php artisan schedule:work` running in a second terminal for this to happen automatically.
Schedule::command('skilllink:send-reminders')->everyFiveMinutes();
