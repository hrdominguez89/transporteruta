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
        $config = \App\Models\Config::first();

        if ($config && $config->automatico) {
            $hora = substr($config->hora, 0, 5);
            $schedule->command('command:notificarpagosatrasados')
                ->weeklyOn($config->dia, $hora)
                ->timezone('America/Argentina/Buenos_Aires');
        }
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
}
