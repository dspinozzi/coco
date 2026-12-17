<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Api\V1\ReporteController;
use App\Http\Controllers\Controller;
use App\Http\Requests\MovimientoRequest;
use App\Http\Requests\ProductoRequest;
use App\Http\Requests\ReporteStockRequest;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\ProductoCodigo;
use App\Models\UnidadMedida;
use App\Servicios\ServicioReportes;
use App\Servicios\ServicioStock;
use App\Soporte\Cantidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * W-06 Productos y stock: lista con semáforo, alta, edición, ficha con
 * historial y carga de ingresos, ajustes y mermas (CU-18, CU-20, CU-21).
 * Usa el mismo ServicioStock que la API.
 */
class StockController extends Controller
{
    public function __construct(private ServicioStock $stock) {}

    public function index(Request $request, Comedor $comedor): View
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'categoria' => ['nullable', 'integer'],
            'filtro' => ['nullable', Rule::in(['stock_bajo', 'por_vencer'])],
        ]);

        return view('stock.index', [
            'comedor' => $comedor,
            'productos' => $this->stock->consulta($comedor, $filtros)->paginate(50)->withQueryString(),
            'categorias' => CategoriaProducto::orderBy('nombre')->get(),
            'filtros' => $filtros,
        ]);
    }

    /**
     * W-13 Reporte de stock (CU-30): filtros, tabla y descarga en Excel o
     * CSV (solo STOCK y ADMIN). Usa el mismo ServicioReportes que la API.
     */
    public function reporte(ReporteStockRequest $request, Comedor $comedor): SymfonyResponse
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $reportes = app(ServicioReportes::class);
        $filas = $reportes->stock($comedor, $request->desde(), $request->hasta(), $request->categoria(), $request->filtro());

        $formato = $request->formato('html');
        if ($formato === 'csv' || $formato === 'xlsx') {
            Gate::authorize(Permiso::ExportarStock->value, $comedor);

            return $reportes->planillaStock($filas)
                ->descarga($formato, ReporteController::nombreDeArchivo($comedor, $request->hasta()->toDateString()));
        }

        return response()->view('stock.reporte', [
            'comedor' => $comedor,
            'filas' => $filas,
            'categorias' => CategoriaProducto::orderBy('nombre')->get(),
            'desde' => $request->desde(),
            'hasta' => $request->hasta(),
            'categoria' => $request->categoria(),
            'filtro' => $request->filtro(),
        ]);
    }

    /**
     * Sugerencias para el alta: mientras se escribe el nombre, muestra los
     * productos del comedor que ya empiezan así (por nombre o marca), para no
     * cargar dos veces el mismo (el producto es genérico: otra marca del
     * mismo arroz no es un producto nuevo). Responde JSON porque lo pide el JavaScript
     * de la página (public/js/stock.js), con la sesión de la web.
     */
    public function sugerencias(Request $request, Comedor $comedor): JsonResponse
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);
        $buscar = $request->validate(['buscar' => ['nullable', 'string', 'max:120']])['buscar'] ?? '';

        if (trim($buscar) === '') {
            return response()->json([]);
        }

        $productos = $this->stock->consulta($comedor, ['buscar' => $buscar])->limit(8)->get();

        // id y unidad los usa el buscador de ingredientes de las recetas (W-07).
        return response()->json($productos->map(fn (Producto $p) => [
            'id' => $p->id,
            'unidad' => $p->unidad->codigo,
            'nombre' => $p->nombre,
            'marcas' => $p->marcas() ?: null,
            'stock' => $p->stockParaMostrar(),
            'url' => route('comedores.stock.show', [$comedor, $p]),
        ]));
    }

    public function create(Comedor $comedor): View
    {
        Gate::authorize(Permiso::AltaProducto->value, $comedor);

        return view('stock.formulario', $this->datosFormulario($comedor, new Producto));
    }

    public function store(ProductoRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::AltaProducto->value, $comedor);
        if (Cantidad::aMilesimas($request->validated('stock_inicial')) > 0) {
            Gate::authorize(Permiso::RegistrarMovimientos->value, $comedor);
        }
        $producto = $this->stock->crearProducto($comedor, $request->user(), $request->validated());

        return redirect()->route('comedores.stock.show', [$comedor, $producto])
            ->with('estado', "Se creó {$producto->nombre}.");
    }

    /** Ficha del producto: datos, carga de movimientos e historial. */
    public function show(Comedor $comedor, Producto $producto): View
    {
        Gate::authorize(Permiso::VerStock->value, $comedor);

        return view('stock.producto', [
            'comedor' => $comedor,
            'producto' => $producto->load(['categoria', 'unidad', 'comedor', 'codigos']),
            'similares' => $this->paraUnir($comedor, $producto),
            'movimientos' => $producto->movimientos()->with('usuario')->latest('created_at')->latest('id')->paginate(30),
            'tipos' => TipoMovimiento::manuales(),
        ]);
    }

    public function edit(Comedor $comedor, Producto $producto): View
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);

        return view('stock.formulario', $this->datosFormulario($comedor, $producto));
    }

    public function update(ProductoRequest $request, Comedor $comedor, Producto $producto): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        $this->stock->actualizarProducto($producto, $request->validated());

        return redirect()->route('comedores.stock.show', [$comedor, $producto])->with('estado', 'Cambios guardados.');
    }

    public function destroy(Comedor $comedor, Producto $producto): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        $this->stock->darDeBaja($producto);

        return redirect()->route('comedores.stock.index', $comedor)
            ->with('estado', "{$producto->nombre} se dio de baja. Su historial se conserva.");
    }

    public function registrarMovimiento(MovimientoRequest $request, Comedor $comedor, Producto $producto): RedirectResponse
    {
        Gate::authorize(Permiso::RegistrarMovimientos->value, $comedor);
        $this->stock->registrarMovimiento($producto, $request->user(), $request->tipo(), $request->validated());

        return back()->with('estado', "Stock de {$producto->nombre}: {$producto->refresh()->load('unidad')->stockParaMostrar()}.");
    }

    /**
     * Opciones de "Unir con otro producto": los activos con la misma unidad,
     * primero los de nombre parecido (lo más probable es que el duplicado
     * de "Arroz largo fino" se llame "Arroz…").
     */
    private function paraUnir(Comedor $comedor, Producto $producto)
    {
        $todos = $comedor->productos()->activos()->whereKeyNot($producto->id)
            ->where('unidad_medida_id', $producto->unidad_medida_id)->with('unidad')->orderBy('nombre')->get();
        $parecidos = $this->stock->parecidos($comedor, $producto->nombre, 50)->pluck('id');

        return $todos->sortBy(fn (Producto $p) => [$parecidos->search($p->id) === false ? 1 : 0, (int) $parecidos->search($p->id)])->values();
    }

    /** Agregar un código de barras (otra marca) desde la ficha. */
    public function agregarCodigo(Request $request, Comedor $comedor, Producto $producto): RedirectResponse
    {
        Gate::authorize(Permiso::AltaProducto->value, $comedor);
        $datos = $request->validate([
            'codigo_barras' => ['required', 'regex:/^[0-9]{8,14}$/'],
            'marca_codigo' => ['nullable', 'string', 'max:80'],
        ], ['codigo_barras.regex' => 'El código tiene que tener entre 8 y 14 números.']);
        $this->stock->asociarCodigo($producto, $datos['codigo_barras'], $datos['marca_codigo'] ?? null, null);

        return back()->with('estado', 'Se agregó el código.');
    }

    public function quitarCodigo(Comedor $comedor, Producto $producto, ProductoCodigo $codigo): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarProductos->value, $comedor);
        abort_if($codigo->producto_id !== $producto->id, 404);
        $this->stock->quitarCodigo($codigo);

        return back()->with('estado', "Se quitó el código {$codigo->codigo_barras}.");
    }

    /** Unir un duplicado con otro producto (solo ADMIN). Lleva a la ficha del que queda. */
    public function unir(Request $request, Comedor $comedor, Producto $producto): RedirectResponse
    {
        Gate::authorize(Permiso::UnirProductos->value, $comedor);
        $destino = $comedor->productos()->findOrFail($request->validate(['destino_id' => ['required', 'integer']])['destino_id']);
        $this->stock->unirProductos($producto, $destino, $request->user());

        return redirect()->route('comedores.stock.show', [$comedor, $destino])
            ->with('estado', "{$producto->nombre} se unió con {$destino->nombre}.");
    }

    private function datosFormulario(Comedor $comedor, Producto $producto): array
    {
        return [
            'comedor' => $comedor,
            'producto' => $producto,
            'categorias' => CategoriaProducto::orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('id')->get(),
            // La unidad se bloquea si ya hay movimientos (CU-18 FA1).
            'unidadBloqueada' => $producto->exists && $producto->movimientos()->exists(),
        ];
    }
}
