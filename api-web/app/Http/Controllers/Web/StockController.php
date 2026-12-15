<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\TipoMovimiento;
use App\Http\Controllers\Controller;
use App\Http\Requests\MovimientoRequest;
use App\Http\Requests\ProductoRequest;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Servicios\ServicioStock;
use App\Soporte\Cantidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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
            'producto' => $producto->load(['categoria', 'unidad', 'comedor']),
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
