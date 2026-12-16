{{--
    W-03 Tablero del comedor. Muestra los accesos que corresponden a los
    roles de la persona. El menú del día, los productos por vencer y los
    avisos se agregan en las etapas siguientes
    (por eso algunas tarjetas dicen "Próximamente").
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
                <h3>Menú de hoy</h3>
                @forelse ($deHoy as $m)
                    <p style="margin:.2rem 0"><strong>{{ $m->turno->nombre }}:</strong> {{ $m->receta->nombre }} <span class="ayuda">({{ $m->estado->nombre() }})</span></p>
                @empty
                    <p>No hay menú programado para hoy.</p>
                @endforelse
                <a class="boton" href="{{ route('comedores.cocina.hoy', $comedor) }}">Ver menú de hoy</a>
            </div>
        @endcan
        @can('ver_stock', $comedor)
            <div class="tarjeta">
                <h3>Stock</h3>
                <p>{{ $comedor->productos()->activos()->count() }} productos ·
                   {{ $comedor->productos()->activos()->stockBajo()->count() }} bajo el mínimo</p>
                <a class="boton" href="{{ route('comedores.stock.index', $comedor) }}">Ver stock</a>
            </div>
        @endcan
        @can('ver_menus', $comedor)
            <div class="tarjeta">
                <h3>Menú y recetas</h3>
                <p>{{ $comedor->recetas()->activas()->count() }} recetas ·
                   {{ $comedor->menus()->vigentes()->whereBetween('fecha', [today()->toDateString(), today()->addDays(6)->toDateString()])->count() }} menús en los próximos 7 días</p>
                <a class="boton" href="{{ route('comedores.menus.calendario', $comedor) }}">Ver calendario</a>
                <a class="boton secundario" href="{{ route('comedores.recetas.index', $comedor) }}">Recetas</a>
            </div>
        @endcan
        @can('gestionar_gastos', $comedor)
            <div class="tarjeta proximamente"><h3>Gastos</h3><p>Próximamente.</p></div>
        @endcan
        @can('gestionar_colaboradores', $comedor)
            <div class="tarjeta">
                <h3>Colaboradores</h3>
                <p>Invitá a tu equipo y elegí qué puede hacer cada persona.</p>
                <a class="boton" href="{{ route('comedores.colaboradores', $comedor) }}">Ver colaboradores</a>
            </div>
        @endcan
        @can('configurar_comedor', $comedor)
            <div class="tarjeta">
                <h3>Configuración</h3>
                <p>Turnos de comida y avisos automáticos.</p>
                <a class="boton" href="{{ route('comedores.configuracion', $comedor) }}">Configurar</a>
            </div>
        @endcan
    </div>
@endsection
