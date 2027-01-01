<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cancel unpaid pending orders older than the days set in Admin -> Settings.
Schedule::command('orders:cancel-stale')->hourly();

// Read active subscriptions from Polar and fix license end dates.
Schedule::command('subscriptions:sync')->hourly();

// Send expiry reminders, expired notices and failed payment emails.
Schedule::command('licenses:lifecycle-emails')->dailyAt('08:00')->withoutOverlapping();
