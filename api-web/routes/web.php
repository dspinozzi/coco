<?php

/*
|--------------------------------------------------------------------------
| Rutas de la aplicación web de CoCo
|--------------------------------------------------------------------------
|
| Estas rutas devuelven páginas HTML (vistas Blade) y usan sesión con cookie.
| La web es para las tareas administrativas y de planificación: comedores,
| usuarios, recetas, programación de menús, gastos y reportes.
| La operación diaria (stock con escaneo, menú de hoy, confirmar) va en la
| app Android, que usa las rutas de routes/api.php.
*/

use Illuminate\Support\Facades\Route;

// Página de inicio provisoria (Etapa 0): solo confirma que la web funciona.
Route::get('/', function () {
    return view('inicio');
})->name('inicio');
