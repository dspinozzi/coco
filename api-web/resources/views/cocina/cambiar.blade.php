{{--
    CU-04 FA2 Cambiar la receta del día: lista de recetas activas con un
    indicador de si alcanza el stock para las porciones previstas, y el
    motivo (obligatorio). Después sigue la confirmación con la receta nueva.
--}}
@extends('layouts.app')

@section('titulo', 'Cambiar menú')

@section('contenido')
    <div class="tarjeta" style="max-width:40rem">
        <h1>Cambiar {{ $menu->receta->nombre }}</h1>
        <p class="ayuda">{{ $menu->turno->nombre }} del {{ $menu->fecha->format('d/m') }} · {{ $menu->porciones_estimadas }} porciones.</p>

        @if ($recetas->isEmpty())
            <p>No hay otras recetas activas.</p>
        @else
            <form method="POST" action="{{ route('comedores.cocina.cambiar.store', [$comedor, $menu]) }}">
                @csrf
                <label>¿Qué se cocina?</label>
                @foreach ($recetas as ['receta' => $receta, 'alcanza' => $alcanza])
                    <label class="casilla">
                        <input type="radio" name="receta_id" value="{{ $receta->id }}" required @checked(old('receta_id') == $receta->id)>
                        <span class="semaforo {{ $alcanza ? 'verde' : 'rojo' }}"></span>
                        {{ $receta->nombre }} <span class="ayuda">({{ $alcanza ? 'alcanza el stock' : 'falta algún ingrediente' }})</span>
                    </label>
                @endforeach
                @include('parciales.error', ['campo' => 'receta_id'])

                <label for="motivo">Motivo</label>
                <input type="text" id="motivo" name="motivo" required maxlength="255" value="{{ old('motivo') }}" placeholder="Ej.: faltó un ingrediente">
                @include('parciales.error', ['campo' => 'motivo'])

                <button type="submit">Cambiar y seguir</button>
                <a class="boton secundario" href="{{ route('comedores.cocina.hoy', [$comedor, 'fecha' => $menu->fecha->toDateString()]) }}">Volver</a>
            </form>
        @endif
    </div>
@endsection
