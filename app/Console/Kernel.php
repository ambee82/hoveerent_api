<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
          \App\Console\Commands\ProcessQueueEmails::class,
          \App\Console\Commands\SendQuarterReminders::class,
          \App\Console\Commands\SendPlanReminders::class,
          \App\Console\Commands\DeactivateProperties::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('queue:process-emails')
                 ->everyMinute()
                 ->withoutOverlapping()
                 ->runInBackground();

        $schedule->command('reminders:send')
                 ->withoutOverlapping()
                 ->runInBackground();

        $schedule->command('plan:send-reminders')
                 ->withoutOverlapping()
                 ->runInBackground();

        $schedule->command('property:deactivate')
                 ->withoutOverlapping()
                 ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}