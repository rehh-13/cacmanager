<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('cac:rappels-echeance')
    ->dailyAt('08:00')
    ->timezone('Africa/Abidjan')
    ->emailOutputOnFailure('admin@cac-app.test'); // optionnel