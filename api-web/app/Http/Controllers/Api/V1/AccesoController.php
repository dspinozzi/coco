<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Http\Resources\ComedorResumenResource;
use App\Http\Resources\UsuarioResource;
use App\Models\Usuario;
use App\Providers\AppServiceProvider;
use App\Servicios\ServicioAcceso;
use App\Servicios\ServicioGoogle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;

/**
 * Acceso desde la app Android: registro (CU-09), inicio y cierre de sesión
 * (CU-10) y recuperación de contraseña (CU-11).
 *
 * La app no usa cookies: al iniciar sesión recibe un TOKEN (Sanctum) que
 * guarda en el celular y manda en cada pedido como "Authorization: Bearer".
 * Cada celular tiene su propio token, así se puede cerrar la sesión de uno
 * sin afectar a los demás.
 */
class AccesoController extends Controller
{
    public function __construct(private ServicioAcceso $acceso) {}

    /** POST /registro – crea la cuenta y manda el mail para verificarla. */
    public function registrar(RegistroRequest $request): JsonResponse
    {
        $usuario = Usuario::create($request->validated());
        $usuario->sendEmailVerificationNotification();

        return response()->json([
            'mensaje' => 'Te mandamos un mail para activar la cuenta.',
            'usuario' => new UsuarioResource($usuario),
        ], 201);
    }

    /** POST /sesiones – valida email y contraseña y entrega un token. */
    public function iniciarSesion(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'dispositivo' => ['required', 'string', 'max:100'],
        ]);

        // Todas las reglas (bloqueo, email verificado…) están en el servicio,
        // que es el mismo que usa el login web.
        $usuario = $this->acceso->verificarCredenciales($datos['email'], $datos['password']);

        return $this->respuestaDeSesion($usuario, $datos['dispositivo']);
    }

    /**
     * POST /sesiones/google (CU-31). La app manda el ID token que le dio
     * Credential Manager; si Google lo firmó para CoCo, se entrega el mismo
     * token de Sanctum que con email y contraseña. Desde ahí la app no nota
     * la diferencia.
     */
    public function iniciarSesionConGoogle(Request $request, ServicioGoogle $google): JsonResponse
    {
        $datos = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'dispositivo' => ['required', 'string', 'max:100'],
        ]);

        $usuario = $this->acceso->ingresarConGoogle($google->verificar($datos['id_token']));

        return $this->respuestaDeSesion($usuario, $datos['dispositivo']);
    }

    /** Respuesta común de los dos ingresos: token, persona y sus comedores. */
    private function respuestaDeSesion(Usuario $usuario, string $dispositivo): JsonResponse
    {
        $token = $usuario->createToken($dispositivo)->plainTextToken;

        return response()->json([
            'token' => $token,
            'vence_si_no_se_usa_en_dias' => AppServiceProvider::DIAS_DE_VIDA_DEL_TOKEN,
            'usuario' => new UsuarioResource($usuario),
            'comedores' => ComedorResumenResource::collection($usuario->membresiasActivas()),
        ], 201);
    }

    /** DELETE /sesiones/actual – revoca solo el token de este celular. */
    public function cerrarSesion(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    /**
     * POST /contrasena/olvido – manda el link para elegir otra contraseña.
     * Responde siempre 202, exista o no el email, para no revelar quién
     * tiene cuenta en CoCo (SEG-05).
     */
    public function olvideContrasena(Request $request): JsonResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => mb_strtolower(trim($datos['email']))]);

        return response()->json([
            'mensaje' => 'Si el email está registrado, te llega un link para elegir otra contraseña.',
        ], 202);
    }
}
