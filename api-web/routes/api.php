<?php

/*
|--------------------------------------------------------------------------
| Rutas de la API REST de CoCo
|--------------------------------------------------------------------------
|
| Todo lo que está en este archivo responde JSON y lo consume la app Android
| (y, más adelante, cualquier otro cliente). Laravel ya le agrega el prefijo
| "/api" a todas estas rutas (ver bootstrap/app.php).
|
| ¿Por qué el prefijo "v1"?
|   Si algún día cambiamos el formato de una respuesta, podemos publicar una
|   "v2" sin romper las apps que ya están instaladas en los celulares con la
|   versión vieja. Es una práctica estándar de APIs REST y además queda bien
|   documentada en el entregable "Interfaces entre sistemas".
|
| Autenticación:
|   Las rutas protegidas usan el middleware "auth:sanctum": la app manda el
|   encabezado "Authorization: Bearer <token>" y Sanctum busca ese token en la
|   tabla personal_access_tokens. Se implementa en la Etapa 3.
*/

use App\Http\Controllers\Api\V1\AccesoController;
use App\Http\Controllers\Api\V1\AvisoController;
use App\Http\Controllers\Api\V1\CancelacionMenuController;
use App\Http\Controllers\Api\V1\CatalogoController;
use App\Http\Controllers\Api\V1\CocinaController;
use App\Http\Controllers\Api\V1\ComedorController;
use App\Http\Controllers\Api\V1\DispositivoController;
use App\Http\Controllers\Api\V1\EscaneoController;
use App\Http\Controllers\Api\V1\EstadoController;
use App\Http\Controllers\Api\V1\GastoController;
use App\Http\Controllers\Api\V1\InvitacionController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MiembroController;
use App\Http\Controllers\Api\V1\MovimientoController;
use App\Http\Controllers\Api\V1\PerfilController;
use App\Http\Controllers\Api\V1\PostitController;
use App\Http\Controllers\Api\V1\ProductoCodigoController;
use App\Http\Controllers\Api\V1\ProductoController;
use App\Http\Controllers\Api\V1\ProgramacionController;
use App\Http\Controllers\Api\V1\RecetaController;
use App\Http\Controllers\Api\V1\ReporteController;
use App\Http\Controllers\Api\V1\TurnoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {

    // ---------------------------------------------------------- Públicas
    Route::get('/estado', EstadoController::class)->name('estado');

    // "throttle:login" y "throttle:correos" son los límites de intentos de
    // SEG-03 y SEG-05, definidos en AppServiceProvider.
    Route::post('/registro', [AccesoController::class, 'registrar'])->middleware('throttle:correos')->name('registro');
    Route::post('/sesiones', [AccesoController::class, 'iniciarSesion'])->middleware('throttle:login')->name('sesiones.crear');
    Route::post('/sesiones/google', [AccesoController::class, 'iniciarSesionConGoogle'])->middleware('throttle:login')->name('sesiones.google');
    Route::post('/contrasena/olvido', [AccesoController::class, 'olvideContrasena'])->middleware('throttle:correos')->name('contrasena.olvido');

    // ---------------------------------------------------------- Con token
    Route::middleware('auth:sanctum')->group(function () {
        Route::delete('/sesiones/actual', [AccesoController::class, 'cerrarSesion'])->name('sesiones.cerrar');

        // CU-32: el celular se anota para recibir push.
        Route::post('/dispositivos', [DispositivoController::class, 'registrar'])->name('dispositivos.registrar');

        Route::get('/yo', [PerfilController::class, 'mostrar'])->name('yo');
        Route::patch('/yo', [PerfilController::class, 'actualizar'])->name('yo.actualizar');
        Route::put('/yo/contrasena', [PerfilController::class, 'cambiarContrasena'])->name('yo.contrasena');

        Route::get('/catalogos', CatalogoController::class)->name('catalogos');

        Route::get('/comedores', [ComedorController::class, 'index'])->name('comedores.index');
        Route::post('/comedores', [ComedorController::class, 'store'])->name('comedores.store');

        // Unirse con un código: todavía no es miembro, por eso va fuera del
        // grupo "comedor". El límite "codigos" frena a quien prueba al azar.
        Route::middleware('throttle:codigos')->group(function () {
            Route::get('/invitaciones/{codigo}', [InvitacionController::class, 'mostrar'])->name('invitaciones.mostrar');
            Route::post('/invitaciones/{codigo}/aceptacion', [InvitacionController::class, 'aceptar'])->name('invitaciones.aceptar');
        });

        // Todo lo que cuelga de un comedor pasa por el middleware "comedor":
        // si la persona no es miembro activo, 404 (SEG-06).
        Route::prefix('/comedores/{comedor}')->middleware('comedor')->name('comedores.')->group(function () {
            Route::get('/', [ComedorController::class, 'show'])->name('show');
            Route::patch('/', [ComedorController::class, 'update'])->name('update');

            Route::get('/turnos', [TurnoController::class, 'index'])->name('turnos.index');
            Route::post('/turnos', [TurnoController::class, 'store'])->name('turnos.store');
            Route::patch('/turnos/{turno}', [TurnoController::class, 'update'])->name('turnos.update');

            Route::get('/invitaciones', [InvitacionController::class, 'index'])->name('invitaciones.index');
            Route::post('/invitaciones', [InvitacionController::class, 'store'])->name('invitaciones.store');
            Route::delete('/invitaciones/{invitacion}', [InvitacionController::class, 'destroy'])->name('invitaciones.destroy');

            Route::get('/miembros', [MiembroController::class, 'index'])->name('miembros.index');
            Route::put('/miembros/{membresia}', [MiembroController::class, 'update'])->name('miembros.update');
            Route::delete('/miembros/{membresia}', [MiembroController::class, 'destroy'])->name('miembros.destroy');

            // Stock (CU-18, CU-20, CU-21)
            Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
            Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
            Route::get('/productos/{producto}', [ProductoController::class, 'show'])->name('productos.show');
            Route::patch('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
            Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');
            Route::post('/productos/{producto}/codigos', [ProductoCodigoController::class, 'store'])->name('productos.codigos.store');
            Route::delete('/productos/{producto}/codigos/{codigo}', [ProductoCodigoController::class, 'destroy'])->name('productos.codigos.destroy');
            Route::post('/productos/{producto}/union', [ProductoCodigoController::class, 'unir'])->name('productos.union');
            // CU-19: solo números, de 8 a 14 (EAN-8, UPC, EAN-13, ITF-14).
            Route::get('/escaneos/{codigoBarras}', EscaneoController::class)
                ->where('codigoBarras', '[0-9]{8,14}')->name('escaneos.show');
            Route::get('/productos/{producto}/movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
            Route::post('/productos/{producto}/movimientos', [MovimientoController::class, 'store'])->name('movimientos.store');

            // Recetas (CU-01)
            Route::get('/recetas', [RecetaController::class, 'index'])->name('recetas.index');
            Route::post('/recetas', [RecetaController::class, 'store'])->name('recetas.store');
            Route::get('/recetas/{receta}', [RecetaController::class, 'show'])->name('recetas.show');
            Route::put('/recetas/{receta}', [RecetaController::class, 'update'])->name('recetas.update');
            Route::delete('/recetas/{receta}', [RecetaController::class, 'destroy'])->name('recetas.destroy');

            // Programación de menús (CU-02) y calendario (CU-22)
            Route::post('/programaciones/simulacion', [ProgramacionController::class, 'simulacion'])->name('programaciones.simulacion');
            Route::post('/programaciones', [ProgramacionController::class, 'store'])->name('programaciones.store');
            Route::get('/menus', [MenuController::class, 'index'])->name('menus.index');
            Route::patch('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');

            // Cocina: menú del día y confirmación (CU-03, CU-04)
            Route::get('/menu-del-dia', [CocinaController::class, 'menuDelDia'])->name('menu-del-dia');
            Route::post('/menus', [CocinaController::class, 'store'])->name('menus.store');
            Route::get('/menus/{menu}', [CocinaController::class, 'show'])->name('menus.show');
            Route::post('/menus/{menu}/confirmacion', [CocinaController::class, 'confirmar'])->name('menus.confirmacion');
            Route::post('/menus/{menu}/cambio-receta', [CocinaController::class, 'cambiarReceta'])->name('menus.cambio-receta');
            Route::post('/menus/{menu}/no-realizado', [CocinaController::class, 'noRealizado'])->name('menus.no-realizado');

            // Avisos (CU-23, CU-24, CU-25). "lectura" va antes que {aviso} para no confundirse.
            Route::get('/avisos', [AvisoController::class, 'index'])->name('avisos.index');
            Route::post('/avisos', [AvisoController::class, 'store'])->name('avisos.store');
            Route::put('/avisos/lectura', [AvisoController::class, 'leerTodos'])->name('avisos.leer-todos');
            Route::put('/avisos/{aviso}/lectura', [AvisoController::class, 'leer'])->whereNumber('aviso')->name('avisos.leer');
            Route::get('/preferencias-avisos', [AvisoController::class, 'preferencias'])->name('preferencias-avisos.show');
            Route::put('/preferencias-avisos', [AvisoController::class, 'guardarPreferencias'])->name('preferencias-avisos.update');

            // Tablero de post-its (CU-26). DELETE = sacar del tablero (se archiva).
            Route::get('/postits', [PostitController::class, 'index'])->name('postits.index');
            Route::post('/postits', [PostitController::class, 'store'])->name('postits.store');
            Route::delete('/postits/{postit}', [PostitController::class, 'destroy'])->whereNumber('postit')->name('postits.destroy');

            // Gastos y donaciones en dinero (CU-27 a CU-29). "resumen" va antes que {gasto}.
            Route::get('/gastos', [GastoController::class, 'index'])->name('gastos.index');
            Route::post('/gastos', [GastoController::class, 'store'])->name('gastos.store');
            Route::get('/gastos/resumen', [GastoController::class, 'resumen'])->name('gastos.resumen');
            Route::patch('/gastos/{gasto}', [GastoController::class, 'update'])->whereNumber('gasto')->name('gastos.update');
            Route::delete('/gastos/{gasto}', [GastoController::class, 'destroy'])->whereNumber('gasto')->name('gastos.destroy');
            Route::get('/gastos/{gasto}/comprobante', [GastoController::class, 'comprobante'])->whereNumber('gasto')->name('gastos.comprobante');
            Route::get('/reportes/gastos', [GastoController::class, 'exportar'])->name('reportes.gastos');
            Route::get('/reportes/stock', [ReporteController::class, 'stock'])->name('reportes.stock');
            Route::get('/categorias-gasto', [GastoController::class, 'categorias'])->name('categorias-gasto.index');
            Route::post('/categorias-gasto', [GastoController::class, 'crearCategoria'])->name('categorias-gasto.store');
            Route::patch('/categorias-gasto/{categoria}', [GastoController::class, 'actualizarCategoria'])->name('categorias-gasto.update');

            // Quitar menús y deshacer (CU-02 FA3 y FA5, RN-13)
            Route::post('/cancelaciones-menus/vista-previa', [CancelacionMenuController::class, 'vistaPrevia'])->name('cancelaciones.vista-previa');
            Route::post('/cancelaciones-menus', [CancelacionMenuController::class, 'store'])->name('cancelaciones.store');
            Route::delete('/cancelaciones-menus/{lote}', [CancelacionMenuController::class, 'destroy'])
                ->whereUuid('lote')->name('cancelaciones.destroy');
        });
    });
});
