{{--
    W-15 Mis avisos (CU-25): qué avisos automáticos quiero recibir en este
    comedor. Solo aparecen los que me corresponden por mis roles. Si el
    Administrador apagó un aviso para todo el comedor, la casilla aparece
    deshabilitada (FA3). Los avisos manuales no se pueden apagar (RN-10).
--}}
@extends('layouts.app')

@section('titulo', 'Mis avisos')

@section('contenido')
    <h1>Mis avisos</h1>
    <form method="POST" action="{{ route('comedores.avisos.preferencias.update', $comedor) }}" class="tarjeta" style="max-width:40rem">
        @csrf
        @method('PUT')
        <p class="ayuda" style="margin-top:0">Elegí qué avisos automáticos querés recibir en {{ $comedor->nombre }}. Los avisos que manda una persona del equipo te llegan siempre.</p>
        @forelse ($preferencias as $p)
            <label class="casilla" style="margin:.6rem 0">
                <input type="checkbox" name="activos[]" value="{{ $p['tipo'] }}"
                       @checked($p['activo']) @disabled($p['bloqueado_por_comedor'])>
                {{ $p['nombre'] }}
                @if ($p['bloqueado_por_comedor'])
                    <span class="ayuda">(desactivado para todo el comedor)</span>
                @endif
            </label>
        @empty
            <p>Con tus roles no recibís avisos automáticos.</p>
        @endforelse
        <div class="acciones">
            <button type="submit">Guardar</button>
            <a class="boton secundario" href="{{ route('comedores.avisos.index', $comedor) }}">Volver a avisos</a>
        </div>
    </form>
@endsection
