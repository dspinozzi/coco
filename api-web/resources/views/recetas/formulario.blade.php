{{--
    W-07 Alta (CU-01) o edición (CU-01 FA1) de una receta.

    Cada ingrediente es una fila con: buscador de producto (trae los
    productos del comedor que empiezan con lo escrito, por nombre o marca),
    cantidad para el rinde base y la unidad del producto, que se completa
    sola (S-3: no hay conversiones). public/js/recetas.js agrega y quita
    filas y hace la búsqueda.

    Cada fila manda producto_id y cantidad; "etiqueta" y "unidad" solo sirven
    para volver a mostrar la fila si el formulario vuelve con errores.
--}}
@extends('layouts.app')

@php
    $editando = $receta->exists;
    // Filas a mostrar: lo que se había escrito (si volvió con error) o lo guardado.
    $filas = old('ingredientes', $receta->ingredientes?->map(fn ($i) => [
        'producto_id' => $i->producto_id,
        'etiqueta' => $i->producto->nombre.($i->producto->marca ? ' – '.$i->producto->marca : ''),
        'unidad' => $i->producto->unidad->codigo,
        'cantidad' => \App\Soporte\Cantidad::paraMostrar($i->cantidad),
    ])->all() ?? []);
    if ($filas === []) {
        $filas = [['producto_id' => '', 'etiqueta' => '', 'unidad' => '', 'cantidad' => '']];
    }
@endphp

@section('titulo', $editando ? 'Editar receta' : 'Nueva receta')

@section('contenido')
    <div class="tarjeta" style="max-width:48rem">
        <h1>{{ $editando ? 'Editar '.$receta->nombre : 'Nueva receta' }}</h1>

        <form method="POST" action="{{ $editando ? route('comedores.recetas.update', [$comedor, $receta]) : route('comedores.recetas.store', $comedor) }}">
            @csrf
            @if ($editando) @method('PUT') @endif

            <div class="fila">
                <div>
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $receta->nombre) }}" required maxlength="120" placeholder="Guiso de lentejas">
                    @include('parciales.error', ['campo' => 'nombre'])
                </div>
                <div class="angosto" style="max-width:12rem">
                    <label for="porciones_base">Rinde (porciones)</label>
                    <input type="number" id="porciones_base" name="porciones_base" min="1" max="5000" required value="{{ old('porciones_base', $receta->porciones_base) }}">
                    @include('parciales.error', ['campo' => 'porciones_base'])
                </div>
            </div>

            <label for="descripcion">Preparación u observaciones (opcional)</label>
            <textarea id="descripcion" name="descripcion" rows="3" maxlength="5000">{{ old('descripcion', $receta->descripcion) }}</textarea>

            <h2>Ingredientes</h2>
            <p class="ayuda">Cantidades para el rinde de la receta. Escribí el comienzo del nombre o la marca y elegí el producto de la lista.</p>
            @include('parciales.error', ['campo' => 'ingredientes'])

            <div id="ingredientes" data-sugerencias="{{ route('comedores.stock.sugerencias', $comedor) }}">
                @foreach ($filas as $n => $fila)
                    @include('recetas.fila-ingrediente', ['n' => $n, 'fila' => $fila])
                @endforeach
            </div>
            {{-- Molde para filas nuevas: el JavaScript lo copia y cambia __N__ por un número. --}}
            <template id="molde-ingrediente">
                @include('recetas.fila-ingrediente', ['n' => '__N__', 'fila' => []])
            </template>

            <button type="button" class="secundario" id="agregar-ingrediente">+ Agregar ingrediente</button>
            @can('alta_producto', $comedor)
                <p class="ayuda">¿Falta un producto? <a href="{{ route('comedores.stock.create', $comedor) }}" target="_blank">Crealo en Stock</a> (se abre en otra pestaña) y después buscalo acá.</p>
            @endcan

            <div style="margin-top:1rem">
                <button type="submit">Guardar</button>
                <a class="boton secundario" href="{{ $editando ? route('comedores.recetas.show', [$comedor, $receta]) : route('comedores.recetas.index', $comedor) }}">Cancelar</a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/recetas.js') }}" defer></script>
@endpush
