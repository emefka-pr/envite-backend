<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Privacy retention: anonymise invitations that expired more than 90 days ago.
Schedule::command('data:purge-expired')->dailyAt('03:00');

// Owner reminder: invitations expiring within 7 days.
Schedule::command('invitations:remind-expiring')->dailyAt('08:00');
