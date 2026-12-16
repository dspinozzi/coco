<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Tareas programadas (Laravel Scheduler).
 *
 * En la PC de desarrollo se ejecutan dejando abierta una consola con:
 *     php artisan schedule:work
 * En un servidor real se agrega UNA línea al cron del sistema que llama a
 * "php artisan schedule:run" cada minuto.
 */

// CU-07 y CU-08: el comando decide qué comedores tienen su hora de avisos en este minuto.
Schedule::command('coco:avisos-diarios')->everyMinute()->withoutOverlapping();
