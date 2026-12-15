{{--
    W-06 Ficha de un producto (CU-21) con la carga de movimientos (CU-20):
      - Ingreso: compra o donación, con vencimiento opcional (RN-19).
      - Ajuste: se escribe lo que se CONTÓ; el sistema calcula la diferencia.
      - Merma: lo que se perdió (vencido, roto…), con el motivo.
    Abajo, el historial del más nuevo al más viejo. Los movimientos no se
    editan ni se borran: un error se corrige con un ajuste (RN-18).
--}}
@extends('layouts.app')

@section('titulo', $producto->nombre)

@section('contenido')
    @php($codigo = $producto->unidad->codigo)

    <div class="fila" style="align-items:center">
        <div>
            <h1 style="margin:0">
                <span class="semaforo {{ $producto->indicador() }}"></span>
                {{ $producto->nombre }}
                @unless ($producto->activo) <span class="etiqueta">Dado de baja</span> @endunless
            </h1>
            <p class="ayuda" style="margin:.25rem 0 0">
                {{ $producto->marca ? $producto->marca.' · ' : '' }}{{ $producto->categoria->nombre }}
                {{ $producto->codigo_barras ? ' · Código '.$producto->codigo_barras : '' }}
            </p>
        </div>
        @can('gestionar_productos', $comedor)
            @if ($producto->activo)
                <div class="angosto"><a class="boton secundario" style="margin:0" href="{{ route('comedores.stock.edit', [$comedor, $producto]) }}">Editar</a></div>
            @endif
        @endcan
    </div>

    <div class="columnas" style="margin-top:1rem">
        <div class="tarjeta">
            <div class="ayuda">Stock actual</div>
            <div style="font-size:2.2rem;font-weight:700">{{ $producto->stockParaMostrar() }}</div>
            <div class="ayuda">Mínimo: {{ \App\Soporte\Cantidad::paraMostrar($producto->stock_minimo) }} {{ $codigo }}</div>
            @if ($producto->fecha_vencimiento)
                <div @class(['ayuda', 'texto-alerta' => $producto->porVencer()])>
                    Vence el {{ $producto->fecha_vencimiento->format('d/m/Y') }} @if ($producto->porVencer()) ⏰ @endif
                </div>
            @endif
        </div>

        @can('registrar_movimientos', $comedor)
            @if ($producto->activo)
                <div class="tarjeta">
                    <h2 style="margin-top:0">Registrar movimiento</h2>
                    <form method="POST" action="{{ route('comedores.stock.movimientos.store', [$comedor, $producto]) }}">
                        @csrf
                        <label for="tipo">¿Qué pasó?</label>
                        <select id="tipo" name="tipo" required>
                            <option value="compra" @selected(old('tipo') === 'compra')>Entró: compra</option>
                            <option value="donacion" @selected(old('tipo') === 'donacion')>Entró: donación</option>
                            <option value="merma" @selected(old('tipo') === 'merma')>Se perdió (merma)</option>
                            <option value="ajuste" @selected(old('tipo') === 'ajuste')>Conté el stock (ajuste)</option>
                        </select>

                        <div class="fila">
                            <div>
                                <label for="cantidad">Cantidad ({{ $codigo }})</label>
                                <input type="number" id="cantidad" name="cantidad" min="0" step="0.001" value="{{ old('cantidad') }}">
                                <div class="ayuda">Para ingresos y mermas.</div>
                                @include('parciales.error', ['campo' => 'cantidad'])
                            </div>
                            <div>
                                <label for="cantidad_contada">Cantidad contada ({{ $codigo }})</label>
                                <input type="number" id="cantidad_contada" name="cantidad_contada" min="0" step="0.001" value="{{ old('cantidad_contada') }}">
                                <div class="ayuda">Solo para ajustes: lo que hay de verdad.</div>
                                @include('parciales.error', ['campo' => 'cantidad_contada'])
                            </div>
                        </div>

                        <label for="fecha_vencimiento">Vencimiento (opcional, solo ingresos)</label>
                        <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" value="{{ old('fecha_vencimiento') }}" style="max-width:14rem">

                        <label for="observacion">Observación</label>
                        <input type="text" id="observacion" name="observacion" value="{{ old('observacion') }}" maxlength="255"
                               placeholder="Donación de la parroquia · Vencido · Conteo mensual">
                        <div class="ayuda">Obligatoria en mermas y ajustes.</div>
                        @include('parciales.error', ['campo' => 'observacion'])

                        <button type="submit">Guardar movimiento</button>
                    </form>
                </div>
            @endif
        @endcan
    </div>

    <div class="tarjeta">
        <h2 style="margin-top:0">Historial</h2>
        @if ($movimientos->isEmpty())
            <p class="ayuda">Todavía no tiene movimientos.</p>
        @else
            <table>
                <thead><tr><th>Fecha</th><th>Movimiento</th><th>Cantidad</th><th>Saldo</th><th>Quién</th><th>Observación</th></tr></thead>
                <tbody>
                @foreach ($movimientos as $movimiento)
                    @php($cantidad = \App\Soporte\Cantidad::paraMostrar($movimiento->cantidad))
                    <tr>
                        <td>{{ $movimiento->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $movimiento->tipo->nombre() }}</td>
                        <td @class(['entra' => ! str_starts_with($cantidad, '-'), 'sale' => str_starts_with($cantidad, '-')])>
                            {{ str_starts_with($cantidad, '-') ? $cantidad : '+'.$cantidad }} {{ $codigo }}
                        </td>
                        <td>{{ \App\Soporte\Cantidad::paraMostrar($movimiento->saldo_resultante) }} {{ $codigo }}</td>
                        <td>{{ $movimiento->usuario->nombreCompleto() }}</td>
                        <td>
                            {{ $movimiento->observacion }}
                            @if ($movimiento->fecha_vencimiento)
                                <span class="ayuda">(vence {{ $movimiento->fecha_vencimiento->format('d/m/Y') }})</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            {{ $movimientos->links('parciales.paginado') }}
        @endif
    </div>

    @can('gestionar_productos', $comedor)
        @if ($producto->activo)
            <form method="POST" action="{{ route('comedores.stock.destroy', [$comedor, $producto]) }}"
                  onsubmit="return confirm('¿Dar de baja {{ $producto->nombre }}? Deja de ofrecerse, pero su historial se conserva.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="peligro">Dar de baja el producto</button>
            </form>
        @endif
    @endcan
@endsection
