<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | Open Food Facts (interfaz I-2, docs/entregables/07-interfaces.md §2).
    | Solo lectura y solo desde el servidor. "contacto" va en el User-Agent,
    | como pide Open Food Facts; se configura en .env (OFF_CONTACTO).
    */
    'open_food_facts' => [
        'url' => env('OFF_URL', 'https://world.openfoodfacts.org'),
        'contacto' => env('OFF_CONTACTO', 'sin-contacto'),
        'segundos_de_espera' => 5,
        'consultas_por_minuto' => 10,
        'dias_de_cache' => 30,
    ],

    /*
    | Ingreso con Google (CU-31, interfaz I-5). Es el "ID de cliente web" que
    | se crea en Google Cloud (guía docs/guias/google-y-firebase.md). Lo usan
    | la web (botón de Google) y la app (Credential Manager lo pide como
    | "server client ID"), y el servidor lo compara con el "aud" del token.
    | Vacío = el botón "Ingresar con Google" no aparece.
    */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
    ],

    /*
    | Notificaciones push (CU-32, interfaz I-5). Dos archivos que se bajan de
    | la consola de Firebase (guía docs/guias/google-y-firebase.md) y se
    | guardan en storage/app/firebase/, carpeta que git ignora:
    |  - cuenta-de-servicio.json: clave privada con la que el SERVIDOR manda
    |    los mensajes. Es secreta (SEG-16).
    |  - google-services.json: datos públicos que la APP necesita para
    |    conectarse a Firebase; se los pasa GET /estado.
    | Si falta alguno, no se mandan push y la app no los pide.
    */
    'firebase' => [
        'cuenta_de_servicio' => env('FIREBASE_CUENTA_DE_SERVICIO', storage_path('app/firebase/cuenta-de-servicio.json')),
        'google_services' => env('FIREBASE_GOOGLE_SERVICES', storage_path('app/firebase/google-services.json')),
        'paquete_android' => 'ar.coco.app',
    ],

];
