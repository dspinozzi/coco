<?php

/*
|--------------------------------------------------------------------------
| Arranque de la aplicación
|--------------------------------------------------------------------------
| Acá se declaran los archivos de rutas, los middleware propios y cómo se
| convierten los errores en respuestas. Para la API, TODOS los errores salen
| con el mismo formato JSON de docs/entregables/07-interfaces.md:
|     { "mensaje": "...", "codigo": "...", "errores": { ... } }
| así la app Android tiene un solo lugar donde leerlos.
*/

use App\Excepciones\ErrorDeNegocio;
use App\Http\Middleware\ComedorActivo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** ¿El pedido es de la API (o espera JSON)? */
$esApi = fn (Request $request) => $request->is('api/*') || $request->expectsJson();

/** Arma la respuesta de error estándar de la API. */
$errorJson = fn (string $mensaje, string $codigo, int $estado, array $extra = []) => response()->json(
    array_merge(['mensaje' => $mensaje, 'codigo' => $codigo], $extra),
    $estado,
);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nombre corto para usar en las rutas: ->middleware('comedor').
        $middleware->alias(['comedor' => ComedorActivo::class]);

        // Si alguien sin sesión entra a una página web protegida, va al login.
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Si alguien CON sesión abre el login, va a Mis comedores.
        $middleware->redirectUsersTo(fn () => route('comedores.index'));
    })
    ->withExceptions(function (Exceptions $exceptions) use ($esApi, $errorJson): void {
        $exceptions->shouldRenderJsonWhen($esApi);

        // Regla de negocio no cumplida (app/Excepciones/ErrorDeNegocio.php).
        $exceptions->render(function (ErrorDeNegocio $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                return $errorJson($e->getMessage(), $e->codigo, $e->estadoHttp);
            }
            if ($e->estadoHttp === 404) {
                abort(404);
            }

            // En la web: volver al formulario con el mensaje y lo que se había escrito.
            return back()->withInput($request->except('password', 'password_confirmation', 'credential'))
                ->withErrors([$e->campo ?? 'general' => $e->getMessage()]);
        });

        // A partir de acá, solo para la API (la web usa las páginas de error de Laravel).
        $exceptions->render(function (ValidationException $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                return $errorJson('Revisá los datos marcados', 'datos_invalidos', 422, ['errores' => $e->errors()]);
            }
        });
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                return $errorJson('Tenés que iniciar sesión.', 'no_autenticado', 401);
            }
        });
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                return $errorJson('No tenés permiso para esto en este comedor.', 'sin_permiso', 403);
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                return $errorJson('No se encontró lo que buscás.', 'no_encontrado', 404);
            }
        });
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request)) {
                $espera = $e->getHeaders()['Retry-After'] ?? 60;

                return $errorJson("Demasiados intentos. Probá de nuevo en {$espera} segundos.", 'demasiados_intentos', 429)
                    ->withHeaders($e->getHeaders());
            }
        });
        // Cualquier otro error: sin detalles internos (SEG-17). La traza queda en el log.
        $exceptions->render(function (Throwable $e, Request $request) use ($esApi, $errorJson) {
            if ($esApi($request) && ! config('app.debug')) {
                $estado = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

                // Nunca se muestran detalles internos (SQL, archivos, trazas):
                // solo un mensaje general (SEG-17). El detalle queda en el log.
                return $estado < 500
                    ? $errorJson('El pedido no es válido.', 'pedido_invalido', $estado)
                    : $errorJson('Ocurrió un error inesperado. Probá de nuevo más tarde.', 'error_interno', $estado);
            }
        });
    })->create();
