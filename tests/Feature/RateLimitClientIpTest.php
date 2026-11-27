<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    TrustProxies::flushState();
    Http::preventStrayRequests();
});

test('rechaza suplantacion de X-Forwarded-For cuando TRUSTED_PROXIES esta vacio (cPanel directo)', function () {
    config(['trustedproxy.proxies' => null]);

    for ($i = 1; $i <= 30; $i++) {
        $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_FOR' => "198.51.100.{$i}",
        ])->getJson('/api/proyectos/123')->assertUnprocessable();
    }

    $this->withServerVariables([
        'REMOTE_ADDR' => '203.0.113.10',
        'HTTP_X_FORWARDED_FOR' => '198.51.100.250',
    ])->getJson('/api/proyectos/123')->assertTooManyRequests();
});

test('aisla el limite de 30 peticiones por IP real del cliente detras de proxy de confianza', function () {
    config(['trustedproxy.proxies' => '127.0.0.1']);

    for ($i = 1; $i <= 30; $i++) {
        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.10',
        ])->getJson('/api/proyectos/123')->assertUnprocessable();
    }

    $this->withServerVariables([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_FORWARDED_FOR' => '198.51.100.10',
    ])->getJson('/api/proyectos/123')->assertTooManyRequests();

    $this->withServerVariables([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_FORWARDED_FOR' => '198.51.100.20',
    ])->getJson('/api/proyectos/123')
        ->assertUnprocessable()
        ->assertHeader('X-RateLimit-Remaining', '29');
});

test('usa la IP mas a la derecha no confiable en X-Forwarded-For para evitar evasion', function () {
    config(['trustedproxy.proxies' => '127.0.0.1']);

    for ($i = 1; $i <= 30; $i++) {
        $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_FORWARDED_FOR' => "10.0.0.{$i}, 198.51.100.30",
        ])->getJson('/api/proyectos/123')->assertUnprocessable();
    }

    $this->withServerVariables([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_FORWARDED_FOR' => '10.0.0.99, 198.51.100.30',
    ])->getJson('/api/proyectos/123')->assertTooManyRequests();
});
