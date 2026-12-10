<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Aviso de matrículas de vehículos por vencer (5 días y 1 día antes)
Schedule::command('vehiculos:notificar-matriculas')
    ->dailyAt('08:00')
    ->timezone('America/Guayaquil')
    ->withoutOverlapping();
