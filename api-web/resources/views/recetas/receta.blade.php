{{--
    W-07 Ficha de una receta: ingredientes para el rinde base y acciones.
    Antes de desactivar avisa cuántos menús futuros la usan (CU-01 FA2):
    esos menús se mantienen y se quitan aparte si hace falta (W-10).
--}}
@extends('layouts.app')

@section('titulo', $receta->nombre)

@section('contenido')
    <div class="tarjeta" style="max-width:44rem">
        <h1>{{ $receta->nombre }}</h1>
        <p>Rinde <strong>{{ $receta->porciones_base }} porciones</strong>.</p>
        @if ($receta->descripcion)
            <p style="white-space:pre-line">{{ $receta->descripcion }}</p>
        @endif

        <h2>Ingredientes</h2>
        <table>
            <thead><tr><th>Producto</th><th>Cantidad para {{ $receta->porciones_base }}</th><th>Stock hoy</th></tr></thead>
            <tbody>
            @foreach ($receta->ingredientes as $ingrediente)
                <tr>
                    <td>{{ $ingrediente->producto->nombre }}@if ($ingrediente->producto->marca) <span class="ayuda">– {{ $ingrediente->producto->marca }}</span>@endif</td>
                    <td>{{ \App\Soporte\Cantidad::paraMostrar($ingrediente->cantidad) }} {{ $ingrediente->producto->unidad->codigo }}</td>
                    <td><span class="semaforo {{ $ingrediente->producto->indicador() }}"></span> {{ $ingrediente->producto->stockParaMostrar() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>

        @if ($receta->activo)
            @can('gestionar_recetas', $comedor)
                <a class="boton" href="{{ route('comedores.recetas.edit', [$comedor, $receta]) }}">Editar</a>
            @endcan
            @can('programar_menus', $comedor)
                <a class="boton secundario" href="{{ route('comedores.menus.programar', $comedor) }}?receta={{ $receta->id }}">Programar</a>
            @endcan
        @else
            <p class="texto-alerta">Receta desactivada.</p>
        @endif
        <a class="boton secundario" href="{{ route('comedores.recetas.index', $comedor) }}">Volver</a>
    </div>

    @if ($receta->activo)
        @can('gestionar_recetas', $comedor)
            <div class="tarjeta" style="max-width:44rem">
                <h2>Desactivar</h2>
                <p class="ayuda">
                    La receta deja de ofrecerse para programar, pero no se borra.
                    @if ($menusFuturos > 0)
                        <strong class="texto-alerta">Tiene {{ $menusFuturos }} {{ $menusFuturos === 1 ? 'menú programado' : 'menús programados' }} de hoy en adelante:</strong>
                        se mantienen; si hay que sacarlos, usá "Quitar de varios días" en el calendario.
                    @endif
                </p>
                <form method="POST" action="{{ route('comedores.recetas.destroy', [$comedor, $receta]) }}"
                      onsubmit="return confirm('¿Desactivar {{ addslashes($receta->nombre) }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="secundario">Desactivar receta</button>
                </form>
            </div>
        @endcan
    @endif
@endsection
