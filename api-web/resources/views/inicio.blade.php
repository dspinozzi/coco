{{--
    Portada de CoCo para quien no inició sesión (quien ya entró va directo a
    "Mis comedores", ver routes/web.php). Ofrece ingresar o registrarse.

    Usa la paleta pastel neutra de CoCo (ver public/css/coco.css) y las
    tipografías Nunito y Baloo Da 2 (marca), cargadas desde Google Fonts.
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }} – Comedores Comunitarios</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Baloo+Da+2:wght@700&family=Nunito:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        /* Estilos mínimos escritos a mano: en esta etapa no hace falta compilar CSS. */
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f5f3ee;
            color: #2b2f2e;
            font-family: 'Nunito', system-ui, sans-serif;
        }
        main {
            background: #fffdf9;
            border: 1px solid #e4dfd5;
            box-shadow: 0 4px 14px rgba(60,50,30,.05);
            padding: 2.5rem 3rem;
            border-radius: 1rem;
            text-align: center;
            max-width: 32rem;
        }
        h1 { margin: 0 0 .5rem; font-size: 2.5rem; font-family: 'Baloo Da 2', system-ui, sans-serif; color: #4f6f69; }
        a { color: #4f6f69; font-weight: 700; }
    </style>
</head>
<body>
<main>
    <h1>CoCo</h1>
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
