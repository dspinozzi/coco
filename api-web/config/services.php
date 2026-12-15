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

];
