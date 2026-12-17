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

use App\Http\Controllers\Web\AccesoController;
use App\Http\Controllers\Web\AvisoController;
use App\Http\Controllers\Web\CocinaController;
use App\Http\Controllers\Web\ColaboradorController;
use App\Http\Controllers\Web\ComedorController;
use App\Http\Controllers\Web\ContrasenaController;
use App\Http\Controllers\Web\GastoController;
use App\Http\Controllers\Web\MenuController;
use App\Http\Controllers\Web\PostitController;
use App\Http\Controllers\Web\RecetaController;
use App\Http\Controllers\Web\StockController;
use App\Http\Controllers\Web\UnirseController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Portada: quien ya inició sesión va directo a "Mis comedores".
Route::get('/', function () {
    return Auth::check() ? redirect()->route('comedores.index') : view('inicio');
})->name('inicio');

// ------------------------------------------------- Acceso (W-01), sin sesión
// "guest" = solo para quien NO inició sesión; si ya entró, lo manda a sus comedores.
Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [AccesoController::class, 'formularioIngreso'])->name('login');
    Route::post('/ingresar', [AccesoController::class, 'ingresar'])->middleware('throttle:login');
    // CU-31: el botón de Google devuelve un ID token y el formulario lo manda acá.
    Route::post('/ingresar/google', [AccesoController::class, 'ingresarConGoogle'])->middleware('throttle:login')->name('login.google');

    Route::get('/registro', [AccesoController::class, 'formularioRegistro'])->name('registro');
    Route::post('/registro', [AccesoController::class, 'registrar'])->middleware('throttle:correos');

    Route::get('/contrasena/olvido', [ContrasenaController::class, 'formularioOlvido'])->name('password.request');
    Route::post('/contrasena/olvido', [ContrasenaController::class, 'enviarLink'])->middleware('throttle:correos')->name('password.email');
    Route::get('/contrasena/nueva/{token}', [ContrasenaController::class, 'formularioNueva'])->name('password.reset');
    Route::post('/contrasena/nueva', [ContrasenaController::class, 'guardarNueva'])->name('password.update');
});

// Links que llegan por mail: funcionan con o sin sesión. "signed" rechaza
// el pedido si alguien tocó la URL o si ya venció.
Route::get('/email/verificar/{id}/{hash}', [AccesoController::class, 'verificarEmail'])
    ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/reenviar', [AccesoController::class, 'reenviarVerificacion'])
    ->middleware('throttle:correos')->name('verification.send');
Route::get('/cuenta/desbloquear/{usuario}', [AccesoController::class, 'desbloquear'])
    ->middleware('signed')->name('cuenta.desbloquear');

