<?php

$proxies = trim((string) env('TRUSTED_PROXIES', ''));

return [
    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | IPs o rangos CIDR de proxies de confianza separados por coma.
    | - Vacío (por defecto): cPanel directo (usa REMOTE_ADDR e ignora X-Forwarded-For).
    | - "127.0.0.1,::1": túnel local (cloudflared) o proxy interno en loopback.
    | - "*" o rangos IP de Cloudflare: solo si el servidor está exclusivamente detrás de Cloudflare.
    |
    */
    'proxies' => $proxies !== '' ? $proxies : null,
];
