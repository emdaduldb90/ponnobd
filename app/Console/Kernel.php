<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        /**
         * ✅ BEST PRACTICE NOTE (production):
         * queue:work schedule দিয়ে চালানো থেকে Supervisor/Daemon ভালো।
         * তবুও তোমার আগের ফাংশন ভাঙবে না—চাইলে নিচেরটা enable রাখতে পারো।
         */

        // --- OPTIONAL: Queue worker via scheduler ---
        // যদি Supervisor না থাকে এবং তুমি cron দিয়েই queue চালাতে চাও:
        // $schedule->command('queue:work --stop-when-empty --sleep=1 --tries=3')
        //     ->everyMinute()
        //     ->withoutOverlapping(10)
        //     ->onOneServer()
        //     ->runInBackground();

        // ✅ Facebook Catalog CSV auto-generate every 6 hours
        $schedule->command('meta:catalog-csv')
            ->everySixHours()
            ->withoutOverlapping(30)
            ->onOneServer()
            ->runInBackground();

        // ✅ Sitemap auto-generate daily (Dhaka time)
        $schedule->command('sitemap:generate')
            ->dailyAt('02:30')
            ->timezone('Asia/Dhaka')
            ->withoutOverlapping(120)
            ->onOneServer()
            ->runInBackground();

        // ✅ Fix bad slugs + auto-create 301 redirects (weekly off-peak)
        // DRY RUN নয়—real fix করবে। প্রথমে একবার হাতে dry-run দেখে নেওয়া ভালো।
        $schedule->command('seo:fix-bad-slugs')
            ->weeklyOn(1, '03:10') // Monday 03:10 AM
            ->timezone('Asia/Dhaka')
            ->withoutOverlapping(240)
            ->onOneServer()
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
