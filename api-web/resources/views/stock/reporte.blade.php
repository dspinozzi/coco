{{--
    W-13 Reporte de stock (CU-30). Arriba los filtros (período de los
    movimientos, categoría, solo stock bajo o por vencer); abajo una fila por
    producto con la foto de hoy y lo que pasó en el período. Descargar en
    Excel o CSV solo lo ven STOCK y ADMIN (los mismos filtros viajan en el link).
--}}
@extends('layouts.app')

@section('titulo', 'Reporte de stock')

@section('contenido')
    @php($cantidad = fn (int $milesimas) => \App\Soporte\Cantidad::paraMostrar($milesimas))
    @php($consulta = array_filter(['desde' => $desde->toDateString(), 'hasta' => $hasta->toDateString(), 'categoria' => $categoria, 'filtro' => $filtro]))

    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Reporte de stock</h1>
        @can('exportar_stock', $comedor)
            <div class="angosto acciones-titulo">
                <a class="boton" style="margin:0" href="{{ route('comedores.stock.reporte', [$comedor] + $consulta + ['formato' => 'xlsx']) }}">Descargar Excel</a>
                <a class="boton secundario" style="margin:0" href="{{ route('comedores.stock.reporte', [$comedor] + $consulta + ['formato' => 'csv']) }}">CSV</a>
            </div>
        @endcan
    </div>

    <form method="GET" action="{{ route('comedores.stock.reporte', $comedor) }}" class="tarjeta fila" style="margin-top:1rem">
        <div>
            <label for="desde">Movimientos desde</label>
            <input type="date" id="desde" name="desde" value="{{ $desde->toDateString() }}">
        </div>
        <div>
            <label for="hasta">Hasta</label>
            <input type="date" id="hasta" name="hasta" value="{{ $hasta->toDateString() }}">
            @include('parciales.error', ['campo' => 'hasta'])
        </div>
        <div>
            <label for="categoria">Categoría</label>
            <select id="categoria" name="categoria">
                <option value="">Todas</option>
                @foreach ($categorias as $c)
                    <option value="{{ $c->id }}" @selected($categoria == $c->id)>{{ $c->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filtro">Mostrar</label>
            <select id="filtro" name="filtro">
                <option value="">Todos</option>
                <option value="stock_bajo" @selected($filtro === 'stock_bajo')>Stock bajo</option>
                <option value="por_vencer" @selected($filtro === 'por_vencer')>Por vencer</option>
            </select>
        </div>
        <div class="angosto"><button type="submit">Ver</button></div>
    </form>

    <div class="tarjeta">
        <p class="ayuda" style="margin-top:0">
            Stock y vencimiento: como están hoy. Ingresos, consumos y ajustes: del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}.
        </p>
        @if ($filas->isEmpty())
            <p>No hay productos para mostrar.</p>
        @else
            <div class="tabla-ancha">
                <table class="reporte">
                    <thead>
                        <tr>
                            <th></th><th>Producto</th><th>Stock</th><th>Mínimo</th><th>Vence</th>
                            <th>Compras</th><th>Donaciones</th><th>Consumos</th><th>Ajustes y mermas</th><th>Sin stock</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($filas as $fila)
                        @php($p = $fila['producto'])
                        <tr>
                            <td><span class="semaforo {{ $fila['estado'] }}" title="{{ \App\Servicios\ServicioReportes::nombreDeEstado($fila['estado']) }}"></span></td>
                            <td><a href="{{ route('comedores.stock.show', [$comedor, $p]) }}"><strong>{{ $p->nombre }}</strong></a><br><span class="ayuda">{{ $p->categoria->nombre }}</span></td>
                            <td><strong>{{ $cantidad($fila['stock_actual']) }} {{ $p->unidad->codigo }}</strong></td>
                            <td>{{ $cantidad($fila['stock_minimo']) }}</td>
                            <td>{{ $p->fecha_vencimiento?->format('d/m/Y') }}</td>
                            <td>{{ $cantidad($fila['ingresos_compra']) }}</td>
                            <td>{{ $cantidad($fila['ingresos_donacion']) }}</td>
                            <td>{{ $cantidad($fila['consumos']) }}</td>
                            <td>{{ $cantidad($fila['ajustes_y_mermas']) }}</td>
                            <td @class(['alerta-texto' => $fila['diferencias_sin_stock'] > 0])>{{ $cantidad($fila['diferencias_sin_stock']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="ayuda">"Sin stock" es lo que se cocinó de más cuando el sistema no tenía stock de ese producto: conviene revisar si faltó cargar una compra o una donación.</p>
        @endif
    </div>
@endsection
