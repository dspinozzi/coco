{{--
    W-11 Confirmar menú (CU-04). Dos pasos en la misma pantalla:
      1) porciones cocinadas y cantidad real de cada ingrediente (precargada
         con la de la receta; solo se puede bajar, RN-20). "Recalcular"
         actualiza las cantidades si cambian las porciones;
      2) resumen de lo que se va a descontar y "Confirmar".
    Si un ingrediente se usó más de lo que figura en el stock, se avisa y se
    puede "confirmar igual": el stock queda en 0 (CU-04 E1).

    Cambios al cocinar (RN-20, 17/12): "Usé otro" en cada ingrediente (otro
    producto en su lugar, solo por hoy: la receta no cambia), "Agregar un
    producto" que la receta no tenía y, en el resumen, la casilla "Guardar
    como receta nueva". El planificador recibe un aviso con los cambios.
--}}
@extends('layouts.app')

@php
    use App\Soporte\Cantidad;
    // Lo que no alcanza: ingredientes de la receta y también reemplazos o agregados.
    $faltan = collect($lineas)->filter(fn ($l, $id) => $reales[$id] > $l['stock'])->map(fn ($l) => $l['producto']->nombre)
        ->merge(collect($extras)->filter(fn ($e, $id) => $e['real'] > Cantidad::aMilesimas($candidatos[$id]->stock_actual))
            ->map(fn ($e, $id) => $candidatos[$id]->nombre));
@endphp

@section('titulo', 'Confirmar menú')

