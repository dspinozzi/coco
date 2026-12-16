<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Enums\CodigoRol;
use App\Http\Controllers\Controller;
use App\Http\Resources\AvisoResource;
use App\Models\Comedor;
use App\Models\Notificacion;
use App\Servicios\ServicioAvisos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Bandeja de avisos (CU-23), aviso manual (CU-24) y preferencias de cada
 * persona (CU-25). Las reglas están en App\Servicios\ServicioAvisos.
 */
class AvisoController extends Controller
{
    private const POR_PAGINA = 20;

    public function __construct(private ServicioAvisos $avisos) {}

    /** GET /comedores/{c}/avisos?solo_no_leidos=1&pagina=N. En meta va el número de la campana. */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $soloNoLeidos = $request->boolean('solo_no_leidos');
        $pagina = $this->avisos->bandeja($comedor, $request->user(), $soloNoLeidos)
            ->paginate(self::POR_PAGINA, ['*'], 'pagina');

        return response()->json([
            'data' => AvisoResource::collection($pagina->items()),
            'meta' => [
                'pagina' => $pagina->currentPage(),
                'por_pagina' => $pagina->perPage(),
                'total' => $pagina->total(),
                'ultima_pagina' => $pagina->lastPage(),
                'no_leidos' => $this->avisos->noLeidos($comedor, $request->user()),
            ],
        ]);
    }

    /** POST /comedores/{c}/avisos: aviso manual (CU-24), todos menos LECTURA. */
    public function store(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::EnviarAvisos->value, $comedor);
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:120'],
            'mensaje' => ['required', 'string', 'max:1000'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => [Rule::enum(CodigoRol::class)],
            'usuarios' => ['sometimes', 'array'],
            'usuarios.*' => ['integer'],
        ]);

        [$aviso, $cantidad] = $this->avisos->enviarManual($comedor, $request->user(),
            $datos['titulo'], $datos['mensaje'], $datos['roles'] ?? [], $datos['usuarios'] ?? []);

        return response()->json(['id' => $aviso->id, 'destinatarios' => $cantidad], 201);
    }

    /** PUT /comedores/{c}/avisos/{aviso}/lectura */
    public function leer(Request $request, Comedor $comedor, Notificacion $aviso): Response
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->avisos->marcarLeido($comedor, $request->user(), $aviso);

        return response()->noContent();
    }

    /** PUT /comedores/{c}/avisos/lectura: marcar todos como leídos (CU-23 FA1). */
    public function leerTodos(Request $request, Comedor $comedor): Response
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->avisos->marcarLeido($comedor, $request->user());

        return response()->noContent();
    }

    /** GET /comedores/{c}/preferencias-avisos (CU-25) */
    public function preferencias(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);

        return response()->json(['avisos' => $this->avisos->preferencias($request->user()->membresiaEn($comedor))]);
    }

    /** PUT /comedores/{c}/preferencias-avisos con {avisos: [{tipo, activo}]} */
    public function guardarPreferencias(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $datos = $request->validate([
            'avisos' => ['required', 'array'],
            'avisos.*.tipo' => ['required', 'string'],
            'avisos.*.activo' => ['required', 'boolean'],
        ]);
        $membresia = $request->user()->membresiaEn($comedor);
        $this->avisos->guardarPreferencias($membresia,
            collect($datos['avisos'])->mapWithKeys(fn ($a) => [$a['tipo'] => (bool) $a['activo']])->all());

        return response()->json(['avisos' => $this->avisos->preferencias($membresia)]);
    }
}
