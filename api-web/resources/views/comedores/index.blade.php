{{--
    W-02 Mis comedores (CU-13), crear comedor (CU-12) y unirme con código (CU-15).
    $membresias: membresías activas de la persona, con su comedor y sus roles.
--}}
@extends('layouts.app')

@section('titulo', 'Mis comedores')

@section('contenido')
    <h1>Mis comedores</h1>

    <div class="tarjeta">
        @if ($membresias->isEmpty())
            <p>Todavía no participás de ningún comedor. Podés crear uno o unirte con el código que te pasó quien lo administra.</p>
        @else
            <ul class="lista-comedores">
                @foreach ($membresias as $membresia)
                    <li>
                        <div>
                            <strong>{{ $membresia->comedor->nombre }}</strong><br>
                            <span class="ayuda">{{ $membresia->comedor->localidad }}</span>
                            <div>
                                @foreach ($membresia->roles as $rol)
                                    <span class="etiqueta">{{ $rol->nombre }}</span>
                                @endforeach
                            </div>
                        </div>
                        <a class="boton" href="{{ route('comedores.tablero', $membresia->comedor) }}">Entrar</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="columnas">
        <div class="tarjeta">
            <h2 style="margin-top:0">Unirme con un código</h2>
            <p class="ayuda">El código tiene 8 letras y números, por ejemplo K7P2-QX9M. Vale 24 horas.</p>
            <form method="POST" action="{{ route('unirse.buscar') }}">
                @csrf
                <label for="codigo">Código</label>
                <input type="text" id="codigo" name="codigo" value="{{ old('codigo') }}" required maxlength="20" autocomplete="off" style="text-transform:uppercase">
                <button type="submit">Buscar</button>
            </form>
        </div>

        <div class="tarjeta">
            <h2 style="margin-top:0">Crear un comedor</h2>
            <p class="ayuda">Vas a quedar como administrador y vas a poder invitar a tu equipo.</p>
            <form method="POST" action="{{ route('comedores.store') }}">
                @csrf
                <label for="nombre">Nombre del comedor</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" required maxlength="120">
                @include('parciales.error', ['campo' => 'nombre'])

                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="{{ old('direccion') }}" required maxlength="150">
                @include('parciales.error', ['campo' => 'direccion'])

                <div class="fila">
                    <div>
                        <label for="localidad">Localidad</label>
                        <input type="text" id="localidad" name="localidad" value="{{ old('localidad') }}" required maxlength="80">
                        @include('parciales.error', ['campo' => 'localidad'])
                    </div>
                    <div>
                        <label for="provincia">Provincia</label>
                        <input type="text" id="provincia" name="provincia" value="{{ old('provincia', 'Buenos Aires') }}" required maxlength="60">
                        @include('parciales.error', ['campo' => 'provincia'])
                    </div>
                </div>

                <label for="codigo_postal">Código postal (opcional)</label>
                <input type="text" id="codigo_postal" name="codigo_postal" value="{{ old('codigo_postal') }}" maxlength="10">

                <button type="submit">Crear comedor</button>
            </form>
        </div>
    </div>
@endsection
