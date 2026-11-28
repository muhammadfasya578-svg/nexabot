<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
Schedule::command('nexabot:process-follow-ups')->everyMinute()->withoutOverlapping(5);
Schedule::command('nexabot:process-lead-reminders')->everyMinute();
Schedule::command('nexabot:expire-subscriptions')->hourly();

