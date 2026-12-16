{{--
    W-14 Avisos (CU-23). La bandeja de la persona en este comedor: primero
    los no leídos (en negrita y con un punto), después los más nuevos.
    Al abrir uno se marca como leído y se va a lo que se refiere.
    Los avisos cerrados (stock repuesto, menú resuelto) se siguen viendo, en gris.
--}}
@extends('layouts.app')

@section('titulo', 'Avisos')

@section('contenido')
    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Avisos</h1>
        <div class="angosto acciones-titulo">
            @can('enviar_avisos', $comedor)
                <a class="boton" href="{{ route('comedores.avisos.create', $comedor) }}">Nuevo aviso</a>
            @endcan
            <a class="boton secundario" href="{{ route('comedores.avisos.preferencias', $comedor) }}">Mis avisos</a>
        </div>
    </div>

    <div class="tarjeta" style="margin-top:1rem">
        @if ($noLeidos > 0)
            <form method="POST" action="{{ route('comedores.avisos.leer-todos', $comedor) }}" style="text-align:right">
                @csrf
                <button type="submit" class="enlace">Marcar todos como leídos ({{ $noLeidos }})</button>
            </form>
        @endif

        <ul class="lista-avisos">
            @forelse ($avisos as $aviso)
                <li @class(['no-leido' => $aviso->leida_at === null, 'cerrado' => $aviso->cerrada_at !== null])>
                    <a href="{{ route('comedores.avisos.abrir', [$comedor, $aviso->id]) }}">
                        <span class="punto" aria-hidden="true"></span>
                        <span class="texto">
                            <strong>{{ $aviso->titulo }}</strong>
                            @if ($aviso->cerrada_at)
                                <span class="etiqueta">Resuelto</span>
                            @endif
                            <span class="mensaje">{{ $aviso->mensaje }}</span>
                            <span class="ayuda">
                                {{ $aviso->autor?->nombreCompleto() ?? 'CoCo' }} ·
                                {{ $aviso->fechaHora()->format('d/m H:i') }}
                                @if ($aviso->leida_at === null)
                                    · sin leer
                                @endif
                            </span>
                        </span>
                    </a>
                </li>
            @empty
                <li class="ayuda">No tenés avisos.</li>
            @endforelse
        </ul>
        @include('parciales.paginado', ['paginator' => $avisos])
    </div>
@endsection
