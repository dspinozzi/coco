{{--
    Portada de CoCo para quien no inició sesión (quien ya entró va directo a
    "Mis comedores", ver routes/web.php). Ofrece ingresar o registrarse.

    Usa los colores de la identidad visual de CoCo (#2f57a2 y #23325f) y la
    tipografía Baloo Da 2, cargada desde Google Fonts.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} – Comedores Comunitarios</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@400;700&display=swap" rel="stylesheet">
    <style>
        /* Estilos mínimos escritos a mano: en esta etapa no hace falta compilar CSS. */
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #23325f;
            color: #fff;
            font-family: 'Baloo Da 2', system-ui, sans-serif;
        }
        main {
            background: #2f57a2;
            padding: 2.5rem 3rem;
            border-radius: 1rem;
            text-align: center;
            max-width: 32rem;
        }
        h1 { margin: 0 0 .5rem; font-size: 2.5rem; }
        a { color: #fff; }
    </style>
</head>
<body>
<main>
    <h1><x-logo style="--logo-letra:#fff;--logo-trazo:#9db6e6;--logo-relleno:transparent" /></h1>
    <p>Comedores Comunitarios</p>
    <p>
        <a href="{{ route('login') }}" style="font-weight:700">Ingresar</a>
        &nbsp;·&nbsp;
        <a href="{{ route('registro') }}">Crear una cuenta</a>
    </p>
    {{-- Enlace a la ruta de la API que verifica la conexión con la base. --}}
    <p style="font-size:.9rem"><a href="{{ route('api.v1.estado') }}">Ver el estado de la API</a></p>
</main>
</body>
</html>
