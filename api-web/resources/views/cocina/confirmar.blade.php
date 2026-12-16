{{--
    W-11 Confirmar menú (CU-04). Dos pasos en la misma pantalla:
      1) porciones cocinadas y cantidad real de cada ingrediente (precargada
         con la de la receta; solo se puede bajar, RN-20). "Recalcular"
         actualiza las cantidades si cambian las porciones;
      2) resumen de lo que se va a descontar y "Confirmar".
    Si un ingrediente se usó más de lo que figura en el stock, se avisa y se
    puede "confirmar igual": el stock queda en 0 (CU-04 E1).
--}}
@extends('layouts.app')

@php
    use App\Soporte\Cantidad;
    $faltan = collect($lineas)->filter(fn ($l, $id) => $reales[$id] > $l['stock']);
@endphp

@section('titulo', 'Confirmar menú')

@section('contenido')
    <div class="tarjeta" style="max-width:48rem">
        <h1>{{ $menu->turno->nombre }} del {{ $menu->fecha->format('d/m') }}: {{ $menu->receta->nombre }}</h1>
        <p class="ayuda">La receta rinde {{ $menu->receta->porciones_base }} porciones. Se programaron {{ $menu->porciones_estimadas }}.</p>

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
                @endforeach
                </tbody>
            </table>
            <p class="ayuda">Si se usó menos, bajá la cantidad (o poné 0 si no se usó). Para usar más, aumentá las porciones y tocá "Recalcular".</p>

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
                    </ul>
                    @if ($faltan->isNotEmpty())
                        <p class="texto-alerta">No alcanza el stock registrado de: {{ $faltan->map(fn ($l) => $l['producto']->nombre)->implode(', ') }}.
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
