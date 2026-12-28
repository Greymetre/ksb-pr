<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Console\Commands\EveryNight;
use App\Console\Commands\AutoPunchOut;
use App\Console\Commands\AddressUpdate;
use App\Console\Commands\MoveStorageToS3;
use App\Models\User;

class Kernel extends ConsoleKernel
{

    protected $commands = [
        \App\Console\Commands\SendPendingTaskNotification::class,
    ];

  
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        //$schedule->command(EveryNight::class, ['--force'])->dailyAt('13:00');
        // $schedule->command(EveryNight::class)->timezone('Asia/Kolkata')->dailyAt('23:00');
        // $schedule->command(AutoPunchOut::class)->timezone('Asia/Kolkata')->dailyAt('22:30');
        // $schedule->command(AddressUpdate::class)->timezone('Asia/Kolkata')->everyFourHours();
        // $schedule->command('backup:run')->monthlyOn(1, '00:00');
        // $schedule->command('update:leave-balance')->monthlyOn(1, '00:00');
        // $schedule->command('sales:send-primary')->timezone('Asia/Kolkata')->dailyAt('00:00');
        // $schedule->command('send:all-users')->timezone('Asia/Kolkata')->dailyAt('01:00');
        // $schedule->command('send:all-users-goly')->timezone('Asia/Kolkata')->dailyAt('02:00');
        // $schedule->command('send:all-users-target')->timezone('Asia/Kolkata')->dailyAt('02:15');
        // $schedule->command('send:all-branch-goly')->timezone('Asia/Kolkata')->dailyAt('02:30');
        $schedule->command('locations:delete-old')
            ->timezone('Asia/Kolkata')
            ->dailyAt('01:30')
            ->withoutOverlapping();
        // safety net for live locations stored without an address (geocode failed or per request cap hit)
        $schedule->command('locations:update-address')
            ->timezone('Asia/Kolkata')
            ->hourly()
            ->withoutOverlapping();
        // Category Master Odoo: pull categories from Odoo twice a day (06:00 and 18:00 IST)
        $schedule->command('odoo:sync-categories')
            ->timezone('Asia/Kolkata')
            ->twiceDaily(6, 18)
            ->withoutOverlapping();
        // Sub Category Master Odoo: 10 minutes after categories so the parent link is fresh (06:10 and 18:10 IST)
        $schedule->command('odoo:sync-subcategories')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 10)
            ->withoutOverlapping();
        // Product Master Odoo: after categories and sub-categories (06:20 and 18:20 IST)
        $schedule->command('odoo:sync-products')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 20)
            ->withoutOverlapping();
        // Primary Customer Odoo: pull primary customers / dealers from Odoo (06:30 and 18:30 IST)
        $schedule->command('odoo:sync-customers')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 30)
            ->withoutOverlapping();
        // Order Dispatch Odoo: order status and dispatches changed since the last pull (06:40 and 18:40 IST)
        $schedule->command('odoo:sync-dispatches')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 40)
            ->withoutOverlapping();
        // Customer Outstanding Odoo: full snapshot of open invoices, after customers (06:45 and 18:45 IST)
        $schedule->command('odoo:sync-outstandings')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 45)
            ->withoutOverlapping();
        // Leave Balance Odoo: full snapshot of employee leave balances (06:50 and 18:50 IST)
        $schedule->command('odoo:sync-leave-balances')
            ->timezone('Asia/Kolkata')
            ->twiceDailyAt(6, 18, 50)
            ->withoutOverlapping();
        // Expenses to Odoo: push checked expenses every 5 minutes (off until ODOO_EXPENSE_PUSH=true)
        $schedule->command('odoo:push-expenses')
            ->timezone('Asia/Kolkata')
            ->everyFiveMinutes()
            ->withoutOverlapping();
        // Sale orders to Odoo: push approved primary orders every 5 minutes (off until ODOO_ORDER_PUSH=true)
        $schedule->command('odoo:push-orders')
            ->timezone('Asia/Kolkata')
            ->everyFiveMinutes()
            ->withoutOverlapping();
        // Attendance for Odoo: freeze the previous full month on the 1st at 01:00 IST (GET /api/v1/odoo/attendance)
        $schedule->command('odoo:export-attendance')
            ->timezone('Asia/Kolkata')
            ->monthlyOn(1, '01:00')
            ->withoutOverlapping();
        $schedule->command('tasks:send-pending-today')->everyMinute();
        // Daily task summary: pending tasks for assignees, approvals waiting for task creators (10:00 IST, not Sundays)
        $schedule->command('tasks:send-daily-pending')
            ->timezone('Asia/Kolkata')
            ->dailyAt('10:00')
            ->withoutOverlapping();
        // Attendance reminders: not punched in by 09:30 IST, not punched out by 20:30 IST
        $schedule->command('attendance:send-reminder punchin')
            ->timezone('Asia/Kolkata')
            ->dailyAt('09:30')
            ->withoutOverlapping();
        $schedule->command('attendance:send-reminder punchout')
            ->timezone('Asia/Kolkata')
            ->dailyAt('20:30')
            ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
