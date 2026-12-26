<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('crm:send-followups')->hourly();

Schedule::command('blog:publish-scheduled')->everyFiveMinutes();
Schedule::command('blog:generate-ai-drafts')->dailyAt('06:00');
Schedule::command('tenants:check-manual-expirations')->dailyAt('09:00');
