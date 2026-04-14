<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Auto-aplicación de turnos
|--------------------------------------------------------------------------
| Cada 5 minutos revisa si hay turnos programados para hoy cuya hora de
| entrada ya pasó y les genera la fichada automáticamente.
| Los operadores pueden corregir la fichada generada desde el panel.
|
| Para activarlo en producción, agregar al crontab del servidor:
|   * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('turnos:aplicar --auto')
    ->everyFiveMinutes()
    ->timezone('America/Argentina/Buenos_Aires')
    ->withoutOverlapping()
    ->runInBackground();

