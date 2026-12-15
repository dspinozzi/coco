<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\Modalidad;
use App\Http\Controllers\Controller;
use App\Http\Requests\ComedorRequest;
use App\Http\Requests\TurnoRequest;
use App\Models\Comedor;
use App\Models\Turno;
use App\Servicios\ServicioComedores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Web: Mis comedores (W-02), tablero (W-03) y configuración con turnos y
 * centro de avisos (W-04).
 */
class ComedorController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    /** W-02: lista, crear comedor y unirse con código, todo en una pantalla. */
    public function index(Request $request): View
    {
        return view('comedores.index', ['membresias' => $request->user()->membresiasActivas()]);
    }

    public function store(ComedorRequest $request): RedirectResponse
    {
        $comedor = $this->comedores->crear($request->user(), $request->validated());

        return redirect()->route('comedores.tablero', $comedor)
            ->with('estado', "Creaste el comedor {$comedor->nombre}. Ya tiene los turnos y las categorías de gasto básicos.");
    }

    /**
     * W-03: tablero. En esta entrega muestra los accesos según los roles;
     * el menú del día, stock bajo y avisos se suman en las etapas siguientes.
     */
    public function tablero(Comedor $comedor): View
    {
        return view('comedores.tablero', ['comedor' => $comedor]);
    }

    /** W-04: configuración (solo ADMIN). */
    public function configuracion(Comedor $comedor): View
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);

        return view('comedores.configuracion', [
            'comedor' => $comedor,
            'turnos' => $comedor->turnos,
            'modalidades' => Modalidad::cases(),
        ]);
    }

    public function update(ComedorRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);

        // En un formulario HTML, una casilla sin tildar directamente no se
        // envía; por eso los avisos se leen con boolean() (ausente = false).
        $datos = $request->validated();
        if ($request->has('centro_de_avisos')) {
            $datos['alerta_vencimiento'] = $request->boolean('alerta_vencimiento');
            $datos['alerta_menu_sin_confirmar'] = $request->boolean('alerta_menu_sin_confirmar');
        }
        $this->comedores->actualizar($comedor, $datos);

        return back()->with('estado', 'Cambios guardados.');
    }

    public function agregarTurno(TurnoRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);
        $comedor->turnos()->create($request->validated());

        return back()->with('estado', 'Turno agregado.');
    }

    public function actualizarTurno(TurnoRequest $request, Comedor $comedor, Turno $turno): RedirectResponse
    {
        Gate::authorize(Permiso::ConfigurarComedor->value, $comedor);
        $turno->update($request->validated() + ['activo' => $request->boolean('activo')]);

        return back()->with('estado', "Turno {$turno->nombre} actualizado.");
    }
}
