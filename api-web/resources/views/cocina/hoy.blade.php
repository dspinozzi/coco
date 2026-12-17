{{--
    W-11 Menú de hoy (CU-03). Por turno: receta, porciones, estado y los
    ingredientes con la cantidad escalada, el stock y el semáforo. Si se
    puede, botones para cocinar (confirmar), cambiar el menú o marcar que no
    se cocinó. Si ya se confirmó, muestra lo que se descontó (FA2).
    Flechas para ir a ayer o a mañana (FA3).
--}}
@extends('layouts.app')

@php
    use App\Soporte\Cantidad;
    $dias = ['', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
    $titulo = $fecha->isToday() ? 'Menú de hoy' : 'Menú del '.$dias[$fecha->dayOfWeekIso].' '.$fecha->format('d/m');
@endphp

@section('titulo', $titulo)

@section('contenido')
    <div class="fila" style="align-items:center">
        <h1 style="margin:0">{{ $titulo }}</h1>
        <div class="angosto">
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.cocina.hoy', [$comedor, 'fecha' => $fecha->copy()->subDay()->toDateString()]) }}">◀ Día anterior</a>
            @unless ($fecha->isToday())
                <a class="boton secundario" style="margin:0" href="{{ route('comedores.cocina.hoy', $comedor) }}">Hoy</a>
            @endunless
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.cocina.hoy', [$comedor, 'fecha' => $fecha->copy()->addDay()->toDateString()]) }}">Día siguiente ▶</a>
        </div>
    </div>

    @forelse ($menus as ['menu' => $menu, 'ingredientes' => $ingredientes, 'motivo' => $motivo])
        <div class="tarjeta">
            <h2 style="margin-top:0">{{ $menu->turno->nombre }}: {{ $menu->receta->nombre }}</h2>
            <p>
                {{ $menu->porciones_estimadas }} porciones previstas ·
                Estado: <strong>{{ $menu->sinConfirmar() ? 'Sin confirmar' : $menu->estado->nombre() }}</strong>
                @if ($menu->no_planificado) · <span class="etiqueta">Sin programar</span> @endif
            </p>
            @if ($menu->recetaOriginal)
                <p class="texto-alerta">Se cambió: estaba programado {{ $menu->recetaOriginal->nombre }}. Motivo: {{ $menu->motivo_cambio }}</p>
            @endif

            @if ($menu->estado->value === 'programado')
                <table>
                    <thead><tr><th></th><th>Ingrediente</th><th>Para {{ $menu->porciones_estimadas }} porciones</th><th>Stock</th></tr></thead>
                    <tbody>
                    @foreach ($ingredientes as $linea)
                        <tr>
                            <td><span class="semaforo {{ $linea['semaforo'] }}" title="{{ ['verde' => 'Alcanza', 'amarillo' => 'Alcanza, pero queda bajo el mínimo', 'rojo' => 'No alcanza'][$linea['semaforo']] }}"></span></td>
                            <td>{{ $linea['producto']->nombre }}
                                @if ($linea['producto']->porVencer()) <span title="Por vencer">⏰</span> @endif</td>
                            <td>{{ Cantidad::paraMostrar($linea['teorica']) }} {{ $linea['producto']->unidad->codigo }}</td>
                            <td>{{ $linea['producto']->stockParaMostrar() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                @if ($motivo === null)
                    <a class="boton" href="{{ route('comedores.cocina.confirmar', [$comedor, $menu]) }}">Cocinar este menú</a>
                    <a class="boton secundario" href="{{ route('comedores.cocina.cambiar', [$comedor, $menu]) }}">Cambiar menú</a>
                    <details style="margin-top:.75rem">
                        <summary>No se cocina hoy</summary>
                        <form method="POST" action="{{ route('comedores.cocina.no-realizado', [$comedor, $menu]) }}" class="fila"
                              onsubmit="return confirm('¿Confirmás que este menú no se cocinó? El stock no cambia.')">
                            @csrf
                            <div>
                                <label for="motivo-{{ $menu->id }}">Motivo</label>
                                <input type="text" id="motivo-{{ $menu->id }}" name="motivo" required maxlength="255" placeholder="Ej.: corte de gas">
                            </div>
                            <div class="angosto"><button type="submit" class="secundario">Registrar</button></div>
                        </form>
                    </details>
                @else
                    <p class="ayuda">{{ $motivo }}</p>
                @endif
            @elseif ($menu->estado->value === 'confirmado' && $menu->consumo)
                @php($consumo = $menu->consumo)
                <p class="ayuda">Lo registró {{ $consumo->usuario->nombre }} el {{ $consumo->confirmado_at->format('d/m') }} a las {{ $consumo->confirmado_at->format('H:i') }} · {{ $consumo->porciones_reales }} porciones cocinadas.</p>
                <table>
                    <thead><tr><th>Ingrediente</th><th>Según receta</th><th>Usado</th><th>Sin stock</th></tr></thead>
                    <tbody>
                    @foreach ($consumo->detalles as $d)
                        <tr>
                            <td>{{ $d->producto->nombre }}
                                {{-- RN-20: otro producto en lugar de un ingrediente, o uno agregado. --}}
                                @if ($d->reemplaza)<span class="ayuda">(en lugar de {{ $d->reemplaza->nombre }})</span>
                                @elseif ($d->esExtra())<span class="ayuda">(agregado)</span>@endif
                            </td>
                            <td>@if ($d->esExtra()) – @else {{ Cantidad::paraMostrar($d->cantidad_teorica) }} {{ $d->producto->unidad->codigo }} @endif</td>
                            <td>{{ Cantidad::paraMostrar($d->cantidad_real) }} {{ $d->producto->unidad->codigo }}</td>
                            <td>@if (Cantidad::aMilesimas($d->cantidad_sin_stock) > 0)<span class="texto-alerta">{{ Cantidad::paraMostrar($d->cantidad_sin_stock) }} {{ $d->producto->unidad->codigo }}</span>@else – @endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @elseif ($menu->estado->value === 'no_realizado')
                <p class="ayuda">No se cocinó. Motivo: {{ $menu->motivo_no_realizado }}</p>
            @endif
        </div>
    @empty
        <div class="tarjeta"><p>No hay menú programado para {{ $fecha->isToday() ? 'hoy' : 'ese día' }}.</p></div>
    @endforelse

    {{-- FA1/FA3: cocinar algo que no estaba programado, en un turno libre de hoy. --}}
    @if ($puedeCocinar && $turnosLibres->isNotEmpty() && $recetas->isNotEmpty())
        <div class="tarjeta">
            <h2 style="margin-top:0">Cocinar sin programar</h2>
            <form method="POST" action="{{ route('comedores.cocina.sin-programar', $comedor) }}" class="fila">
                @csrf
                <div>
                    <label for="receta_id">Receta</label>
                    <select id="receta_id" name="receta_id">
                        @foreach ($recetas as $receta)<option value="{{ $receta->id }}">{{ $receta->nombre }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="turno_id">Turno</label>
                    <select id="turno_id" name="turno_id">
                        @foreach ($turnosLibres as $turno)<option value="{{ $turno->id }}">{{ $turno->nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="angosto" style="max-width:9rem">
                    <label for="porciones">Porciones</label>
                    <input type="number" id="porciones" name="porciones" min="1" max="5000" required>
                </div>
                <div class="angosto"><button type="submit">Elegir</button></div>
            </form>
        </div>
    @endif
@endsection
