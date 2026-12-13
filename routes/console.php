<?php

use App\Support\Settings;
use Illuminate\Support\Facades\Schedule;

// Backup database berkala (SRS 14). Jalankan scheduler: `php artisan schedule:work` atau cron `* * * * * php artisan schedule:run`.
Schedule::command('backup:run --only-db --disable-notifications')
    ->dailyAt(Settings::get('backup_time', '23:00'))
    ->when(fn () => (bool) Settings::get('backup_enabled', true))
    ->withoutOverlapping();

Schedule::command('backup:clean --disable-notifications')->dailyAt('23:45');

// Tandai imunisasi terjadwal yang lewat 30 hari sebagai "terlewat".
Schedule::call(function () {
    \App\Models\Immunization::where('status', 'terjadwal')->whereDate('scheduled_date', '<', today()->subDays(30))->update(['status' => 'terlewat']);
})->dailyAt('00:10')->name('mark-missed-immunizations');
