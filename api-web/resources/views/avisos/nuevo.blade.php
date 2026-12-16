{{--
    CU-24 Aviso manual: a todo el comedor (si no se elige nada), a uno o más
    roles o a personas puntuales. No es un chat: no hay respuestas.
--}}
@extends('layouts.app')

@section('titulo', 'Nuevo aviso')

@section('contenido')
    <h1>Nuevo aviso</h1>
    <form method="POST" action="{{ route('comedores.avisos.store', $comedor) }}" class="tarjeta" style="max-width:40rem">
        @csrf
        <label for="titulo">Asunto</label>
        <input type="text" id="titulo" name="titulo" maxlength="120" value="{{ old('titulo') }}" required>
        @include('parciales.error', ['campo' => 'titulo'])

        <label for="mensaje">Mensaje</label>
        <textarea id="mensaje" name="mensaje" rows="4" maxlength="1000" required>{{ old('mensaje') }}</textarea>
        @include('parciales.error', ['campo' => 'mensaje'])

        <label>Para quién</label>
        <p class="ayuda" style="margin-top:0">Si no marcás nada, le llega a todo el comedor.</p>
        <div class="dias-semana">
            @foreach ($roles as $rol)
                <label class="casilla"><input type="checkbox" name="roles[]" value="{{ $rol->value }}" @checked(in_array($rol->value, old('roles', [])))> {{ \App\Models\Rol::deCodigo($rol)->nombre }}</label>
            @endforeach
        </div>
        <details style="margin-top:.75rem">
            <summary>Elegir personas</summary>
            <div class="dias-semana" style="margin-top:.5rem">
                @foreach ($miembros as $persona)
                    @continue($persona->id === auth()->id())
                    <label class="casilla"><input type="checkbox" name="usuarios[]" value="{{ $persona->id }}" @checked(in_array($persona->id, old('usuarios', [])))> {{ $persona->nombreCompleto() }}</label>
                @endforeach
            </div>
        </details>

        <div class="acciones">
            <button type="submit">Enviar aviso</button>
            <a class="boton secundario" href="{{ route('comedores.avisos.index', $comedor) }}">Cancelar</a>
        </div>
    </form>
@endsection
