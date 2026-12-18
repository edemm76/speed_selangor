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

// Daily reminder to officers: 2 working days left before the target (client feedback).
// Run by hand: php artisan speed:deadline-reminders
Schedule::command('speed:deadline-reminders')->dailyAt('08:00');

// SSMS-UC-500: daily alert to officers about applications past the 14-working-day target.
// Run by hand: php artisan speed:notify-overdue
Schedule::command('speed:notify-overdue')->dailyAt('08:00');
