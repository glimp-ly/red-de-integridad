<?php

use App\Services\BuscadorCGRService;
use App\Services\InfobrasScraperService;
use App\Services\OecePerfilProvService;
use App\Services\Proyectos\ProyectoConsulta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Http::preventStrayRequests();
});

test('ProyectoConsulta envía proxy solo a los portales configurados y mantiene directos Consulta Amigable y OECE', function () {
    config([
        'proyectos.ssi_proxy' => 'http://u:p@proxy.local:8080',
        'services.infobras.proxy' => 'socks5h://u:p@proxy.local:1080',
        'services.contraloria.proxy' => 'http://u:p@proxy.local:8081',
        'services.oece.proxy' => null,
    ]);

    $captured = [];
    Http::fake(function ($request, $options) use (&$captured) {
        $captured[] = [
            'url' => $request->url(),
            'proxy' => $options['proxy'] ?? null,
        ];

        $url = $request->url();
        if (str_contains($url, 'Mapa/busqueda/obras')) {
            return Http::response([
                'Code' => 0,
                'Result' => [[
                    'codUniqInv' => '2314930',
                    'estObra' => 'En ejecución',
                    'montoObraSoles' => '100000',
                    'codigoObra' => '12345',
                    'rucEjecutor' => '20481446326',
                ]],
            ], 200);
        }
        if (str_contains($url, 'Navegar_7.aspx') || str_contains($url, 'Buscar_1.aspx')) {
            return Http::response('<html><body><table class="Data"></table></body></html>', 200);
        }

        return Http::response([], 200);
    });

    app(ProyectoConsulta::class)->consultar('2314930', ['year' => 2026]);

    $byHost = static function (string $needle) use ($captured): array {
        return array_values(array_filter($captured, static fn ($item) => str_contains($item['url'], $needle)));
    };

    expect($byHost('ofi5.mef.gob.pe'))->not->toBeEmpty();
    foreach ($byHost('ofi5.mef.gob.pe') as $req) {
        expect($req['proxy'])->toBe('http://u:p@proxy.local:8080');
    }

    expect($byHost('infobras.contraloria.gob.pe'))->not->toBeEmpty();
    foreach ($byHost('infobras.contraloria.gob.pe') as $req) {
        expect($req['proxy'])->toBe('socks5h://u:p@proxy.local:1080');
    }

    expect($byHost('appbp.contraloria.gob.pe'))->not->toBeEmpty();
    foreach ($byHost('appbp.contraloria.gob.pe') as $req) {
        expect($req['proxy'])->toBe('http://u:p@proxy.local:8081');
    }

    expect($byHost('apps5.mineco.gob.pe'))->not->toBeEmpty();
    foreach ($byHost('apps5.mineco.gob.pe') as $req) {
        expect($req['proxy'])->toBeNull();
    }

    expect($byHost('eap.oece.gob.pe'))->not->toBeEmpty();
    foreach ($byHost('eap.oece.gob.pe') as $req) {
        expect($req['proxy'])->toBeNull();
    }
});

test('ProyectoConsulta no configura proxy cuando los valores están vacíos o son espacios', function () {
    config([
        'proyectos.ssi_proxy' => '   ',
        'services.infobras.proxy' => '',
        'services.contraloria.proxy' => null,
        'services.oece.proxy' => ' ',
    ]);

    $captured = [];
    Http::fake(function ($request, $options) use (&$captured) {
        $captured[] = $options['proxy'] ?? null;

        if (str_contains($request->url(), 'Navegar_7.aspx') || str_contains($request->url(), 'Buscar_1.aspx')) {
            return Http::response('<html><body><table class="Data"></table></body></html>', 200);
        }

        return Http::response([], 200);
    });

    app(ProyectoConsulta::class)->consultar('2314930', ['year' => 2026]);

    expect($captured)->not->toBeEmpty();
    foreach ($captured as $proxy) {
        expect($proxy)->toBeNull();
    }
});

