{{--
    W-06 Alta (CU-18) o edición (CU-18 FA1) de un producto. Es el mismo
    formulario: si $producto->exists es verdadero, se está editando.
    - El stock inicial solo aparece en el alta (después el stock cambia
      únicamente con movimientos) y solo para quien puede cargar stock.
    - La unidad no se puede cambiar si el producto ya tiene movimientos.
--}}
@extends('layouts.app')

@php($editando = $producto->exists)

@section('titulo', $editando ? 'Editar producto' : 'Nuevo producto')

@section('contenido')
    <div class="tarjeta" style="max-width:40rem">
        <h1>{{ $editando ? 'Editar '.$producto->nombre : 'Nuevo producto' }}</h1>

        <form method="POST" action="{{ $editando ? route('comedores.stock.update', [$comedor, $producto]) : route('comedores.stock.store', $comedor) }}">
            @csrf
            @if ($editando) @method('PATCH') @endif

            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" value="{{ old('nombre', $producto->nombre) }}" required maxlength="120" placeholder="Arroz largo fino"
                   autocomplete="off"
                   @unless ($editando) data-sugerencias="{{ route('comedores.stock.sugerencias', $comedor) }}" data-destino="parecidos" @endunless>
            @include('parciales.error', ['campo' => 'nombre'])
            {{-- Alta: acá aparecen los productos que ya existen y empiezan igual (public/js/stock.js). --}}
            <div id="parecidos" class="ayuda" aria-live="polite"></div>

            {{-- El nombre es genérico ("Arroz largo fino", sin marca): así todas las
                 marcas del mismo arroz suman un solo stock y las recetas lo encuentran.
                 En el alta se puede cargar el primer código de barras con su marca;
                 después se agregan más desde la ficha. --}}
            <p class="ayuda">Escribí el producto sin la marca. Las marcas van con cada código de barras.</p>
            @unless ($editando)
                <div class="fila">
                    <div>
                        <label for="codigo_barras">Código de barras (opcional)</label>
                        <input type="text" id="codigo_barras" name="codigo_barras" value="{{ old('codigo_barras') }}" inputmode="numeric" maxlength="14">
                        @include('parciales.error', ['campo' => 'codigo_barras'])
                    </div>
                    <div>
                        <label for="marca">Marca de ese código (opcional)</label>
                        <input type="text" id="marca" name="marca" value="{{ old('marca') }}" maxlength="80">
                    </div>
                </div>
            @endunless

            <div class="fila">
                <div>
                    <label for="categoria_id">Categoría</label>
                    <select id="categoria_id" name="categoria_id" required>
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}" @selected(old('categoria_id', $producto->categoria_id) == $categoria->id)>{{ $categoria->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="unidad_medida_id">Unidad</label>
                    <select id="unidad_medida_id" name="unidad_medida_id" required @disabled($unidadBloqueada)>
                        @foreach ($unidades as $unidad)
                            <option value="{{ $unidad->id }}" @selected(old('unidad_medida_id', $producto->unidad_medida_id) == $unidad->id)>{{ $unidad->nombre }} ({{ $unidad->codigo }})</option>
                        @endforeach
                    </select>
                    @if ($unidadBloqueada)
                        <div class="ayuda">No se puede cambiar: el producto ya tiene movimientos.</div>
                    @endif
                    @include('parciales.error', ['campo' => 'unidad_medida_id'])
                </div>
            </div>

            <div class="fila">
                <div>
                    <label for="stock_minimo">Stock mínimo</label>
                    <input type="number" id="stock_minimo" name="stock_minimo" min="0" step="0.001" required
                           value="{{ old('stock_minimo', $editando ? $producto->stock_minimo + 0 : '') }}">
                    <div class="ayuda">Debajo de esta cantidad, el producto aparece en amarillo.</div>
                    @include('parciales.error', ['campo' => 'stock_minimo'])
                </div>
                @if (! $editando)
                    @can('registrar_movimientos', $comedor)
                        <div>
                            <label for="stock_inicial">Stock inicial (opcional)</label>
                            <input type="number" id="stock_inicial" name="stock_inicial" min="0" step="0.001" value="{{ old('stock_inicial') }}">
                            @include('parciales.error', ['campo' => 'stock_inicial'])
                        </div>
                    @endcan
                @endif
            </div>

            @if (! $editando)
                <label for="fecha_vencimiento">Vencimiento del stock inicial (opcional)</label>
                <input type="date" id="fecha_vencimiento" name="fecha_vencimiento" value="{{ old('fecha_vencimiento') }}" style="max-width:14rem">
                @include('parciales.error', ['campo' => 'fecha_vencimiento'])
            @endif

            <button type="submit">Guardar</button>
            <a class="boton secundario" href="{{ $editando ? route('comedores.stock.show', [$comedor, $producto]) : route('comedores.stock.index', $comedor) }}">Cancelar</a>
        </form>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/stock.js') }}" defer></script>
@endpush
