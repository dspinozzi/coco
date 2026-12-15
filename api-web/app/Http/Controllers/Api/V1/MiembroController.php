<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\RolesRequest;
use App\Http\Resources\MiembroResource;
use App\Models\Comedor;
use App\Models\Membresia;
use App\Servicios\ServicioComedores;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Colaboradores del comedor (CU-16): listar, cambiar roles y quitar. Solo ADMIN. */
class MiembroController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    public function index(Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $miembros = $comedor->membresiasActivas()->with(['usuario', 'roles', 'comedor'])->get()
            ->sortBy(fn (Membresia $m) => mb_strtolower($m->usuario->nombreCompleto()))->values();

        return response()->json(['data' => MiembroResource::collection($miembros)]);
    }

    public function update(RolesRequest $request, Comedor $comedor, Membresia $membresia): MiembroResource
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $this->exigirActiva($membresia);

        return new MiembroResource($this->comedores->cambiarRoles($membresia, $request->roles(), $request->user()));
    }

    public function destroy(Comedor $comedor, Membresia $membresia): Response
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $this->exigirActiva($membresia);
        $this->comedores->darDeBaja($membresia);

        return response()->noContent();
    }

    /** Una membresía dada de baja se comporta como si no existiera. */
    private function exigirActiva(Membresia $membresia): void
    {
        abort_unless($membresia->estaActiva(), 404);
    }
}
