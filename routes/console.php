<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// CIERRE AUTOMATICO DE OFERTAS
Schedule::command('colmena:close-offers')
    ->everyMinute()
    ->withoutOverlapping();