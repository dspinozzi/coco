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

use App\Http\Controllers\Api\V1\EstadoController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // GET /api/v1/estado
    // Ruta pública (sin token) para comprobar que la API responde y que llega a
    // la base de datos. La usamos en la Etapa 0 para validar la instalación, y
    // más adelante la app Android la llama para saber si el servidor está vivo.
    Route::get('/estado', EstadoController::class)->name('api.v1.estado');

    // GET /api/v1/usuario-actual
    // Devuelve el usuario dueño del token. Queda como ejemplo de ruta
    // protegida; el login que entrega tokens se construye en la Etapa 3.
    Route::get('/usuario-actual', function (Request $request) {
        return $request->user();
    })->middleware('auth:sanctum')->name('api.v1.usuario-actual');
});
