<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\CodigoRol;
use App\Http\Controllers\Controller;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\Notificacion;
use App\Servicios\ServicioAvisos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * W-14 Avisos (CU-23 bandeja y CU-24 aviso manual) y W-15 Mis avisos
 * (CU-25, preferencias). Usa el mismo ServicioAvisos que la API.
 */
class AvisoController extends Controller
{
    public function __construct(private ServicioAvisos $avisos) {}

    /** W-14: la bandeja, primero los no leídos. */
    public function index(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);

        return view('avisos.index', [
            'comedor' => $comedor,
            'avisos' => $this->avisos->bandeja($comedor, $request->user())->paginate(20, ['*'], 'pagina'),
            'noLeidos' => $this->avisos->noLeidos($comedor, $request->user()),
        ]);
    }

    /**
     * Abrir un aviso: lo marca como leído y lleva a lo que se refiere
     * (CU-23 paso 3): el producto, el menú para confirmar o la bandeja.
     */
    public function abrir(Request $request, Comedor $comedor, Notificacion $aviso): RedirectResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->avisos->marcarLeido($comedor, $request->user(), $aviso);

        $aviso->load('comedor');
        if ($aviso->producto_id && $request->user()->can(Permiso::VerStock->value, $comedor)) {
            return redirect()->route('comedores.stock.show', [$comedor, $aviso->producto_id]);
        }
        if ($aviso->menu_programado_id) {
            // El día del menú en la pantalla Hoy, donde están "Cocinar" y "No se cocina" (CU-04 FA4 y FA5).
            $fecha = MenuProgramado::find($aviso->menu_programado_id)?->fecha;

            return redirect()->route('comedores.cocina.hoy', ['comedor' => $comedor, 'fecha' => $fecha?->toDateString()]);
        }

        return redirect()->route('comedores.avisos.index', $comedor);
    }

    public function leerTodos(Request $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $this->avisos->marcarLeido($comedor, $request->user());

        return back()->with('estado', 'Todos los avisos quedaron como leídos.');
    }

    /** CU-24: formulario de aviso manual. */
    public function create(Comedor $comedor): View
    {
        Gate::authorize(Permiso::EnviarAvisos->value, $comedor);

        return view('avisos.nuevo', [
            'comedor' => $comedor,
            'roles' => CodigoRol::cases(),
            'miembros' => $comedor->membresiasActivas()->with('usuario')->get()
                ->map(fn ($m) => $m->usuario)->sortBy('nombre'),
        ]);
    }

    public function store(Request $request, Comedor $comedor): RedirectResponse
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
        [, $cantidad] = $this->avisos->enviarManual($comedor, $request->user(),
            $datos['titulo'], $datos['mensaje'], $datos['roles'] ?? [], $datos['usuarios'] ?? []);

        return redirect()->route('comedores.avisos.index', $comedor)
            ->with('estado', "Aviso enviado a {$cantidad} ".($cantidad === 1 ? 'persona.' : 'personas.'));
    }

    /** W-15 Mis avisos: interruptores por tipo de aviso (CU-25). */
    public function preferencias(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);

        return view('avisos.preferencias', [
            'comedor' => $comedor,
            'preferencias' => $this->avisos->preferencias($request->user()->membresiaEn($comedor)),
        ]);
    }

    public function guardarPreferencias(Request $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::VerAvisos->value, $comedor);
        $membresia = $request->user()->membresiaEn($comedor);
        $prendidos = (array) $request->input('activos', []);
        $valores = [];
        foreach ($this->avisos->preferencias($membresia) as $preferencia) {
            // Una casilla destildada no viaja en el formulario: por eso se recorre la lista completa.
            $valores[$preferencia['tipo']] = in_array($preferencia['tipo'], $prendidos, true);
        }
        $this->avisos->guardarPreferencias($membresia, $valores);

        return back()->with('estado', 'Cambios guardados.');
    }
}
