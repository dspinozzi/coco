<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\EstadoMenu;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProgramacionRequest;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Servicios\ServicioProgramacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menús en la web:
 *  - W-09 Calendario del mes (CU-22) y detalle de un día (CU-02 FA2);
 *  - W-08 Programar con vista previa (CU-02);
 *  - W-10 Quitar un menú de varios días, con deshacer (CU-02 FA5, RN-13).
 * Usa el mismo ServicioProgramacion que la API.
 */
class MenuController extends Controller
{
    public function __construct(private ServicioProgramacion $programacion) {}

    /** W-09: calendario del mes, de lunes a domingo. */
    public function calendario(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);
        $filtros = $request->validate([
            'mes' => ['nullable', 'date_format:Y-m'],
            'turno' => ['nullable', 'integer'],
        ]);

        $mes = Carbon::createFromFormat('Y-m-d', ($filtros['mes'] ?? today()->format('Y-m')).'-01')->startOfDay();
        // La grilla arranca el lunes anterior al día 1 y termina el domingo posterior al último día.
        $inicio = $mes->copy()->startOfWeek(Carbon::MONDAY);
        $fin = $mes->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay();

        $menus = $comedor->menus()->vigentes()->with(['turno', 'receta'])
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->when($filtros['turno'] ?? null, fn ($q, $t) => $q->where('turno_id', $t))
            ->get()
            ->sortBy(fn ($m) => $m->turno->orden)
            ->groupBy(fn ($m) => $m->fecha->toDateString());

        return view('menus.calendario', [
            'comedor' => $comedor,
            'mes' => $mes,
            'inicio' => $inicio,
            'fin' => $fin,
            'menus' => $menus,
            'turnos' => $comedor->turnos()->orderBy('orden')->get(),
            'turnoElegido' => $filtros['turno'] ?? null,
        ]);
    }

    /**
     * W-08: formulario único. Con "Ver vista previa" muestra las fechas, los
     * choques y la mercadería necesaria SIN guardar; recién con "Programar"
     * se guarda. Un mismo POST hace las dos cosas según el botón tocado.
     */
    public function formulario(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $fecha = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d']])['fecha'] ?? null;

        return view('menus.programar', $this->datosProgramar($comedor) + [
            'valores' => ['fecha_desde' => $fecha, 'fecha_hasta' => $fecha],
            'simulacion' => null,
        ]);
    }

    public function programar(ProgramacionRequest $request, Comedor $comedor): View|RedirectResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $datos = $request->validated();

        if ($request->input('accion') !== 'guardar') {
            return view('menus.programar', $this->datosProgramar($comedor) + [
                'valores' => $datos,
                'simulacion' => $this->programacion->simular($comedor, $datos),
            ]);
        }

        $resultado = $this->programacion->programar($comedor, $request->user(), $datos, $datos['si_hay_choque'] ?? null);
        $mensaje = "Se programaron {$resultado['dias_generados']} días.";
        if ($resultado['reemplazados'] > 0) {
            $mensaje .= " Se reemplazaron {$resultado['reemplazados']}.";
        }
        if ($resultado['salteados'] > 0) {
            $mensaje .= " Se saltearon {$resultado['salteados']} que ya tenían menú.";
        }

        return redirect()->route('comedores.menus.calendario', [$comedor, 'mes' => substr($datos['fecha_desde'], 0, 7)])
            ->with('estado', $mensaje);
    }

    /** Detalle de un menú: datos, y si se puede, cambiar receta/porciones o quitarlo. */
    public function show(Comedor $comedor, MenuProgramado $menu): View
    {
        Gate::authorize(Permiso::VerMenus->value, $comedor);

        return view('menus.menu', [
            'comedor' => $comedor,
            'menu' => $menu->load(['turno', 'receta', 'programacion']),
            'recetas' => $comedor->recetas()->activas()->orderBy('nombre')->get(),
            'modificable' => $menu->estado === EstadoMenu::Programado && $menu->fecha->gte(today()),
        ]);
    }

    public function update(Request $request, Comedor $comedor, MenuProgramado $menu): RedirectResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $datos = $request->validate([
            'receta_id' => ['required', 'integer'],
            'porciones_estimadas' => ['required', 'integer', 'min:1', 'max:5000'],
        ]);
        $this->programacion->modificarMenu($menu, $datos);

        return redirect()->route('comedores.menus.show', [$comedor, $menu])->with('estado', 'Cambios guardados.');
    }

    /** W-10 paso 2 y 3: elegir el alcance y ver la lista de fechas. */
    public function confirmarQuitar(Request $request, Comedor $comedor, MenuProgramado $menu): View
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $alcance = $request->validate([
            'alcance' => ['nullable', Rule::in(['solo_este', 'toda_la_carga', 'receta_y_turno_futuros'])],
        ])['alcance'] ?? 'solo_este';

        return view('menus.quitar', [
            'comedor' => $comedor,
            'menu' => $menu->load(['turno', 'receta']),
            'alcance' => $alcance,
            'vista' => $this->programacion->vistaPrevia($menu, $alcance),
        ]);
    }

    /** W-10 pasos 4 y 5: quitar con la cantidad escrita; ofrece "Deshacer". */
    public function quitar(Request $request, Comedor $comedor, MenuProgramado $menu): RedirectResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $datos = $request->validate([
            'alcance' => ['required', Rule::in(['solo_este', 'toda_la_carga', 'receta_y_turno_futuros'])],
            'cantidad_confirmada' => ['required', 'integer', 'min:1'],
        ]);

        $resultado = $this->programacion->cancelar($menu, $request->user(), $datos['alcance'], (int) $datos['cantidad_confirmada']);

        return redirect()->route('comedores.menus.calendario', [$comedor, 'mes' => $menu->fecha->format('Y-m')])
            ->with('estado', $resultado['cantidad'] === 1 ? 'Se quitó 1 menú.' : "Se quitaron {$resultado['cantidad']} menús.")
            ->with('lote_deshacer', $resultado['lote']);
    }

    /** W-10 paso 6: "Deshacer". */
    public function deshacer(Comedor $comedor, string $lote): RedirectResponse
    {
        Gate::authorize(Permiso::ProgramarMenus->value, $comedor);
        $resultado = $this->programacion->deshacer($comedor, $lote);

        $mensaje = "Se volvieron a programar {$resultado['restaurados']} menús.";
        if ($resultado['no_restaurados'] !== []) {
            $fechas = collect($resultado['no_restaurados'])->map(fn ($f) => Carbon::parse($f)->format('d/m'))->implode(', ');
            $mensaje .= " No se pudieron restaurar ({$fechas}) porque ya tienen otro menú o ya pasaron.";
        }

        return redirect()->route('comedores.menus.calendario', $comedor)->with('estado', $mensaje);
    }

    private function datosProgramar(Comedor $comedor): array
    {
        return [
            'comedor' => $comedor,
            'recetas' => $comedor->recetas()->activas()->orderBy('nombre')->get(),
            'turnos' => $comedor->turnos()->where('activo', true)->orderBy('orden')->get(),
            'dias' => ['lun' => 'Lun', 'mar' => 'Mar', 'mie' => 'Mié', 'jue' => 'Jue', 'vie' => 'Vie', 'sab' => 'Sáb', 'dom' => 'Dom'],
        ];
    }
}
