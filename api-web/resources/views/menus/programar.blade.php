{{--
    W-08 Programar menú (CU-02): un único formulario.
      receta + turno + porciones + desde/hasta + días de la semana tildados
    Primero "Ver vista previa": muestra cuántos días se van a programar, los
    días que ya tienen menú (para elegir reemplazar o saltear) y la
    mercadería necesaria contra el stock de hoy, con semáforo. Nada se
    guarda hasta tocar "Programar".
--}}
@extends('layouts.app')

@section('titulo', 'Programar menú')

@php
    $valor = fn ($campo, $defecto = null) => old($campo, $valores[$campo] ?? $defecto);
    $diasTildados = old('dias_semana', $valores['dias_semana'] ?? array_keys($dias));
    $recetaElegida = $valor('receta_id', request('receta'));
@endphp

@section('contenido')
    <div class="tarjeta" style="max-width:48rem">
        <h1>Programar menú</h1>

        @if ($recetas->isEmpty())
            <p>Todavía no hay recetas. <a href="{{ route('comedores.recetas.create', $comedor) }}">Creá la primera</a>.</p>
        @else
            <form method="POST" action="{{ route('comedores.menus.programar.store', $comedor) }}">
                @csrf
                <div class="fila">
                    <div>
                        <label for="receta_id">Receta</label>
                        <select id="receta_id" name="receta_id" required>
                            @foreach ($recetas as $receta)
                                <option value="{{ $receta->id }}" @selected($recetaElegida == $receta->id)>{{ $receta->nombre }} (rinde {{ $receta->porciones_base }})</option>
                            @endforeach
                        </select>
                        @include('parciales.error', ['campo' => 'receta_id'])
                    </div>
                    <div>
                        <label for="turno_id">Turno</label>
                        <select id="turno_id" name="turno_id" required>
                            @foreach ($turnos as $turno)
                                <option value="{{ $turno->id }}" @selected($valor('turno_id') == $turno->id)>{{ $turno->nombre }}</option>
                            @endforeach
                        </select>
                        @include('parciales.error', ['campo' => 'turno_id'])
                    </div>
                    <div class="angosto" style="max-width:10rem">
                        <label for="porciones_estimadas">Porciones</label>
                        <input type="number" id="porciones_estimadas" name="porciones_estimadas" min="1" max="5000" required value="{{ $valor('porciones_estimadas') }}">
                        @include('parciales.error', ['campo' => 'porciones_estimadas'])
                    </div>
                </div>

                <div class="fila">
                    <div>
                        <label for="fecha_desde">Desde</label>
                        <input type="date" id="fecha_desde" name="fecha_desde" required min="{{ today()->toDateString() }}" max="{{ today()->endOfYear()->toDateString() }}" value="{{ $valor('fecha_desde') }}">
                        @include('parciales.error', ['campo' => 'fecha_desde'])
                    </div>
                    <div>
                        <label for="fecha_hasta">Hasta (vacío = un solo día)</label>
                        <input type="date" id="fecha_hasta" name="fecha_hasta" min="{{ today()->toDateString() }}" max="{{ today()->endOfYear()->toDateString() }}" value="{{ $valor('fecha_hasta') }}">
                        @include('parciales.error', ['campo' => 'fecha_hasta'])
                    </div>
                </div>

                <label>Días de la semana</label>
                <div class="dias-semana">
                    @foreach ($dias as $codigo => $nombre)
                        <label class="casilla"><input type="checkbox" name="dias_semana[]" value="{{ $codigo }}" @checked(in_array($codigo, $diasTildados, true))> {{ $nombre }}</label>
                    @endforeach
                </div>
                @include('parciales.error', ['campo' => 'dias_semana'])
                <p class="ayuda">Solo se puede programar desde hoy hasta el 31/12 de este año.</p>

                @if ($simulacion)
                    <div class="tarjeta" style="background:#f6f8fc">
                        <h2 style="margin-top:0">Vista previa</h2>
                        @php($cantidad = count($simulacion['fechas']))
                        <p>Se van a programar <strong>{{ $cantidad }} {{ $cantidad === 1 ? 'día' : 'días' }}</strong> de {{ $simulacion['receta'] }} ({{ $simulacion['turno'] }}):
                            <span class="ayuda">{{ collect($simulacion['fechas'])->map(fn ($f) => \Illuminate\Support\Carbon::parse($f)->format('d/m'))->implode(', ') }}</span></p>

                        @if ($simulacion['choques'] !== [])
                            <p class="texto-alerta">Ya hay menú en {{ count($simulacion['choques']) }} de esas fechas:</p>
                            <ul>
                                @foreach ($simulacion['choques'] as $choque)
                                    <li>{{ \Illuminate\Support\Carbon::parse($choque['fecha'])->format('d/m') }}: {{ $choque['receta_actual'] }}
                                        @unless ($choque['se_puede_reemplazar'])<span class="ayuda">({{ \App\Enums\EstadoMenu::from($choque['estado'])->nombre() }}: no se toca)</span>@endunless
                                    </li>
                                @endforeach
                            </ul>
                            <label class="casilla"><input type="radio" name="si_hay_choque" value="saltear" @checked(old('si_hay_choque', 'saltear') === 'saltear')> Saltear esas fechas</label>
                            <label class="casilla"><input type="radio" name="si_hay_choque" value="reemplazar" @checked(old('si_hay_choque') === 'reemplazar')> Reemplazarlas (solo las que siguen programadas)</label>
                        @endif

                        <h3>Mercadería necesaria</h3>
                        <p class="ayuda">Calculada para los {{ $cantidad }} {{ $cantidad === 1 ? 'día' : 'días' }} con el stock de hoy (si salteás fechas, hace falta menos). Programar no reserva ni descuenta stock.</p>
                        <table>
                            <thead><tr><th></th><th>Producto</th><th>Necesario</th><th>Stock hoy</th></tr></thead>
                            <tbody>
                            @foreach ($simulacion['necesidades'] as $n)
                                <tr>
                                    <td><span class="semaforo {{ $n['semaforo'] }}" title="{{ ['verde' => 'Alcanza', 'amarillo' => 'Alcanza, pero queda bajo el mínimo', 'rojo' => 'No alcanza'][$n['semaforo']] }}"></span></td>
                                    <td>{{ $n['producto'] }}</td>
                                    <td>{{ \App\Soporte\Cantidad::paraMostrar($n['necesario']) }} {{ $n['unidad'] }}</td>
                                    <td>{{ \App\Soporte\Cantidad::paraMostrar($n['stock_actual']) }} {{ $n['unidad'] }}
                                        @if ($n['semaforo'] === 'rojo')
                                            <span class="texto-alerta">(faltan {{ \App\Soporte\Cantidad::paraMostrar(\App\Soporte\Cantidad::aMilesimas($n['necesario']) - \App\Soporte\Cantidad::aMilesimas($n['stock_actual'])) }} {{ $n['unidad'] }})</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <button type="submit" name="accion" value="simular" @class(['secundario' => $simulacion])>Ver vista previa</button>
                @if ($simulacion)
                    <button type="submit" name="accion" value="guardar">Programar</button>
                @endif
                <a class="boton secundario" href="{{ route('comedores.menus.calendario', $comedor) }}">Cancelar</a>
            </form>
        @endif
    </div>
@endsection
