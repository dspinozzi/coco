{{--
    W-03 Tablero del comedor. Muestra los accesos que corresponden a los
    roles de la persona: menú de hoy, stock, menú y recetas, post-its,
    gastos del mes, colaboradores y configuración.

    Cada tarjeta tiene título con ícono, un texto corto y, abajo de todo, la
    fila .acciones: así los botones quedan a la misma altura en todas las
    tarjetas de una fila, aunque los textos tengan largos distintos.
--}}
@extends('layouts.app')

@section('titulo', $comedor->nombre)

@section('contenido')
    <h1>{{ $comedor->nombre }}</h1>
    <p class="ayuda">
        {{ $comedor->direccion }}, {{ $comedor->localidad }} ·
        Tus roles:
        @foreach ($membresiaActual->roles as $rol)
            <span class="etiqueta">{{ $rol->nombre }}</span>
        @endforeach
    </p>

    <div class="accesos">
        @can('ver_menus', $comedor)
            @php($deHoy = $comedor->menus()->vigentes()->whereDate('fecha', today())->with(['turno', 'receta'])->get()->sortBy(fn ($m) => $m->turno->orden))
            <div class="tarjeta">
                <h3><x-icono nombre="cooking-pot" class="modulo cocina" /> Menú de hoy</h3>
                @forelse ($deHoy as $m)
                    <p class="renglon"><strong>{{ $m->turno->nombre }}:</strong> {{ $m->receta->nombre }} <span class="ayuda">({{ $m->estado->nombre() }})</span></p>
                @empty
                    <p>No hay menú programado para hoy.</p>
                @endforelse
                <div class="acciones"><a class="boton" href="{{ route('comedores.cocina.hoy', $comedor) }}">Ver menú de hoy</a></div>
            </div>
        @endcan
        @can('ver_stock', $comedor)
            <div class="tarjeta">
                <h3><x-icono nombre="package" class="modulo stock" /> Stock</h3>
                <p>{{ $comedor->productos()->activos()->count() }} productos ·
                   {{ $comedor->productos()->activos()->stockBajo()->count() }} bajo el mínimo</p>
                <div class="acciones"><a class="boton" href="{{ route('comedores.stock.index', $comedor) }}">Ver stock</a></div>
            </div>
        @endcan
        @can('ver_menus', $comedor)
            <div class="tarjeta">
                <h3><x-icono nombre="calendar-days" class="modulo menu" /> Menú y recetas</h3>
                <p>{{ $comedor->recetas()->activas()->count() }} recetas ·
                   {{ $comedor->menus()->vigentes()->whereBetween('fecha', [today()->toDateString(), today()->addDays(6)->toDateString()])->count() }} menús en los próximos 7 días</p>
                <div class="acciones">
                    <a class="boton" href="{{ route('comedores.menus.calendario', $comedor) }}">Calendario</a>
                    <a class="boton secundario" href="{{ route('comedores.recetas.index', $comedor) }}">Recetas</a>
                </div>
            </div>
        @endcan
        @can('ver_avisos', $comedor)
            @php($ultimos = app(\App\Servicios\ServicioPostits::class)->tablero($comedor, auth()->user(), auth()->user()->can('archivar_postit_ajeno', $comedor)))
            <div class="tarjeta">
                <h3><x-icono nombre="sticky-note" class="modulo postits" /> Post-its</h3>
                @forelse ($ultimos->take(2) as $postit)
                    <p class="renglon">“{{ \Illuminate\Support\Str::limit($postit->texto, 70) }}” <span class="ayuda">({{ $postit->autor->nombre }})</span></p>
                @empty
                    <p>No hay post-its pegados.</p>
                @endforelse
                @if ($ultimos->count() > 2)
                    <p class="ayuda">y {{ $ultimos->count() - 2 }} más</p>
                @endif
                <div class="acciones"><a class="boton" href="{{ route('comedores.postits.index', $comedor) }}">Ver el tablero</a></div>
            </div>
        @endcan
        @can('gestionar_gastos', $comedor)
            @php($resumenGastos = app(\App\Servicios\ServicioGastos::class)->resumen($comedor, today()->year, today()->month))
            <div class="tarjeta">
                <h3><x-icono nombre="wallet" class="modulo gastos" /> Gastos</h3>
                <p>Este mes: {{ \App\Soporte\Dinero::paraMostrar($resumenGastos['total_gastado']) }} gastados ·
                   {{ \App\Soporte\Dinero::paraMostrar($resumenGastos['total_donado']) }} donados</p>
                <div class="acciones">
                    <a class="boton" href="{{ route('comedores.gastos.create', $comedor) }}">Cargar gasto</a>
                    <a class="boton secundario" href="{{ route('comedores.gastos.index', $comedor) }}">Ver el mes</a>
                </div>
            </div>
        @endcan
        @can('gestionar_colaboradores', $comedor)
            <div class="tarjeta">
                <h3><x-icono nombre="users" class="modulo equipo" /> Colaboradores</h3>
                <p>Invitá a tu equipo y elegí qué puede hacer cada persona.</p>
                <div class="acciones"><a class="boton" href="{{ route('comedores.colaboradores', $comedor) }}">Ver colaboradores</a></div>
            </div>
        @endcan
        @can('configurar_comedor', $comedor)
            <div class="tarjeta">
                <h3><x-icono nombre="settings" class="modulo ajustes" /> Configuración</h3>
                <p>Turnos de comida y avisos automáticos.</p>
                <div class="acciones"><a class="boton" href="{{ route('comedores.configuracion', $comedor) }}">Configurar</a></div>
            </div>
        @endcan
    </div>
@endsection
