{{--
    W-10 Quitar un menú de varios días (CU-02 FA5, RN-13). Protecciones:
      1. se elige el alcance y se ve la lista de fechas ANTES de quitar;
      2. solo aparecen menús de hoy en adelante y en estado programado;
      3. hay que escribir la cantidad para habilitar el botón;
      4. es un borrado lógico (cancelado, con usuario, hora y lote);
      5. después se puede "Deshacer".
--}}
@extends('layouts.app')

@section('titulo', 'Quitar menús')

@php
    $alcances = [
        'solo_este' => 'Solo este día',
        'toda_la_carga' => 'Toda esta carga (los días que se programaron juntos)',
        'receta_y_turno_futuros' => 'Todos los días futuros con esta receta y turno',
    ];
@endphp

@section('contenido')
    <div class="tarjeta" style="max-width:44rem">
        <h1>Quitar {{ $menu->receta->nombre }} ({{ $menu->turno->nombre }})</h1>

        <form method="GET" action="{{ route('comedores.menus.quitar', [$comedor, $menu]) }}">
            <label>¿Qué días querés quitar?</label>
            @foreach ($alcances as $codigo => $texto)
                <label class="casilla"><input type="radio" name="alcance" value="{{ $codigo }}" @checked($alcance === $codigo) onchange="this.form.submit()"> {{ $texto }}</label>
            @endforeach
            <noscript><button type="submit" class="secundario">Ver días</button></noscript>
        </form>

        @if ($vista['cantidad'] === 0)
            <p>No hay menús de hoy en adelante sin confirmar para quitar.</p>
        @else
            <p>Se van a quitar <strong>{{ $vista['cantidad'] }} {{ $vista['cantidad'] === 1 ? 'menú' : 'menús' }}</strong>
                de {{ $vista['receta'] }} ({{ $vista['turno'] }}),
                @if ($vista['cantidad'] === 1)
                    el {{ \Illuminate\Support\Carbon::parse($vista['desde'])->format('d/m') }}.
                @else
                    del {{ \Illuminate\Support\Carbon::parse($vista['desde'])->format('d/m') }} al {{ \Illuminate\Support\Carbon::parse($vista['hasta'])->format('d/m') }}:
                @endif
            </p>
            @if ($vista['cantidad'] > 1)
                <p class="ayuda">{{ collect($vista['fechas'])->map(fn ($f) => \Illuminate\Support\Carbon::parse($f)->format('d/m'))->implode(', ') }}</p>
            @endif
            <p class="ayuda">Los días pasados y los menús ya confirmados o no realizados no se tocan.</p>

            <form method="POST" action="{{ route('comedores.menus.quitar.store', [$comedor, $menu]) }}">
                @csrf
                <input type="hidden" name="alcance" value="{{ $alcance }}">
                <label for="cantidad_confirmada">Para confirmar, escribí {{ $vista['cantidad'] }}</label>
                <input type="number" id="cantidad_confirmada" name="cantidad_confirmada" min="1" style="max-width:8rem" autocomplete="off"
                       data-esperado="{{ $vista['cantidad'] }}"
                       oninput="document.getElementById('boton-quitar').disabled = this.value !== this.dataset.esperado">
                @include('parciales.error', ['campo' => 'cantidad_confirmada'])
                <div>
                    {{-- Sin JavaScript el botón queda habilitado y el servidor controla igual la cantidad. --}}
                    <button type="submit" id="boton-quitar">Quitar</button>
                    <a class="boton secundario" href="{{ route('comedores.menus.show', [$comedor, $menu]) }}">Cancelar</a>
                </div>
            </form>
            <script>document.getElementById('boton-quitar').disabled = true;</script>
        @endif
    </div>
@endsection
