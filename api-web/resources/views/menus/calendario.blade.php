{{--
    W-09 Calendario de menús (CU-22): el mes de lunes a domingo, con lo
    programado en cada día y turno. Cada menú muestra su estado en palabras
    y en color (programado, confirmado, sin confirmar, no realizado).
    Se puede filtrar por turno. Tocar un menú abre su detalle; tocar "+" en
    un día abre el formulario de programación con esa fecha.
--}}
@extends('layouts.app')

@section('titulo', 'Menú')

@php
    $nombresMes = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    $parametros = fn ($mes) => array_filter(['mes' => $mes->format('Y-m'), 'turno' => $turnoElegido]);
    $puedeProgramar = auth()->user()->can('programar_menus', $comedor);
@endphp

@section('contenido')
    @if (session('lote_deshacer'))
        {{-- W-10 paso 5: después de quitar, "Deshacer" a mano. --}}
        <form method="POST" action="{{ route('comedores.menus.deshacer', [$comedor, session('lote_deshacer')]) }}" class="aviso ok" style="margin-top:-.5rem">
            @csrf
            ¿Te equivocaste? <button type="submit" class="secundario" style="margin:0 0 0 .5rem">Deshacer</button>
        </form>
    @endif

    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Menú · {{ $nombresMes[$mes->month] }} {{ $mes->year }}</h1>
        <div class="angosto">
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.menus.calendario', [$comedor] + $parametros($mes->copy()->subMonth())) }}">◀ Anterior</a>
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.menus.calendario', [$comedor] + $parametros(today())) }}">Hoy</a>
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.menus.calendario', [$comedor] + $parametros($mes->copy()->addMonth())) }}">Siguiente ▶</a>
        </div>
        @if ($puedeProgramar)
            <div class="angosto"><a class="boton" style="margin:0" href="{{ route('comedores.menus.programar', $comedor) }}">+ Programar</a></div>
        @endif
    </div>

    <form method="GET" action="{{ route('comedores.menus.calendario', $comedor) }}" class="tarjeta fila" style="margin-top:1rem">
        <input type="hidden" name="mes" value="{{ $mes->format('Y-m') }}">
        <div>
            <label for="turno">Turno</label>
            <select id="turno" name="turno" onchange="this.form.submit()">
                <option value="">Todos</option>
                @foreach ($turnos as $turno)
                    <option value="{{ $turno->id }}" @selected($turnoElegido == $turno->id)>{{ $turno->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="angosto"><noscript><button type="submit">Filtrar</button></noscript></div>
    </form>

    <div class="tarjeta" style="overflow-x:auto">
        <table class="calendario">
            <thead><tr>@foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)<th>{{ $d }}</th>@endforeach</tr></thead>
            <tbody>
            @for ($dia = $inicio->copy(); $dia->lte($fin); $dia->addDay())
                @if ($dia->dayOfWeekIso === 1)<tr>@endif
                <td @class(['otro-mes' => $dia->month !== $mes->month, 'hoy' => $dia->isToday()])>
                    <div class="dia">
                        <span>{{ $dia->day }}</span>
                        @if ($puedeProgramar && $dia->gte(today()) && $dia->year === today()->year)
                            <a href="{{ route('comedores.menus.programar', [$comedor, 'fecha' => $dia->toDateString()]) }}" title="Programar este día" aria-label="Programar el {{ $dia->format('d/m') }}">+</a>
                        @endif
                    </div>
                    @foreach ($menus->get($dia->toDateString(), []) as $menu)
                        @php($clase = $menu->sinConfirmar() ? 'sin_confirmar' : $menu->estado->value)
                        <a class="menu {{ $clase }}" href="{{ route('comedores.menus.show', [$comedor, $menu]) }}"
                           title="{{ $menu->turno->nombre }}: {{ $menu->receta->nombre }} ({{ $menu->sinConfirmar() ? 'Sin confirmar' : $menu->estado->nombre() }})">
                            <strong>{{ $menu->turno->nombre }}:</strong> {{ $menu->receta->nombre }}
                            @if ($menu->estado->value !== 'programado' || $menu->sinConfirmar())
                                <br><small>{{ $menu->sinConfirmar() ? 'Sin confirmar' : $menu->estado->nombre() }}</small>
                            @endif
                        </a>
                    @endforeach
                </td>
                @if ($dia->dayOfWeekIso === 7)</tr>@endif
            @endfor
            </tbody>
        </table>
    </div>
@endsection
