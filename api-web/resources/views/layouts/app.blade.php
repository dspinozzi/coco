{{--
    Plantilla general de las pantallas con sesión iniciada.

    Cada vista hace @extends('layouts.app') y completa:
      - @section('titulo')     → texto de la pestaña del navegador
      - @section('contenido')  → el cuerpo de la página

    Si la pantalla es de un comedor, el middleware "comedor" ya compartió las
    variables $comedorActual y $membresiaActual, y la barra muestra el menú
    del comedor. Las opciones aparecen según el permiso (@can), pero el
    servidor vuelve a controlar todo: esconder un botón no es seguridad.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo') – CoCo</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/coco.css') }}">
</head>
<body>
<header class="barra">
    <a class="marca" href="{{ route('comedores.index') }}"><x-logo /></a>

    @isset($comedorActual)
        <span class="comedor">{{ $comedorActual->nombre }}</span>
        <nav>
            <a href="{{ route('comedores.tablero', $comedorActual) }}"
               @class(['activo' => request()->routeIs('comedores.tablero')])>Inicio</a>
            @can('ver_stock', $comedorActual)
                <a href="{{ route('comedores.stock.index', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.stock.*')])>Stock</a>
            @endcan
            @can('ver_menus', $comedorActual)
                <a href="{{ route('comedores.cocina.hoy', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.cocina.*')])>Hoy</a>
                <a href="{{ route('comedores.menus.calendario', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.menus.*')])>Menú</a>
                <a href="{{ route('comedores.recetas.index', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.recetas.*')])>Recetas</a>
            @endcan
            @can('ver_avisos', $comedorActual)
                <a href="{{ route('comedores.postits.index', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.postits.*')])>Post-its</a>
            @endcan
            @can('gestionar_gastos', $comedorActual)
                <a href="{{ route('comedores.gastos.index', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.gastos.*')])>Gastos</a>
            @endcan
            @can('gestionar_colaboradores', $comedorActual)
                <a href="{{ route('comedores.colaboradores', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.colaboradores')])>Colaboradores</a>
            @endcan
            @can('configurar_comedor', $comedorActual)
                <a href="{{ route('comedores.configuracion', $comedorActual) }}"
                   @class(['activo' => request()->routeIs('comedores.configuracion')])>Configuración</a>
            @endcan
        </nav>
    @endisset

    <div class="usuario">
        @isset($comedorActual)
            {{-- Campana con la cantidad de avisos sin leer (CU-23). --}}
            @php($sinLeer = app(\App\Servicios\ServicioAvisos::class)->noLeidos($comedorActual, auth()->user()))
            <a href="{{ route('comedores.avisos.index', $comedorActual) }}" aria-label="Avisos{{ $sinLeer ? ": {$sinLeer} sin leer" : '' }}"
               @class(['campana', 'activo' => request()->routeIs('comedores.avisos.*')])>
                <x-icono nombre="bell" />
                @if ($sinLeer > 0)<span class="contador">{{ $sinLeer > 99 ? '99+' : $sinLeer }}</span>@endif
            </a>
        @endisset
        <a href="{{ route('comedores.index') }}">Mis comedores</a>
        <span>{{ auth()->user()->nombre }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="enlace" style="color:#fff">Salir</button>
        </form>
    </div>
</header>

<main>
    @include('parciales.mensajes')
    @yield('contenido')
</main>

{{-- Scripts que agrega cada pantalla con @push('scripts'). --}}
@stack('scripts')
</body>
</html>