test('BuscadorCGRService aplica proxy cuando está configurado y lo omite cuando está vacío', function () {
    $captured = [];
    Http::fake(function ($request, $options) use (&$captured) {
        $captured[] = $options['proxy'] ?? null;

        return Http::response([], 200);
    });

    config(['services.contraloria.proxy' => 'http://proxy.test:3128']);
    app(BuscadorCGRService::class)->informesPorCui('2650667', true);

    config(['services.contraloria.proxy' => '   ']);
    app(BuscadorCGRService::class)->informesPorCui('2650667', true);

    expect($captured)->toBe(['http://proxy.test:3128', null]);
});

test('InfobrasScraperService resuelve proxy y el enriquecimiento en InfobrasApiController lo propaga', function () {
    config(['services.infobras.proxy' => '  http://proxy-cfg:8080  ']);

    $prop = new ReflectionProperty(InfobrasScraperService::class, 'proxy');
    $prop->setAccessible(true);

    $fromConfig = new InfobrasScraperService();
    expect($prop->getValue($fromConfig))->toBe('http://proxy-cfg:8080');

    $fromOverride = new InfobrasScraperService(['proxy' => 'socks5h://override:1080']);
    expect($prop->getValue($fromOverride))->toBe('socks5h://override:1080');

    $fromEmpty = new InfobrasScraperService(['proxy' => '   ']);
    expect($prop->getValue($fromEmpty))->toBeNull();

    $mock = Mockery::mock(InfobrasScraperService::class);
    $mock->shouldReceive('consultarPorCui')->once()->andReturn([
        'cui' => '2314930',
        'status' => 'success',
        'http_code' => 200,
        'total' => 1,
        'message' => 'OK',
        'data' => [[
            'codigo_infobras' => '998877',
            'nombre' => 'Obra Test',
        ]],
    ]);
    $this->app->instance(InfobrasScraperService::class, $mock);

    $captured = [];
    Http::fake(function ($request, $options) use (&$captured) {
        $captured[$request->url()] = $options['proxy'] ?? null;

        return Http::response('<html><body><div>ok</div></body></html>', 200);
    });

    $this->getJson('/api/infobras/cui/2314930')->assertOk();

    expect($captured)->toHaveCount(3);
    foreach ($captured as $proxy) {
        expect($proxy)->toBe('http://proxy-cfg:8080');
    }
});

test('OecePerfilProvService aplica proxy solo cuando services.oece.proxy está configurado', function () {
    $captured = [];
    Http::fake(function ($request, $options) use (&$captured) {
        $captured[] = $options['proxy'] ?? null;

        if (str_contains($request->url(), '/ficha/20481446326/resumen')) {
            return Http::response(['datosSunat' => [], 'conformacion' => [], 'antecedentes' => []], 200);
        }
        if (str_contains($request->url(), '/ficha/20481446326')) {
            return Http::response([
                'proveedorT01' => [
                    'codProv' => '20481446326',
                    'numRuc' => '20481446326',
                    'nomRzsProv' => 'PROVEEDOR SAC',
                ],
            ], 200);
        }

        return Http::response([], 200);
    });

    config(['services.oece.proxy' => null]);
    app(OecePerfilProvService::class)->consultarPorCui('20481446326', true);
    $sinProxy = $captured;

    $captured = [];
    config(['services.oece.proxy' => 'http://oece-proxy:8080']);
    app(OecePerfilProvService::class)->consultarPorCui('20481446326', true);
    $conProxy = $captured;

    expect($sinProxy)->toHaveCount(3);
    foreach ($sinProxy as $proxy) {
        expect($proxy)->toBeNull();
    }

    expect($conProxy)->toHaveCount(3);
    foreach ($conProxy as $proxy) {
        expect($proxy)->toBe('http://oece-proxy:8080');
    }
});