@section('contenido')
    <div class="tarjeta" style="max-width:48rem">
        <h1>{{ $menu->turno->nombre }} del {{ $menu->fecha->format('d/m') }}: {{ $menu->receta->nombre }}</h1>
        <p class="ayuda">La receta rinde {{ $menu->receta->porciones_base }} porciones. Se programaron {{ $menu->porciones_estimadas }}.</p>

        @isset($errores['general'])<div class="aviso error" role="alert">{{ $errores['general'] }}</div>@endisset

        <form method="POST" action="{{ route('comedores.cocina.confirmar', [$comedor, $menu]) }}">
            @csrf
            <input type="hidden" name="clave_idempotencia" value="{{ $clave }}">

            <div class="fila">
                <div class="angosto" style="max-width:12rem">
                    <label for="porciones_reales">Porciones cocinadas</label>
                    <input type="number" id="porciones_reales" name="porciones_reales" min="1" max="5000" required value="{{ $porciones }}" @readonly($resumen)>
                </div>
                @unless ($resumen)
                    <div class="angosto"><button type="submit" name="accion" value="recalcular" class="secundario">Recalcular</button></div>
                @endunless
            </div>

            <table>
                <thead><tr><th>Ingrediente</th><th>Según receta</th><th>Cantidad usada</th><th>Stock</th></tr></thead>
                <tbody>
                @foreach ($lineas as $id => $linea)
                    @php($unidad = $linea['producto']->unidad->codigo)
                    <tr>
                        <td>{{ $linea['producto']->nombre }}</td>
                        <td>{{ Cantidad::paraMostrar($linea['teorica']) }} {{ $unidad }}</td>
                        <td>
                            <input type="hidden" name="teoricas_previas[{{ $id }}]" value="{{ Cantidad::aTexto($linea['teorica']) }}">
                            <input type="text" inputmode="decimal" name="reales[{{ $id }}]" style="max-width:7rem"
                                   value="{{ Cantidad::paraMostrar($reales[$id]) }}" @readonly($resumen)> {{ $unidad }}
                            @isset($errores["reales.$id"])<div class="error-campo">{{ $errores["reales.$id"] }}</div>@endisset
                        </td>
                        <td>
                            <span @class(['texto-alerta' => $reales[$id] > $linea['stock']])>{{ $linea['producto']->stockParaMostrar() }}</span>
                        </td>
                    </tr>
                    {{-- "Usé otro": otro producto en lugar de este, solo por hoy. --}}
                    @php($otro = $otros[$id])
                    @if ($otro['producto_id'] !== null || ! $resumen)
                        <tr class="fila-otro">
                            <td colspan="4">
                                <details @if ($otro['producto_id'] !== null || isset($errores["otros.$id"])) open @endif>
                                    <summary>Usé otro en lugar de {{ $linea['producto']->nombre }}</summary>
                                    <div class="fila">
                                        <div>
                                            <label for="otro-{{ $id }}">Producto que usaste</label>
                                            @include('cocina.parciales.elegir-producto', ['nombre' => "otros[$id][producto_id]", 'campoId' => "otro-$id", 'elegido' => $otro['producto_id']])
                                        </div>
                                        <div class="angosto" style="max-width:10rem">
                                            <label for="otro-cantidad-{{ $id }}">Cantidad usada</label>
                                            <input type="text" inputmode="decimal" id="otro-cantidad-{{ $id }}" name="otros[{{ $id }}][cantidad]" value="{{ $otro['cantidad'] }}" @readonly($resumen)>
                                        </div>
                                    </div>
                                    @isset($errores["otros.$id"])<div class="error-campo">{{ $errores["otros.$id"] }}</div>@endisset
                                    @unless ($resumen)<p class="ayuda">La receta no cambia. Si usaste solo un poco de {{ $linea['producto']->nombre }}, escribí arriba cuánto; si no, queda en 0.</p>@endunless
                                </details>
                            </td>
                        </tr>
                    @endif
                @endforeach
                {{-- Productos que la receta no tenía. --}}
                @foreach ($agregados as $n => $agregado)
                    @continue($resumen && $agregado['producto_id'] === null)
                    <tr>
                        <td colspan="2">
                            @if ($loop->first)<label for="agregado-{{ $n }}">Agregar un producto que no está en la receta</label>@endif
                            @include('cocina.parciales.elegir-producto', ['nombre' => "agregados[$n][producto_id]", 'campoId' => "agregado-$n", 'elegido' => $agregado['producto_id']])
                            @isset($errores["agregados.$n"])<div class="error-campo">{{ $errores["agregados.$n"] }}</div>@endisset
                        </td>
                        <td>
                            @if ($loop->first)<label for="agregado-cantidad-{{ $n }}">Cantidad usada</label>@endif
                            <input type="text" inputmode="decimal" id="agregado-cantidad-{{ $n }}" name="agregados[{{ $n }}][cantidad]" style="max-width:7rem" value="{{ $agregado['cantidad'] }}" @readonly($resumen)>
                        </td>
                        <td>@if ($agregado['producto_id']){{ $candidatos[$agregado['producto_id']]->stockParaMostrar() }}@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p class="ayuda">Si se usó menos, bajá la cantidad (o poné 0 si no se usó). Para usar más, aumentá las porciones y tocá "Recalcular".</p>
            @unless ($resumen)
                <p><button type="submit" name="accion" value="recalcular" class="secundario">Agregar otro producto</button></p>
            @endunless

            @if ($resumen)
                <div class="tarjeta" style="background:#f6f8fc">
                    <h2 style="margin-top:0">Se va a descontar del stock</h2>
                    <ul>
                        @foreach ($lineas as $id => $linea)
                            @if ($reales[$id] > 0)
                                <li>{{ $linea['producto']->nombre }}: {{ Cantidad::paraMostrar(min($reales[$id], $linea['stock'])) }} {{ $linea['producto']->unidad->codigo }}
                                    @if ($linea['stock'] === 0)
                                        <span class="texto-alerta">(no hay en el stock)</span>
                                    @elseif ($linea['stock'] - $reales[$id] < Cantidad::aMilesimas($linea['producto']->stock_minimo))
                                        <span class="texto-alerta">(queda bajo el mínimo)</span>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                        @foreach ($extras as $id => $extra)
                            @php($producto = $candidatos[$id])
                            <li>{{ $producto->nombre }}: {{ Cantidad::paraMostrar(min($extra['real'], Cantidad::aMilesimas($producto->stock_actual))) }} {{ $producto->unidad->codigo }}
                                <span class="ayuda">({{ $extra['reemplaza'] ? 'en lugar de '.$lineas[$extra['reemplaza']]['producto']->nombre : 'agregado' }})</span>
                                @if (Cantidad::aMilesimas($producto->stock_actual) === 0)
                                    <span class="texto-alerta">(no hay en el stock)</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($extras)
                        <p class="ayuda">La receta "{{ $menu->receta->nombre }}" no cambia. Se avisa a quienes planifican los menús.</p>
                    @endif

                    {{-- Opcional: lo cocinado hoy queda como receta nueva, con estas cantidades y porciones. --}}
                    <label class="casilla"><input type="checkbox" name="guardar_receta" value="1" @checked($guardar)> Guardar como receta nueva</label>
                    <div style="max-width:24rem">
                        <label for="nombre_receta">Nombre de la receta nueva</label>
                        <input type="text" id="nombre_receta" name="nombre_receta" maxlength="120" value="{{ $nombreReceta }}">
                        @isset($errores['nombre_receta'])<div class="error-campo">{{ $errores['nombre_receta'] }}</div>@endisset
                    </div>

                    @if ($faltan->isNotEmpty())
                        <p class="texto-alerta">No alcanza el stock registrado de: {{ $faltan->implode(', ') }}.
                            Si igual se usó, el stock queda en 0 y la diferencia se registra para que Stock la revise.</p>
                        <label class="casilla"><input type="checkbox" name="confirmar_sin_stock" value="1" required> Confirmar igual</label>
                    @endif
                    <button type="submit" name="accion" value="confirmar">Confirmar</button>
                    <button type="submit" name="accion" value="recalcular" class="secundario">Corregir</button>
                </div>
            @else
                <button type="submit" name="accion" value="resumen">Seguir</button>
            @endif
            <a class="boton secundario" href="{{ route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()]) }}">Volver</a>
        </form>
    </div>
@endsection
