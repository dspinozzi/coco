{{--
    W-07 Recetas del comedor (CU-01): lista de recetas activas con su rinde
    y cantidad de ingredientes. La búsqueda encuentra por comienzo de
    palabra ("arr" → "Arroz con pollo", "Guiso de arroz").
--}}
@extends('layouts.app')

@section('titulo', 'Recetas')

@section('contenido')
    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Recetas</h1>
        @can('gestionar_recetas', $comedor)
            <div class="angosto"><a class="boton" style="margin:0" href="{{ route('comedores.recetas.create', $comedor) }}">+ Nueva receta</a></div>
        @endcan
    </div>

    <form method="GET" action="{{ route('comedores.recetas.index', $comedor) }}" class="tarjeta fila" style="margin-top:1rem"
          data-busqueda-en-vivo data-resultados="resultados">
        <div>
            <label for="buscar">Buscar</label>
            <input type="text" id="buscar" name="buscar" value="{{ $buscar }}" placeholder="Escribí el comienzo del nombre" autocomplete="off">
        </div>
        <div class="angosto"><button type="submit">Buscar</button></div>
    </form>

    <div class="tarjeta" id="resultados" aria-live="polite">
        @if ($recetas->isEmpty())
            <p>No hay recetas para mostrar.</p>
        @else
            <table>
                <thead><tr><th>Receta</th><th>Rinde</th><th>Ingredientes</th></tr></thead>
                <tbody>
                @foreach ($recetas as $receta)
                    <tr>
                        <td><a href="{{ route('comedores.recetas.show', [$comedor, $receta]) }}"><strong>{{ $receta->nombre }}</strong></a></td>
                        <td>{{ $receta->porciones_base }} porciones</td>
                        <td class="ayuda">{{ $receta->ingredientes->map(fn ($i) => $i->producto->nombre)->implode(', ') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/stock.js') }}" defer></script>
@endpush
