{{--
    W-12 Gastos del mes (CU-29). Arriba, dos totales grandes: Gastado y
    Donado (nunca sumados entre sí, RN-17). Debajo, lo gastado por
    categoría con una barra simple y la lista de registros del mes. Se cambia
    de mes con las flechas. Solo ADMIN y GASTOS entran (Solo lectura no).
--}}
@extends('layouts.app')

@php
    use App\Soporte\Dinero;
    $nombreMes = ucfirst($mes->locale('es')->translatedFormat('F Y'));
@endphp

@section('titulo', 'Gastos')

@section('contenido')
    <div class="fila" style="align-items:center">
        <h1 style="margin:0">Gastos</h1>
        <div class="angosto" style="display:flex; gap:.5rem; flex-wrap:wrap">
            <a class="boton" style="margin:0" href="{{ route('comedores.gastos.create', $comedor) }}">+ Cargar gasto</a>
            <a class="boton secundario" style="margin:0" href="{{ route('comedores.gastos.create', [$comedor, 'tipo' => 'donacion']) }}">+ Cargar donación</a>
        </div>
    </div>

    {{-- Flechas de mes (FA de CU-29 paso 3). --}}
    <div class="selector-mes">
        <a class="boton secundario" href="{{ route('comedores.gastos.index', [$comedor, 'mes' => $mes->copy()->subMonthNoOverflow()->format('Y-m')]) }}" aria-label="Mes anterior">‹</a>
        <h2>{{ $nombreMes }}</h2>
        @unless ($esMesActual)
            <a class="boton secundario" href="{{ route('comedores.gastos.index', [$comedor, 'mes' => $mes->copy()->addMonthNoOverflow()->format('Y-m')]) }}" aria-label="Mes siguiente">›</a>
        @endunless
    </div>

    <div class="columnas">
        <div class="tarjeta total-grande">
            <span class="ayuda">Gastado</span>
            <strong>{{ Dinero::paraMostrar($resumen['total_gastado']) }}</strong>
        </div>
        <div class="tarjeta total-grande donado">
            <span class="ayuda">Donado en dinero</span>
            <strong>{{ Dinero::paraMostrar($resumen['total_donado']) }}</strong>
        </div>
    </div>

    <div class="tarjeta">
        <h2 style="margin-top:0">Gastado por categoría</h2>
        @forelse ($resumen['por_categoria'] as $c)
            <div class="barra-categoria">
                <span>{{ $c['categoria'] }}</span>
                <div class="pista"><div class="relleno" style="width: {{ max(2, $c['porcentaje']) }}%"></div></div>
                <span class="monto">{{ Dinero::paraMostrar($c['total']) }} <span class="ayuda">({{ str_replace('.', ',', $c['porcentaje']) }} %)</span></span>
            </div>
        @empty
            <p class="ayuda">No hay gastos cargados en {{ mb_strtolower($nombreMes) }}.</p>
        @endforelse
    </div>

    <div class="tarjeta">
        <div class="fila" style="align-items:center">
            <h2 style="margin:0">Registros del mes</h2>
            <div class="angosto" style="display:flex; gap:.5rem; flex-wrap:wrap">
                <a class="boton secundario" style="margin:0" href="{{ route('comedores.gastos.exportar', [$comedor, 'mes' => $mes->format('Y-m'), 'formato' => 'xlsx']) }}">Descargar Excel</a>
                <a class="boton secundario" style="margin:0" href="{{ route('comedores.gastos.exportar', [$comedor, 'mes' => $mes->format('Y-m')]) }}">CSV</a>
                @if ($esAdmin)
                    <a class="boton secundario" style="margin:0" href="{{ route('comedores.gastos.categorias', $comedor) }}">Categorías</a>
                @endif
            </div>
        </div>
        @if ($registros->isEmpty())
            <p>Todavía no hay registros en {{ mb_strtolower($nombreMes) }}.</p>
        @else
            <table>
                <thead><tr><th>Fecha</th><th>Detalle</th><th>Monto</th><th>Cargado por</th><th></th></tr></thead>
                <tbody>
                @foreach ($registros as $g)
                    <tr>
                        <td>{{ $g->fecha->format('d/m') }}</td>
                        <td>
                            @if ($g->tipo->value === 'donacion')
                                <span class="etiqueta donacion">Donación</span> {{ $g->donante }}
                            @else
                                <span class="etiqueta">{{ $g->categoria->nombre }}</span>
                            @endif
                            {{ $g->descripcion }}
                            @if ($g->foto_comprobante)
                                · <a href="{{ route('comedores.gastos.comprobante', [$comedor, $g]) }}" target="_blank" rel="noopener">Ver ticket</a>
                            @endif
                        </td>
                        <td style="white-space:nowrap">{{ Dinero::paraMostrar((string) $g->monto) }}</td>
                        <td class="ayuda">{{ $g->autor->nombreCompleto() }}</td>
                        <td style="white-space:nowrap">
                            @if (app(\App\Servicios\ServicioGastos::class)->esEditable($g, auth()->user(), $esAdmin))
                                <a href="{{ route('comedores.gastos.edit', [$comedor, $g]) }}">Corregir</a>
                                <form method="POST" action="{{ route('comedores.gastos.destroy', [$comedor, $g]) }}" style="display:inline"
                                      onsubmit="return confirm('¿Borrar este registro de {{ Dinero::paraMostrar((string) $g->monto) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="enlace">Borrar</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
        <p class="ayuda">Los registros se pueden corregir o borrar hasta un mes después de su fecha. La mercadería donada no se carga acá: va en Stock, como ingreso de tipo Donación.</p>
    </div>
@endsection
