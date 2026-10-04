<?php

use App\Console\Commands\SendDebtReminders;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled work
|--------------------------------------------------------------------------
|
| Runs inside the `scheduler` container (php artisan schedule:work).
|
*/

// Debt reminders — once a day at 07:00 in the app timezone.
Schedule::command(SendDebtReminders::class)
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->onOneServer();
