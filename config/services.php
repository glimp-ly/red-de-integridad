<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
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
    'youtube' => [
        'channel_id' => env('YOUTUBE_CHANNEL_ID', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Configuración del Scraper de INFOBRAS (Contraloría General de la República)
    |--------------------------------------------------------------------------
    | Endpoint y credenciales para consultar el estado de obras públicas por CUI.
    */
    'infobras' => [
        'base_url' => env('INFOBRAS_BASE_URL', 'https://infobras.contraloria.gob.pe/InfobrasWeb'),
        'endpoint' => env('INFOBRAS_ENDPOINT', '/Mapa/MapaEstadistico/BusquedaAvanzada'),
        'method' => env('INFOBRAS_METHOD', 'POST'), // 'POST' o 'GET'
        'timeout' => (int) env('INFOBRAS_TIMEOUT', 60),
        'connect_timeout' => (int) env('INFOBRAS_CONNECT_TIMEOUT', 45),
        'max_retries' => (int) env('INFOBRAS_MAX_RETRIES', 3),
        'retry_delay' => (int) env('INFOBRAS_RETRY_DELAY', 2),
        'delay_min' => (float) env('INFOBRAS_DELAY_MIN', 2.0),
        'delay_max' => (float) env('INFOBRAS_DELAY_MAX', 3.5),
        'cookie' => env('INFOBRAS_COOKIE', ''),
        'user_agent' => env('INFOBRAS_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36'),
        'cache_ttl' => min(86400, max(60, (int) env('INFOBRAS_CACHE_TTL', 86400))),
        'proxy' => trim((string) (env('INFOBRAS_PROXY') ?: env('GOBIERNO_PROXY', ''))) ?: null,
    ],

    'oece' => [
        'cache_ttl' => min(86400, max(60, (int) env('OECE_CACHE_TTL', 86400))),
        'proxy' => trim((string) env('OECE_PROXY', '')) ?: null,
    ],

    'mef_api' => [
        'url' => rtrim((string) env('MEF_API_URL', ''), '/'),
    ],

        'contraloria' => [
        'url' => env('CONTRALORIA_URL', 'https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/BusquedaInformesCGR.ashx'),
        'referer' => env('CONTRALORIA_REFERER', 'https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/Avanzado.html'),
        'user_agent' => env('CONTRALORIA_USER_AGENT', 'RedIntegridadLambayeque-UniversidadSipan/1.0 (proyecto universitario)'),
        'timeout' => (int) env('CONTRALORIA_TIMEOUT', 20), 
        'cache_ttl' => min(86400, max(60, (int) env('CONTRALORIA_CACHE_TTL', 86400))),
        'page_size' => 50,
        'max_pages' => (int) env('CONTRALORIA_MAX_PAGES', 3),
        'cui_min_digitos' => 6,
        'cui_max_digitos' => 7,
        'proxy' => trim((string) (env('CONTRALORIA_PROXY') ?: env('GOBIERNO_PROXY', ''))) ?: null,
    ],

];
