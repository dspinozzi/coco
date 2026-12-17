{{--
    W-06 Ficha de un producto (CU-21) con la carga de movimientos (CU-20):
      - Ingreso: compra o donación, con vencimiento opcional (RN-19).
      - Ajuste: se escribe lo que se CONTÓ; el sistema calcula la diferencia.
      - Merma: lo que se perdió (vencido, roto…), con el motivo.
    Abajo, el historial del más nuevo al más viejo. Los movimientos no se
    editan ni se borran: un error se corrige con un ajuste (RN-18).
    Además: los códigos de barras (marcas) del producto, agregar o quitar
    uno, y "Unir con otro producto" para los duplicados (solo ADMIN).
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
                {{ $producto->categoria->nombre }}{{ $producto->marcas() ? ' · '.$producto->marcas() : '' }}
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

                        <div class="fila">
                            <div>
                                <label for="fecha_vencimiento">Vencimiento (opcional, solo ingresos)</label>
                                <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" value="{{ old('fecha_vencimiento') }}">
                            </div>
                            <div>
                                <label for="marca_ingreso">Marca (opcional, solo ingresos)</label>
                                <input type="text" id="marca_ingreso" name="marca" value="{{ old('marca') }}" maxlength="80" list="marcas-conocidas">
                                <datalist id="marcas-conocidas">
                                    @foreach ($producto->codigos->pluck('marca')->filter()->unique() as $marca)
                                        <option value="{{ $marca }}">
                                    @endforeach
                                </datalist>
                            </div>
                        </div>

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
                            @if ($movimiento->marca) <span class="etiqueta">{{ $movimiento->marca }}</span> @endif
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

    <div class="columnas">
        <div class="tarjeta">
            <h2 style="margin-top:0">Marcas y códigos de barras</h2>
            <p class="ayuda">Cada código es una marca o presentación de este mismo producto. Al escanearlo, CoCo abre este producto.</p>
            @forelse ($producto->codigos as $codigoBarras)
                <div class="fila" style="align-items:center;border-bottom:1px solid var(--borde);padding:.35rem 0">
                    <div>
                        <strong>{{ $codigoBarras->marca ?? 'Sin marca' }}</strong>
                        <span class="ayuda">· {{ $codigoBarras->codigo_barras }}{{ $codigoBarras->descripcion ? ' · '.$codigoBarras->descripcion : '' }}</span>
                    </div>
                    @can('gestionar_productos', $comedor)
                        <form method="POST" action="{{ route('comedores.stock.codigos.destroy', [$comedor, $producto, $codigoBarras]) }}" class="angosto"
                              onsubmit="return confirm('¿Quitar el código {{ $codigoBarras->codigo_barras }}? El stock no cambia.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="enlace">Quitar</button>
                        </form>
                    @endcan
                </div>
            @empty
                <p class="ayuda">Todavía no tiene códigos de barras.</p>
            @endforelse

            @can('alta_producto', $comedor)
                @if ($producto->activo)
                    <form method="POST" action="{{ route('comedores.stock.codigos.store', [$comedor, $producto]) }}">
                        @csrf
                        <div class="fila">
                            <div>
                                <label for="nuevo_codigo">Agregar código</label>
                                <input type="text" id="nuevo_codigo" name="codigo_barras" value="{{ old('codigo_barras') }}" inputmode="numeric" maxlength="14" required>
                                @include('parciales.error', ['campo' => 'codigo_barras'])
                            </div>
                            <div>
                                <label for="nueva_marca">Marca (opcional)</label>
                                <input type="text" id="nueva_marca" name="marca_codigo" value="{{ old('marca_codigo') }}" maxlength="80">
                            </div>
                        </div>
                        <button type="submit" class="secundario">Agregar código</button>
                    </form>
                @endif
            @endcan
        </div>

        @can('unir_productos', $comedor)
            @if ($producto->activo && $similares->isNotEmpty())
                <div class="tarjeta">
                    <h2 style="margin-top:0">Unir con otro producto</h2>
                    <p class="ayuda">
                        Si {{ $producto->nombre }} está cargado dos veces (por ejemplo, con dos marcas), elegí el otro.
                        El stock, los códigos y las recetas pasan a ese producto y este se da de baja. No se puede deshacer.
                    </p>
                    <form method="POST" action="{{ route('comedores.stock.union', [$comedor, $producto]) }}"
                          onsubmit="return confirm('¿Unir {{ $producto->nombre }} con el producto elegido? No se puede deshacer.')">
                        @csrf
                        <label for="destino_id">Queda como</label>
                        <select id="destino_id" name="destino_id" required>
                            @foreach ($similares as $similar)
                                <option value="{{ $similar->id }}">{{ $similar->nombre }} ({{ $similar->stockParaMostrar() }})</option>
                            @endforeach
                        </select>
                        @include('parciales.error', ['campo' => 'destino_id'])
                        <button type="submit" class="secundario">Unir productos</button>
                    </form>
                </div>
            @endif
        @endcan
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
