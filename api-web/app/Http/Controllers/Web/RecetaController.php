<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecetaRequest;
use App\Models\Comedor;
use App\Models\Receta;
use App\Servicios\ServicioRecetas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * W-07 Recetas: lista con búsqueda, ficha, alta, edición y desactivación
 * (CU-01). Usa el mismo ServicioRecetas que la API.
 */
class RecetaController extends Controller
{
    public function __construct(private ServicioRecetas $recetas) {}

    public function index(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $buscar = $request->validate(['buscar' => ['nullable', 'string', 'max:120']])['buscar'] ?? null;

        return view('recetas.index', [
            'comedor' => $comedor,
            'recetas' => $this->recetas->consulta($comedor, $buscar)->get(),
            'buscar' => $buscar,
        ]);
    }

    public function create(Comedor $comedor): View
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);

        return view('recetas.formulario', ['comedor' => $comedor, 'receta' => new Receta]);
    }

    public function store(RecetaRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);
        $receta = $this->recetas->crear($comedor, $request->user(), $request->validated());

        return redirect()->route('comedores.recetas.show', [$comedor, $receta])
            ->with('estado', "La receta {$receta->nombre} fue guardada.");
    }

    public function show(Comedor $comedor, Receta $receta): View
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);

        return view('recetas.receta', [
            'comedor' => $comedor,
            'receta' => $receta->load('ingredientes.producto.unidad'),
            'menusFuturos' => $this->recetas->menusFuturos($receta),
        ]);
    }

    public function edit(Comedor $comedor, Receta $receta): View
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);

        return view('recetas.formulario', ['comedor' => $comedor, 'receta' => $receta->load('ingredientes.producto.unidad')]);
    }

    public function update(RecetaRequest $request, Comedor $comedor, Receta $receta): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);
        $this->recetas->actualizar($receta, $request->validated());

        return redirect()->route('comedores.recetas.show', [$comedor, $receta])->with('estado', 'Cambios guardados.');
    }

    /** CU-01 FA2. La ficha ya avisó cuántos menús futuros la usan. */
    public function destroy(Comedor $comedor, Receta $receta): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarRecetas->value, $comedor);
        $this->recetas->desactivar($receta);

        return redirect()->route('comedores.recetas.index', $comedor)
            ->with('estado', "La receta {$receta->nombre} se desactivó: ya no se ofrece para programar.");
    }
}
