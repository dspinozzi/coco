{{--
    W-04 Configuración del comedor (CU-17), solo ADMIN:
      1. Datos del comedor.
      2. Centro de avisos: qué avisos automáticos se mandan y a qué hora.
      3. Turnos de comida (desayuno, almuerzo, retiro de vianda…).
--}}
@extends('layouts.app')

@section('titulo', 'Configuración')

@section('contenido')
    <h1>Configuración de {{ $comedor->nombre }}</h1>

    <div class="columnas">
        <div class="tarjeta">
            <h2 style="margin-top:0">Datos del comedor</h2>
            <form method="POST" action="{{ route('comedores.update', $comedor) }}">
                @csrf
                @method('PATCH')
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $comedor->nombre) }}" required maxlength="120">
                @include('parciales.error', ['campo' => 'nombre'])

                <label for="direccion">Dirección</label>
                <input type="text" id="direccion" name="direccion" value="{{ old('direccion', $comedor->direccion) }}" required maxlength="150">
                @include('parciales.error', ['campo' => 'direccion'])

                <div class="fila">
                    <div>
                        <label for="localidad">Localidad</label>
                        <input type="text" id="localidad" name="localidad" value="{{ old('localidad', $comedor->localidad) }}" required maxlength="80">
                    </div>
                    <div>
                        <label for="provincia">Provincia</label>
                        <input type="text" id="provincia" name="provincia" value="{{ old('provincia', $comedor->provincia) }}" required maxlength="60">
                    </div>
                </div>
                <label for="codigo_postal">Código postal</label>
                <input type="text" id="codigo_postal" name="codigo_postal" value="{{ old('codigo_postal', $comedor->codigo_postal) }}" maxlength="10">

                <button type="submit">Guardar datos</button>
            </form>
        </div>

        <div class="tarjeta">
            <h2 style="margin-top:0">Centro de avisos</h2>
            <p class="ayuda">Avisos automáticos que CoCo manda al equipo una vez por día. Cada persona puede, además, apagar los suyos.</p>
            <form method="POST" action="{{ route('comedores.update', $comedor) }}">
                @csrf
                @method('PATCH')
                {{-- Marca para que el controlador sepa que vienen las casillas (sin tildar = no se envían). --}}
                <input type="hidden" name="centro_de_avisos" value="1">

                <label class="casilla">
                    <input type="checkbox" name="alerta_vencimiento" value="1" @checked(old('alerta_vencimiento', $comedor->alerta_vencimiento))>
                    Avisar productos por vencer
                </label>
                <label for="dias_aviso_vencimiento">Avisar con cuántos días de anticipación</label>
                <input type="number" id="dias_aviso_vencimiento" name="dias_aviso_vencimiento" min="1" max="30"
                       value="{{ old('dias_aviso_vencimiento', $comedor->dias_aviso_vencimiento) }}">
                @include('parciales.error', ['campo' => 'dias_aviso_vencimiento'])

                <label class="casilla">
                    <input type="checkbox" name="alerta_menu_sin_confirmar" value="1" @checked(old('alerta_menu_sin_confirmar', $comedor->alerta_menu_sin_confirmar))>
                    Avisar menús que quedaron sin confirmar
                </label>

                <label for="hora_avisos">Hora de los avisos</label>
                <input type="time" id="hora_avisos" name="hora_avisos" value="{{ old('hora_avisos', $comedor->horaAvisosCorta()) }}">
                @include('parciales.error', ['campo' => 'hora_avisos'])

                <button type="submit">Guardar avisos</button>
            </form>
        </div>
    </div>

    <div class="tarjeta">
        <h2 style="margin-top:0">Turnos de comida</h2>
        <p class="ayuda">Los turnos ordenan el menú de cada día. Un turno que ya no se usa se desactiva (no se borra, porque hay menús que lo usaron).</p>
        <table>
            <thead><tr><th>Nombre</th><th>Hora</th><th>Modalidad</th><th>Orden</th><th>Activo</th><th></th></tr></thead>
            <tbody>
            @foreach ($turnos as $turno)
                <tr>
                    {{-- Cada fila es su propio formulario; el atributo form= une los campos con él. --}}
                    <td><input form="turno-{{ $turno->id }}" type="text" name="nombre" value="{{ $turno->nombre }}" required maxlength="50"></td>
                    <td><input form="turno-{{ $turno->id }}" type="time" name="hora" value="{{ $turno->horaCorta() }}"></td>
                    <td>
                        <select form="turno-{{ $turno->id }}" name="modalidad">
                            @foreach ($modalidades as $modalidad)
                                <option value="{{ $modalidad->value }}" @selected($turno->modalidad === $modalidad)>{{ $modalidad->nombre() }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input form="turno-{{ $turno->id }}" type="number" name="orden" value="{{ $turno->orden }}" min="0" max="255" style="width:5rem"></td>
                    <td><input form="turno-{{ $turno->id }}" type="checkbox" name="activo" value="1" @checked($turno->activo)></td>
                    <td>
                        <form id="turno-{{ $turno->id }}" method="POST" action="{{ route('comedores.turnos.update', [$comedor, $turno]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="secundario" style="margin:0">Guardar</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <h3>Agregar turno</h3>
        <form method="POST" action="{{ route('comedores.turnos.store', $comedor) }}" class="fila">
            @csrf
            <div>
                <label for="nuevo_nombre">Nombre</label>
                <input type="text" id="nuevo_nombre" name="nombre" required maxlength="50" placeholder="Retiro de vianda">
            </div>
            <div class="angosto">
                <label for="nuevo_hora">Hora</label>
                <input type="time" id="nuevo_hora" name="hora">
            </div>
            <div>
                <label for="nuevo_modalidad">Modalidad</label>
                <select id="nuevo_modalidad" name="modalidad">
                    @foreach ($modalidades as $modalidad)
                        <option value="{{ $modalidad->value }}">{{ $modalidad->nombre() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="angosto"><button type="submit">Agregar</button></div>
        </form>
        @include('parciales.error', ['campo' => 'nombre'])
        @include('parciales.error', ['campo' => 'hora'])
    </div>
@endsection
