<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CambiarContrasenaRequest;
use App\Http\Requests\PerfilRequest;
use App\Http\Resources\UsuarioResource;
use App\Servicios\ServicioPerfil;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Mis datos (CU-25): ver, editar y cambiar la contraseña. */
class PerfilController extends Controller
{
    public function __construct(private ServicioPerfil $perfil) {}

    /** GET /yo */
    public function mostrar(Request $request): UsuarioResource
    {
        return new UsuarioResource($request->user());
    }

    /** PATCH /yo */
    public function actualizar(PerfilRequest $request): UsuarioResource
    {
        return new UsuarioResource($this->perfil->actualizar($request->user(), $request->validated()));
    }

    /**
     * PUT /yo/contrasena – cambia la contraseña y cierra las sesiones de los
     * OTROS celulares (si alguien la conocía, deja de tener acceso).
     */
    public function cambiarContrasena(CambiarContrasenaRequest $request): Response
    {
        $usuario = $request->user();
        $this->perfil->cambiarContrasena($usuario, $request->validated('nueva'));
        $usuario->tokens()->whereKeyNot($usuario->currentAccessToken()->id)->delete();

        return response()->noContent();
    }
}
