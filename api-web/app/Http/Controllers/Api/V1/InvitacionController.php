<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Enums\CodigoRol;
use App\Http\Controllers\Controller;
use App\Http\Requests\InvitacionRequest;
use App\Http\Resources\ComedorResumenResource;
use App\Http\Resources\InvitacionResource;
use App\Http\Resources\RolResource;
use App\Models\Comedor;
use App\Models\Invitacion;
use App\Servicios\ServicioComedores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Invitaciones: el admin invita (CU-14) y la persona se une con el código (CU-15). */
class InvitacionController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    /** GET /comedores/{comedor}/invitaciones – pendientes y vigentes. */
    public function index(Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $invitaciones = $comedor->invitaciones()->vigentes()->with('rolInicial')->latest()->get();

        return response()->json(['data' => InvitacionResource::collection($invitaciones)]);
    }

    /** POST /comedores/{comedor}/invitaciones */
    public function store(InvitacionRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $invitacion = $this->comedores->invitar(
            $comedor,
            $request->user(),
            CodigoRol::from($request->validated('rol')),
            $request->validated('email'),
        );

        return (new InvitacionResource($invitacion->load('rolInicial')))->response()->setStatusCode(201);
    }

    /** DELETE /comedores/{comedor}/invitaciones/{invitacion} */
    public function destroy(Comedor $comedor, Invitacion $invitacion): Response
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $this->comedores->anularInvitacion($invitacion);

        return response()->noContent();
    }

    /** GET /invitaciones/{codigo} – qué comedor y qué rol, antes de aceptar. */
    public function mostrar(string $codigo): JsonResponse
    {
        $invitacion = $this->comedores->buscarInvitacionVigente($codigo);

        return response()->json([
            'comedor' => $invitacion->comedor->nombre,
            'rol' => new RolResource($invitacion->rolInicial),
            'vence_at' => $invitacion->vence_at->toIso8601String(),
        ]);
    }

    /** POST /invitaciones/{codigo}/aceptacion */
    public function aceptar(Request $request, string $codigo): JsonResponse
    {
        $membresia = $this->comedores->aceptar($codigo, $request->user());

        return (new ComedorResumenResource($membresia))->response()->setStatusCode(201);
    }
}
