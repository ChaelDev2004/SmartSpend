<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $hour = config('app.hour');
        $min = config('app.min');
        $scheduledInterval = $hour !== '' ? ( ($min !== '' && $min != 0) ?  $min .' */'. $hour .' * * *' : '0 */'. $hour .' * * *') : '*/'. $min .' * * * *';
        if (env('IS_DEMO')){
            $schedule->command('image:seed')->cron($scheduledInterval);
        }

        // Permanently remove users that stayed in archive past configured days
        $schedule->command('users:purge-archived')->dailyAt('02:00');

        // Open semesters once their start date arrives
        $schedule->command('academic:activate-semesters')->dailyAt('00:05');

        // Move classes to archive when semester end date has passed (still restorable)
        $schedule->command('classes:archive-ended-semesters')->dailyAt('00:15');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
    protected $commands = [
    \App\Console\Commands\MakeService::class,
];

}
