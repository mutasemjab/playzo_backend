<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('playzo:notifications')->everyMinute()->withoutOverlapping(5);
        $schedule->call(fn () => \App\Models\Notice::where('expires_at', '<', now()->subDays(60))->delete())
            ->name('playzo:expire-notices')->dailyAt('03:15');
        $schedule->call(fn () => \Illuminate\Support\Facades\DB::table('email_checks')
            ->where('expires_at', '<', now())->delete())->hourly();
        $schedule->call(fn () => \App\Models\Watch::where('created_at', '<', now()->subDay())->delete())
            ->name('playzo:expire-watches')->hourly();
        $schedule->command('playzo:rotate')->daily();
        $schedule->call(fn () => app(\App\Services\Competition\SessionTracker::class)->expire())
            ->name('playzo:expire-sessions')->everyTenMinutes()->withoutOverlapping(10);
        $schedule->command('sanctum:prune-expired --hours=24')->dailyAt('02:00');
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}
