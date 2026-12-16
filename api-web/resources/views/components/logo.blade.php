{{--
    Componente <x-logo />: el logo de CoCo (elegido por David el 16/12).

    Se lee "CoCo": las dos "C" son letras (tipografía Baloo Da 2) y las dos
    "o" son dibujos vistos desde arriba: la primera es la tapa de una olla
    (con su manija en el centro) y la segunda una sartén con su mango.

    Las letras se escriben como texto (no dentro del SVG) para que usen la
    misma tipografía de la página. Los colores salen de variables CSS
    (--logo-letra, --logo-trazo, --logo-relleno), así el mismo logo sirve
    sobre fondo claro y sobre la barra oscura (ver .logo-coco en coco.css).
--}}
<span {{ $attributes->merge(['class' => 'logo-coco']) }} role="img" aria-label="CoCo"><span aria-hidden="true">C</span><svg class="o" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="26" class="relleno"/><circle cx="30" cy="30" r="8" class="manija"/></svg><span aria-hidden="true">C</span><svg class="o sarten" viewBox="0 0 108 60" aria-hidden="true"><circle cx="30" cy="30" r="26" class="relleno"/><circle cx="30" cy="30" r="16" class="fondo-sarten"/><path d="M56 30 h46" class="mango"/></svg></span>
