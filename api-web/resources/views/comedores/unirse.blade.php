{{-- W-02 / CU-15 paso 3: confirmar antes de unirse. $invitacion: invitación vigente. --}}
@extends('layouts.app')

@section('titulo', 'Unirme a un comedor')

@section('contenido')
    <div class="tarjeta" style="max-width:34rem">
        <h1>¿Te unís a {{ $invitacion->comedor->nombre }}?</h1>
        <p>Vas a entrar con el rol <span class="etiqueta">{{ $invitacion->rolInicial->nombre }}</span>.</p>
        <p class="ayuda">{{ $invitacion->rolInicial->descripcion }}</p>
        <p class="ayuda">La invitación vence el {{ $invitacion->vence_at->format('d/m/Y \a \l\a\s H:i') }}.</p>

        <form method="POST" action="{{ route('unirse.aceptar', $invitacion->codigo) }}" style="display:inline">
            @csrf
            <button type="submit">Sí, unirme</button>
        </form>
        <a class="boton secundario" href="{{ route('comedores.index') }}">No, volver</a>
    </div>
@endsection
