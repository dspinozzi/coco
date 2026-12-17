{{--
    Categorías de gasto (CU-28), solo Administrador. Una fila por categoría
    con su nombre y "Activa". Una desactivada ya no se ofrece al cargar,
    pero sigue apareciendo en los meses donde tuvo gastos. Tiene que quedar
    al menos una activa.
--}}
@extends('layouts.app')

@section('titulo', 'Categorías de gasto')

@section('contenido')
    <div class="tarjeta" style="max-width:40rem">
        <h1>Categorías de gasto</h1>
        @include('parciales.error', ['campo' => 'nombre'])
        @include('parciales.error', ['campo' => 'activo'])

        <table>
            <thead><tr><th>Nombre</th><th style="text-align:center">Activa</th><th></th></tr></thead>
            <tbody>
            @foreach ($categorias as $c)
                <tr>
                    <td colspan="3" style="padding:0">
                        <form method="POST" action="{{ route('comedores.gastos.categorias.update', [$comedor, $c]) }}" class="fila-categoria">
                            @csrf @method('PATCH')
                            <input type="text" name="nombre" value="{{ $c->nombre }}" maxlength="50" required aria-label="Nombre de la categoría">
                            <label class="casilla" style="margin:0; justify-content:center"><input type="checkbox" name="activo" value="1" @checked($c->activo) aria-label="Activa"></label>
                            <button type="submit" class="secundario" style="margin:0">Aplicar</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <h2>Agregar categoría</h2>
        <form method="POST" action="{{ route('comedores.gastos.categorias.store', $comedor) }}" class="fila">
            @csrf
            <div><input type="text" name="nombre" maxlength="50" required placeholder="Mantenimiento" aria-label="Nombre de la categoría nueva"></div>
            <div class="angosto"><button type="submit" style="margin:0">Agregar</button></div>
        </form>

        <a class="boton secundario" href="{{ route('comedores.gastos.index', $comedor) }}">Volver a Gastos</a>
    </div>
@endsection
