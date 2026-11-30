<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('bulk-email:recover')->everyMinute()->withoutOverlapping();

// Monthly "your ad is live, remove it if you want" SMS. Off until LISTING_REMINDER_SMS_ENABLED=true is set.
Schedule::command('sms:listing-reminders')->monthlyOn(1, '10:00')->timezone('Asia/Colombo')
    ->when(fn () => (bool) config('services.listing_reminder.enabled'))->withoutOverlapping(180);

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
