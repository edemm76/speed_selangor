<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// SSMS-UC-500: meeting reminders to officers (the day before, and when no decision is recorded).
// Needs the scheduler (php artisan schedule:work) or run it by hand: php artisan speed:meeting-reminders
Schedule::command('speed:meeting-reminders')->hourly();
