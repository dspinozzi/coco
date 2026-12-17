<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\CodigoRol;
use App\Enums\ColorPostit;
use App\Http\Controllers\Controller;
use App\Http\Requests\PostitRequest;
use App\Models\Comedor;
use App\Models\Postit;
use App\Servicios\ServicioPostits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Tablero de post-its en la web (CU-26, parte de W-14). Usa el mismo
 * ServicioPostits que la API.
 */
class PostitController extends Controller
{
    public function __construct(private ServicioPostits $postits) {}

    /**
     * El tablero y, arriba, el formulario para pegar uno. Acepta ?texto=
     * para llegar con el texto precargado (CU-06 FA1: nota al equipo
     * después de un cambio de menú).
     */
    public function index(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $esAdmin = Gate::allows(Permiso::ArchivarPostitAjeno->value, $comedor);

        return view('postits.index', [
            'comedor' => $comedor,
            'postits' => $this->postits->tablero($comedor, $request->user(), $esAdmin),
            'esAdmin' => $esAdmin,
            'colores' => ColorPostit::cases(),
            'roles' => CodigoRol::cases(),
            'textoInicial' => mb_substr((string) $request->query('texto', ''), 0, 300),
        ]);
    }

    public function store(PostitRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::PegarPostits->value, $comedor);
        $this->postits->pegar($comedor, $request->user(), $request->validated());

        return redirect()->route('comedores.postits.index', $comedor)->with('estado', 'Post-it pegado en el tablero.');
    }

    public function destroy(Request $request, Comedor $comedor, Postit $postit): RedirectResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->postits->archivar($postit, $request->user(), Gate::allows(Permiso::ArchivarPostitAjeno->value, $comedor));

        return back()->with('estado', 'Post-it sacado del tablero.');
    }
}
