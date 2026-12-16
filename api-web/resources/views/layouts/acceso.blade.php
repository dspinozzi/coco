{{--
    Plantilla de las pantallas de acceso (W-01): ingresar, registrarse y
    recuperar la contraseña. Una tarjeta centrada sobre fondo azul.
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
<div class="acceso">
    <div class="tarjeta">
        <p class="logo"><x-logo /></p>
        <p class="ayuda" style="text-align:center;margin-top:0">Comedores Comunitarios</p>
        @include('parciales.mensajes')
        @yield('contenido')
    </div>
</div>
</body>
</html>
