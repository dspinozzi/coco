<?php

namespace App\Http\Controllers\Api\V1;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\PostitRequest;
use App\Http\Resources\PostitResource;
use App\Models\Comedor;
use App\Models\Postit;
use App\Servicios\ServicioPostits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Tablero de post-its del comedor (CU-26). Lo ven todos los miembros;
 * pegan todos menos Solo lectura; saca un post-it su autor o el ADMIN.
 */
class PostitController extends Controller
{
    public function __construct(private ServicioPostits $postits) {}

    /** GET /postits — tablero vigente de la persona. */
    public function index(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $esAdmin = Gate::allows(Permiso::ArchivarPostitAjeno->value, $comedor);

        return response()->json(['data' => PostitResource::collection($this->postits->tablero($comedor, $request->user(), $esAdmin))]);
    }

    /** POST /postits — pegar uno nuevo. */
    public function store(PostitRequest $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::PegarPostits->value, $comedor);
        $postit = $this->postits->pegar($comedor, $request->user(), $request->validated());

        return (new PostitResource($postit))->response()->setStatusCode(201);
    }

    /** DELETE /postits/{postit} — sacar del tablero (se archiva, no se borra). */
    public function destroy(Request $request, Comedor $comedor, Postit $postit): Response
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->postits->archivar($postit, $request->user(), Gate::allows(Permiso::ArchivarPostitAjeno->value, $comedor));

        return response()->noContent();
    }
}
