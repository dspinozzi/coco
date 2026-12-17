{{--
    W-13 Cargar o corregir un gasto o una donación en dinero (CU-27).
    Gasto: fecha, categoría, monto, descripción y foto del ticket.
    Donación (FA1): fecha, monto, donante y descripción, sin categoría.
    El monto se escribe como en Argentina: 18500, 18.500 o 18.500,50.
--}}
@extends('layouts.app')

@php
    $editando = $gasto->exists;
    $esDonacion = $gasto->tipo->value === 'donacion';
    $titulo = ($editando ? 'Corregir ' : 'Cargar ').($esDonacion ? 'donación' : 'gasto');
    // Al corregir se muestra el monto como lo escribiría la persona: "18500,50".
    $monto = $gasto->monto ? \App\Soporte\Dinero::paraEditar((string) $gasto->monto) : '';
@endphp

@section('titulo', $titulo)

@section('contenido')
    <div class="tarjeta" style="max-width:36rem">
        <h1>{{ $titulo }}</h1>
        @if ($esDonacion)
            <p class="ayuda">Solo donaciones en <strong>dinero</strong>. La mercadería donada se carga en
                <a href="{{ route('comedores.stock.index', $comedor) }}">Stock</a>, como ingreso de tipo Donación.</p>
        @endif

        <form method="POST" enctype="multipart/form-data"
              action="{{ $editando ? route('comedores.gastos.update', [$comedor, $gasto]) : route('comedores.gastos.store', $comedor) }}">
            @csrf
            @if ($editando)
                @method('PATCH')
            @else
                <input type="hidden" name="tipo" value="{{ $gasto->tipo->value }}">
            @endif

            <div class="fila">
                <div>
                    <label for="fecha">Fecha</label>
                    <input type="date" id="fecha" name="fecha" required value="{{ old('fecha', $gasto->fecha->toDateString()) }}"
                           min="{{ $desde->toDateString() }}" max="{{ today()->toDateString() }}">
                    @include('parciales.error', ['campo' => 'fecha'])
                </div>
                <div>
                    <label for="monto">Monto en pesos</label>
                    <input type="text" id="monto" name="monto" inputmode="decimal" required maxlength="20" placeholder="18.500"
                           value="{{ old('monto', $monto) }}">
                    @include('parciales.error', ['campo' => 'monto'])
                </div>
            </div>

            @if ($esDonacion)
                <label for="donante">Quién donó (opcional)</label>
                <input type="text" id="donante" name="donante" maxlength="120" placeholder="Asociación Vecinal" value="{{ old('donante', $gasto->donante) }}">
                @include('parciales.error', ['campo' => 'donante'])
            @else
                <label for="categoria_id">Categoría</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">Elegí una categoría…</option>
                    @foreach ($categorias as $c)
                        <option value="{{ $c->id }}" @selected((int) old('categoria_id', $gasto->categoria_gasto_id) === $c->id)>{{ $c->nombre }}</option>
                    @endforeach
                </select>
                @include('parciales.error', ['campo' => 'categoria_id'])
            @endif

            <label for="descripcion">Descripción (opcional)</label>
            <input type="text" id="descripcion" name="descripcion" maxlength="150" placeholder="{{ $esDonacion ? 'Para la garrafa' : 'Verdulería Don José' }}"
                   value="{{ old('descripcion', $gasto->descripcion) }}">
            @include('parciales.error', ['campo' => 'descripcion'])

            @unless ($esDonacion)
                <label for="foto_comprobante">Foto del ticket (opcional)</label>
                <input type="file" id="foto_comprobante" name="foto_comprobante" accept="image/jpeg,image/png,image/webp">
                <p class="ayuda">JPG, PNG o WebP, hasta 5 MB.
                    @if ($gasto->foto_comprobante)
                        Ya tiene una: <a href="{{ route('comedores.gastos.comprobante', [$comedor, $gasto]) }}" target="_blank" rel="noopener">ver ticket</a>. Si subís otra, la reemplaza.
                    @endif
                </p>
                @include('parciales.error', ['campo' => 'foto_comprobante'])
            @endunless

            <p class="ayuda">Se pueden cargar y corregir registros desde el {{ $desde->format('d/m/Y') }}.</p>
            <button type="submit">Guardar</button>
            <a class="boton secundario" href="{{ route('comedores.gastos.index', [$comedor, 'mes' => $gasto->fecha->format('Y-m')]) }}">Volver</a>
        </form>
    </div>
@endsection
