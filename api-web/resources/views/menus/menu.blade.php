{{--
    W-09 Detalle de un menú: qué se programó, para cuántas porciones y en
    qué estado está. Si sigue programado y no es de un día pasado se puede
    cambiar la receta o las porciones (CU-02 FA2) o quitarlo (W-10).
    La confirmación en cocina (CU-04) llega en la entrega 2 de la Etapa 5.
--}}
@extends('layouts.app')

@section('titulo', 'Menú del '.$menu->fecha->format('d/m'))

@section('contenido')
    <div class="tarjeta" style="max-width:40rem">
        <h1>{{ $menu->turno->nombre }} del {{ $menu->fecha->format('d/m/Y') }}</h1>
        <p><strong>{{ $menu->receta->nombre }}</strong> · {{ $menu->porciones_estimadas }} porciones ·
            Estado: <strong>{{ $menu->sinConfirmar() ? 'Sin confirmar' : $menu->estado->nombre() }}</strong></p>
        @if ($menu->programacion)
            <p class="ayuda">Programado junto con otros {{ $menu->programacion->dias_generados - 1 }} días
                (del {{ $menu->programacion->fecha_desde->format('d/m') }} al {{ $menu->programacion->fecha_hasta->format('d/m') }}).</p>
        @endif
        <a class="boton secundario" href="{{ route('comedores.recetas.show', [$comedor, $menu->receta]) }}">Ver receta</a>
        <a class="boton secundario" href="{{ route('comedores.menus.calendario', [$comedor, 'mes' => $menu->fecha->format('Y-m')]) }}">Volver al calendario</a>
    </div>

    @if ($modificable)
        @can('programar_menus', $comedor)
            <div class="tarjeta" style="max-width:40rem">
                <h2>Cambiar este día</h2>
                <form method="POST" action="{{ route('comedores.menus.update', [$comedor, $menu]) }}" class="fila">
                    @csrf @method('PATCH')
                    <div>
                        <label for="receta_id">Receta</label>
                        <select id="receta_id" name="receta_id">
                            @foreach ($recetas as $receta)
                                <option value="{{ $receta->id }}" @selected($menu->receta_id === $receta->id)>{{ $receta->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="angosto" style="max-width:9rem">
                        <label for="porciones_estimadas">Porciones</label>
                        <input type="number" id="porciones_estimadas" name="porciones_estimadas" min="1" max="5000" value="{{ $menu->porciones_estimadas }}">
                    </div>
                    <div class="angosto"><button type="submit">Guardar</button></div>
                </form>
            </div>

            <div class="tarjeta" style="max-width:40rem">
                <h2>Quitar</h2>
                <p class="ayuda">El menú no se borra: queda cancelado y se puede deshacer.</p>
                <a class="boton secundario" href="{{ route('comedores.menus.quitar', [$comedor, $menu, 'alcance' => 'solo_este']) }}">Quitar este día</a>
                <a class="boton secundario" href="{{ route('comedores.menus.quitar', [$comedor, $menu, 'alcance' => 'toda_la_carga']) }}">Quitar de varios días</a>
            </div>
        @endcan
    @endif
@endsection
