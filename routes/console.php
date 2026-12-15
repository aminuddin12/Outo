<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::useCache('database');

Schedule::command('cms:purge-expired-page-trash')
    ->dailyAt('02:15')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('cms:cleanup-expired-page-archives')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->onOneServer();
