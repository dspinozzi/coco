<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\TipoGasto;
use App\Http\Controllers\Api\V1\GastoController as GastoApi;
use App\Http\Controllers\Controller;
use App\Http\Requests\CategoriaGastoRequest;
use App\Http\Requests\GastoRequest;
use App\Models\CategoriaGasto;
use App\Models\Comedor;
use App\Models\Gasto;
use App\Servicios\ServicioGastos;
use App\Soporte\Dinero;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gastos en la web (W-12 y W-13; CU-27 a CU-29). Mismo ServicioGastos que la API.
 *
 * El mes se elige con ?mes=AAAA-MM y flechas a los meses anterior y siguiente.
 */
class GastoController extends Controller
{
    public function __construct(private ServicioGastos $gastos) {}

    /** CU-29: el mes con dos totales grandes, lo gastado por categoría y la lista. */
    public function index(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $mes = $this->mes($request);

        return view('gastos.index', [
            'comedor' => $comedor,
            'mes' => $mes,
            'resumen' => $this->gastos->resumen($comedor, $mes->year, $mes->month),
            'registros' => $this->gastos->delMes($comedor, $mes->year, $mes->month),
            'esAdmin' => Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor),
            'esMesActual' => $mes->isSameMonth(today()),
        ]);
    }

    /** CU-27: formulario de gasto o de donación (?tipo=donacion). */
    public function create(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $tipo = $request->query('tipo') === 'donacion' ? TipoGasto::Donacion : TipoGasto::Gasto;

        return $this->formulario($comedor, new Gasto(['tipo' => $tipo, 'fecha' => today()]));
    }

    public function store(GastoRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $gasto = $this->gastos->registrar($comedor, $request->user(), $request->datos(), $request->file('foto_comprobante'));

        // Paso 3: "Gasto guardado. Este mes llevan gastados $ …".
        $total = Dinero::paraMostrar($this->gastos->gastadoEnElMesDe($comedor, $gasto->fecha));
        $mensaje = $gasto->tipo === TipoGasto::Gasto
            ? "Gasto guardado. En {$this->nombreMes($gasto->fecha)} llevan gastados {$total}."
            : 'Donación guardada. Gracias a '.($gasto->donante ?? 'quien donó').'.';

        return redirect()->route('comedores.gastos.index', [$comedor, 'mes' => $gasto->fecha->format('Y-m')])->with('estado', $mensaje);
    }

    public function edit(Request $request, Comedor $comedor, Gasto $gasto): View|RedirectResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        if (! $this->gastos->esEditable($gasto, $request->user(), Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor))) {
            return redirect()->route('comedores.gastos.index', [$comedor, 'mes' => $gasto->fecha->format('Y-m')])
                ->withErrors(['general' => 'Ese registro ya no se puede corregir: solo se corrigen los de hasta un mes atrás, y los cargó otra persona solo los corrige el Administrador.']);
        }

        return $this->formulario($comedor, $gasto);
    }

    public function update(GastoRequest $request, Comedor $comedor, Gasto $gasto): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $gasto = $this->gastos->actualizar($gasto, $request->user(), Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor),
            $request->datos(), $request->file('foto_comprobante'));

        return redirect()->route('comedores.gastos.index', [$comedor, 'mes' => $gasto->fecha->format('Y-m')])->with('estado', 'Cambios guardados.');
    }

    public function destroy(Request $request, Comedor $comedor, Gasto $gasto): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $mes = $gasto->fecha->format('Y-m');
        $this->gastos->borrar($gasto, $request->user(), Gate::allows(Permiso::CorregirGastosAjenos->value, $comedor));

        return redirect()->route('comedores.gastos.index', [$comedor, 'mes' => $mes])->with('estado', 'Registro borrado.');
    }

    /** La foto del ticket (SEG-13): misma regla que la API. */
    public function comprobante(Comedor $comedor, Gasto $gasto): StreamedResponse
    {
        return app(GastoApi::class)->comprobante($comedor, $gasto);
    }

    /** CU-29 FA1: descargar el mes en Excel (XLSX) o CSV. */
    public function exportar(Request $request, Comedor $comedor): Response
    {
        Gate::authorize(Permiso::GestionarGastos->value, $comedor);
        $mes = $this->mes($request);

        $formato = $request->query('formato') === 'xlsx' ? 'xlsx' : 'csv';

        return app(GastoApi::class)->descarga($comedor, $mes->year, $mes->month, $formato);
    }

    // ------------------------------------------------------------------ CU-28 Categorías

    public function categorias(Comedor $comedor): View
    {
        Gate::authorize(Permiso::EditarCategoriasGasto->value, $comedor);

        return view('gastos.categorias', ['comedor' => $comedor, 'categorias' => $comedor->categoriasGasto]);
    }

    public function crearCategoria(CategoriaGastoRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::EditarCategoriasGasto->value, $comedor);
        $this->gastos->crearCategoria($comedor, $request->validated('nombre'));

        return back()->with('estado', 'Categorías actualizadas.');
    }

    /** Renombrar y activar/desactivar en el mismo formulario (una fila por categoría). */
    public function actualizarCategoria(Request $request, Comedor $comedor, CategoriaGasto $categoria): RedirectResponse
    {
        Gate::authorize(Permiso::EditarCategoriasGasto->value, $comedor);
        $datos = $request->validate(['nombre' => ['required', 'string', 'max:50']]);
        $this->gastos->actualizarCategoria($categoria, ['nombre' => $datos['nombre'], 'activo' => $request->boolean('activo')]);

        return back()->with('estado', 'Categorías actualizadas.');
    }

    // ------------------------------------------------------------------

    private function formulario(Comedor $comedor, Gasto $gasto): View
    {
        // Activas, más la del gasto si después la desactivaron.
        $categorias = $comedor->categoriasGasto->filter(fn ($c) => $c->activo || $c->id === $gasto->categoria_gasto_id);

        return view('gastos.formulario', [
            'comedor' => $comedor,
            'gasto' => $gasto,
            'categorias' => $categorias,
            'desde' => $this->gastos->primerDiaAbierto(),
        ]);
    }

    /** ?mes=AAAA-MM (por defecto, el actual). */
    private function mes(Request $request): Carbon
    {
        $mes = $request->validate(['mes' => ['nullable', 'date_format:Y-m']])['mes'] ?? null;

        return $mes ? Carbon::createFromFormat('Y-m-d', "{$mes}-01")->startOfDay() : today()->startOfMonth();
    }

    private function nombreMes(Carbon $fecha): string
    {
        return $fecha->locale('es')->translatedFormat('F');
    }
}
