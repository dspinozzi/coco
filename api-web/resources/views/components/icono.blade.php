{{--
    Componente <x-icono nombre="package" />: dibuja un ícono de línea.

    Los íconos son de Lucide (licencia ISC, ver resources/iconos/LICENCIA-lucide.txt)
    y están copiados como archivos .svg en resources/iconos. Se insertan en el
    HTML (no como <img>) para que tomen el color del texto (stroke="currentColor")
    y se puedan pintar desde el CSS. Se usan con moderación: solo para ayudar a
    reconocer cada módulo de un vistazo, siempre acompañados de un texto.
--}}
@props(['nombre'])
<span {{ $attributes->merge(['class' => 'icono']) }} aria-hidden="true">{!! file_get_contents(resource_path("iconos/{$nombre}.svg")) !!}</span>