// ------------------------------------------------- Con sesión iniciada
Route::middleware('auth')->group(function () {
    Route::post('/salir', [AccesoController::class, 'salir'])->name('logout');

    // W-02 Mis comedores, crear y unirse
    Route::get('/comedores', [ComedorController::class, 'index'])->name('comedores.index');
    Route::post('/comedores', [ComedorController::class, 'store'])->name('comedores.store');
    Route::post('/unirse', [UnirseController::class, 'buscar'])->middleware('throttle:codigos')->name('unirse.buscar');
    Route::get('/unirse/{codigo}', [UnirseController::class, 'mostrar'])->middleware('throttle:codigos')->name('unirse');
    Route::post('/unirse/{codigo}', [UnirseController::class, 'aceptar'])->middleware('throttle:codigos')->name('unirse.aceptar');

    // Pantallas de un comedor: el middleware "comedor" exige ser miembro activo (404 si no).
    Route::prefix('/comedores/{comedor}')->middleware('comedor')->name('comedores.')->group(function () {
        Route::get('/', [ComedorController::class, 'tablero'])->name('tablero');

        // W-04 Configuración
        Route::get('/configuracion', [ComedorController::class, 'configuracion'])->name('configuracion');
        Route::patch('/configuracion', [ComedorController::class, 'update'])->name('update');
        Route::post('/turnos', [ComedorController::class, 'agregarTurno'])->name('turnos.store');
        Route::patch('/turnos/{turno}', [ComedorController::class, 'actualizarTurno'])->name('turnos.update');

        // W-05 Colaboradores
        Route::get('/colaboradores', [ColaboradorController::class, 'index'])->name('colaboradores');
        Route::post('/invitaciones', [ColaboradorController::class, 'invitar'])->name('invitaciones.store');
        Route::delete('/invitaciones/{invitacion}', [ColaboradorController::class, 'anular'])->name('invitaciones.destroy');
        Route::put('/colaboradores/{membresia}', [ColaboradorController::class, 'cambiarRoles'])->name('colaboradores.roles');
        Route::delete('/colaboradores/{membresia}', [ColaboradorController::class, 'quitar'])->name('colaboradores.quitar');

        // W-06 Productos y stock
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/nuevo', [StockController::class, 'create'])->name('stock.create');
        // Para el alta: productos ya cargados que empiezan con lo escrito (JSON).
        Route::get('/stock/sugerencias', [StockController::class, 'sugerencias'])->name('stock.sugerencias');
        // W-13 Reporte de stock (CU-30). Va antes de /stock/{producto} para que "reporte" no se lea como un producto.
        Route::get('/stock/reporte', [StockController::class, 'reporte'])->name('stock.reporte');
        Route::post('/stock', [StockController::class, 'store'])->name('stock.store');
        Route::get('/stock/{producto}', [StockController::class, 'show'])->name('stock.show');
        Route::get('/stock/{producto}/editar', [StockController::class, 'edit'])->name('stock.edit');
        Route::patch('/stock/{producto}', [StockController::class, 'update'])->name('stock.update');
        Route::delete('/stock/{producto}', [StockController::class, 'destroy'])->name('stock.destroy');
        Route::post('/stock/{producto}/movimientos', [StockController::class, 'registrarMovimiento'])->name('stock.movimientos.store');
        Route::post('/stock/{producto}/codigos', [StockController::class, 'agregarCodigo'])->name('stock.codigos.store');
        Route::delete('/stock/{producto}/codigos/{codigo}', [StockController::class, 'quitarCodigo'])->name('stock.codigos.destroy');
        Route::post('/stock/{producto}/union', [StockController::class, 'unir'])->name('stock.union');

        // W-07 Recetas (CU-01)
        Route::get('/recetas', [RecetaController::class, 'index'])->name('recetas.index');
        Route::get('/recetas/nueva', [RecetaController::class, 'create'])->name('recetas.create');
        Route::post('/recetas', [RecetaController::class, 'store'])->name('recetas.store');
        Route::get('/recetas/{receta}', [RecetaController::class, 'show'])->name('recetas.show');
        Route::get('/recetas/{receta}/editar', [RecetaController::class, 'edit'])->name('recetas.edit');
        Route::put('/recetas/{receta}', [RecetaController::class, 'update'])->name('recetas.update');
        Route::delete('/recetas/{receta}', [RecetaController::class, 'destroy'])->name('recetas.destroy');

        // W-11 Menú de hoy y confirmación (CU-03, CU-04)
        Route::get('/hoy', [CocinaController::class, 'hoy'])->name('cocina.hoy');
        Route::post('/hoy/cocinar', [CocinaController::class, 'cocinarSinProgramar'])->name('cocina.sin-programar');
        Route::match(['get', 'post'], '/menus/{menu}/confirmar', [CocinaController::class, 'confirmar'])->name('cocina.confirmar');
        Route::get('/menus/{menu}/cambiar', [CocinaController::class, 'formularioCambio'])->name('cocina.cambiar');
        Route::post('/menus/{menu}/cambiar', [CocinaController::class, 'cambiar'])->name('cocina.cambiar.store');
        Route::post('/menus/{menu}/no-realizado', [CocinaController::class, 'noRealizado'])->name('cocina.no-realizado');

        // W-14 Avisos y W-15 Mis avisos (CU-23, CU-24, CU-25)
        Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos.index');
        Route::get('/avisos/nuevo', [AvisoController::class, 'create'])->name('avisos.create');
        Route::post('/avisos', [AvisoController::class, 'store'])->name('avisos.store');
        Route::post('/avisos/leer-todos', [AvisoController::class, 'leerTodos'])->name('avisos.leer-todos');
        Route::get('/avisos/{aviso}', [AvisoController::class, 'abrir'])->whereNumber('aviso')->name('avisos.abrir');
        Route::get('/mis-avisos', [AvisoController::class, 'preferencias'])->name('avisos.preferencias');
        Route::put('/mis-avisos', [AvisoController::class, 'guardarPreferencias'])->name('avisos.preferencias.update');

        // Gastos y donaciones en dinero (CU-27 a CU-29) y sus categorías (CU-28).
        Route::get('/gastos', [GastoController::class, 'index'])->name('gastos.index');
        Route::get('/gastos/nuevo', [GastoController::class, 'create'])->name('gastos.create');
        Route::post('/gastos', [GastoController::class, 'store'])->name('gastos.store');
        Route::get('/gastos/exportar', [GastoController::class, 'exportar'])->name('gastos.exportar');
        Route::get('/gastos/categorias', [GastoController::class, 'categorias'])->name('gastos.categorias');
        Route::post('/gastos/categorias', [GastoController::class, 'crearCategoria'])->name('gastos.categorias.store');
        Route::patch('/gastos/categorias/{categoria}', [GastoController::class, 'actualizarCategoria'])->name('gastos.categorias.update');
        Route::get('/gastos/{gasto}/editar', [GastoController::class, 'edit'])->whereNumber('gasto')->name('gastos.edit');
        Route::patch('/gastos/{gasto}', [GastoController::class, 'update'])->whereNumber('gasto')->name('gastos.update');
        Route::delete('/gastos/{gasto}', [GastoController::class, 'destroy'])->whereNumber('gasto')->name('gastos.destroy');
        Route::get('/gastos/{gasto}/comprobante', [GastoController::class, 'comprobante'])->whereNumber('gasto')->name('gastos.comprobante');

        // Tablero de post-its (CU-26, parte de W-14).
        Route::get('/postits', [PostitController::class, 'index'])->name('postits.index');
        Route::post('/postits', [PostitController::class, 'store'])->name('postits.store');
        Route::delete('/postits/{postit}', [PostitController::class, 'destroy'])->whereNumber('postit')->name('postits.destroy');

        // W-08 Programar, W-09 Calendario y W-10 Quitar de varios días (CU-02, CU-22)
        Route::get('/menus', [MenuController::class, 'calendario'])->name('menus.calendario');
        Route::get('/menus/programar', [MenuController::class, 'formulario'])->name('menus.programar');
        Route::post('/menus/programar', [MenuController::class, 'programar'])->name('menus.programar.store');
        Route::post('/menus/deshacer/{lote}', [MenuController::class, 'deshacer'])->whereUuid('lote')->name('menus.deshacer');
        Route::get('/menus/{menu}', [MenuController::class, 'show'])->name('menus.show');
        Route::patch('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::get('/menus/{menu}/quitar', [MenuController::class, 'confirmarQuitar'])->name('menus.quitar');
        Route::post('/menus/{menu}/quitar', [MenuController::class, 'quitar'])->name('menus.quitar.store');
    });
});
