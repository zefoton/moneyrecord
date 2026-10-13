<?php

use App\Console\Commands\BackupRun;
use App\Console\Commands\CampaignsDispatch;
use App\Console\Commands\CleanupLogs;
use App\Console\Commands\SendDebtReminders;
use App\Models\Setting;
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

// Daily log retention sweep (Modul 7.4) — security logs + admin audit trail.
Schedule::command(CleanupLogs::class)
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->onOneServer();

// Email campaign dispatch (Modul 7.3) — every minute; each run pulls only the
// campaigns whose schedule has been reached, so frequency is the queue that
// makes "one minute from now" work without wasting events.
Schedule::command(CampaignsDispatch::class)
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

// Automatic database backup (Modul 6.5). The hour is UI-configurable; rather
// than reading it off the DB at schedule-definition time (which would query
// `settings` during kernel boot — before any migration has run in a test),
// the run itself decides whether its cycle is the configured one.
Schedule::command(BackupRun::class)
    ->hourly()
    ->when(fn () => (int) Setting::get('backup.hour', 3) === (int) now()->format('G'))
    ->withoutOverlapping()
    ->onOneServer();
