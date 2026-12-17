{{--
    W-06 Stock del comedor (CU-21): lista de productos activos con su saldo
    y un semáforo (verde normal, amarillo bajo el mínimo, rojo sin stock),
    más un reloj si vence dentro de los días de aviso del comedor.
--}}
@extends('layouts.app')

@section('titulo', 'Stock')

@section('contenido')
    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Stock</h1>
        <div class="angosto acciones-titulo">
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.stock.reporte', $comedor) }}">Reporte</a>
            @can('alta_producto', $comedor)
                <a class="boton" style="margin:0" href="{{ route('comedores.stock.create', $comedor) }}">+ Nuevo producto</a>
            @endcan
        </div>
    </div>

    {{--
        Filtros: un formulario GET, así el filtro queda en la dirección y se puede recargar.
        data-busqueda-en-vivo: con JavaScript, la lista se actualiza mientras se
        escribe (public/js/stock.js); sin JavaScript, sigue andando el botón Filtrar.
    --}}
    <form method="GET" action="{{ route('comedores.stock.index', $comedor) }}" class="tarjeta fila" style="margin-top:1rem"
          data-busqueda-en-vivo data-resultados="resultados">
        <div>
            <label for="buscar">Buscar</label>
            <input type="text" id="buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Escribí el comienzo del nombre o la marca" autocomplete="off">
        </div>
        <div>
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <option value="">Todas</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}" @selected(($filtros['categoria'] ?? null) == $categoria->id)>{{ $categoria->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filtro">Mostrar</label>
            <select id="filtro" name="filtro">
                <option value="">Todos</option>
                <option value="stock_bajo" @selected(($filtros['filtro'] ?? null) === 'stock_bajo')>Stock bajo</option>
                <option value="por_vencer" @selected(($filtros['filtro'] ?? null) === 'por_vencer')>Por vencer</option>
            </select>
        </div>
        <div class="angosto"><button type="submit">Filtrar</button></div>
    </form>

    <div class="tarjeta" id="resultados" aria-live="polite">
        @if ($productos->isEmpty())
            <p>No hay productos para mostrar.</p>
        @else
            <table>
                <thead><tr><th></th><th>Producto</th><th>Categoría</th><th>Stock</th><th>Mínimo</th><th>Vence</th></tr></thead>
                <tbody>
                @foreach ($productos as $producto)
                    <tr>
                        <td><span class="semaforo {{ $producto->indicador() }}" title="{{ ['normal' => 'Normal', 'bajo' => 'Bajo el mínimo', 'sin_stock' => 'Sin stock'][$producto->indicador()] }}"></span></td>
                        <td>
                            <a href="{{ route('comedores.stock.show', [$comedor, $producto]) }}"><strong>{{ $producto->nombre }}</strong></a>
                            @if ($producto->marcas()) <br><span class="ayuda">{{ $producto->marcas() }}</span> @endif
                        </td>
                        <td>{{ $producto->categoria->nombre }}</td>
                        <td><strong>{{ $producto->stockParaMostrar() }}</strong></td>
                        <td>{{ \App\Soporte\Cantidad::paraMostrar($producto->stock_minimo) }} {{ $producto->unidad->codigo }}</td>
                        <td>
                            @if ($producto->fecha_vencimiento)
                                {{ $producto->fecha_vencimiento->format('d/m/Y') }}
                                @if ($producto->porVencer()) <span title="Por vencer">⏰</span> @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            {{ $productos->links('parciales.paginado') }}
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/stock.js') }}" defer></script>
@endpush
