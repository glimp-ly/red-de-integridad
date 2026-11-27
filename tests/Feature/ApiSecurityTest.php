<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Http::preventStrayRequests();
});

test('incluye cabeceras de seguridad en respuestas web y no-store en APIs', function () {
    $this->get('/veeduria')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    $apiRes = $this->getJson('/api/declaraciones')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($apiRes->headers->get('Cache-Control'))->toContain('no-store');
});

test('la ficha oece muestra datos y enlace directo al portal oficial sin exponer JSON crudo', function () {
    Http::fake([
        '*perfilprov-bus/1.0/ficha/20481446326' => Http::response([
            'dataInfo' => ['updatedTo' => '2026-11-26'],
            'proveedorT01' => [
                'codProv' => '20481446326',
                'numRuc' => '20481446326',
                'nomRzsProv' => 'CONSTRUCTORA SEGURA SAC',
                'esHabilitado' => true,
                'esAptoContratar' => true,
            ],
        ]),
        '*ficha-proveedor-cns/1.0/ficha/20481446326/resumen' => Http::response([
            'datosSunat' => [
                'estado' => 'ACTIVO',
                'condicion' => 'HABIDO',
                'tipoEmpresa' => 'SOCIEDAD ANONIMA CERRADA',
                'departamento' => 'LAMBAYEQUE',
            ],
            'conformacion' => [],
            'antecedentes' => ['sanciones' => []],
        ]),
        '*ficha-proveedor-cns/1.0/smv/20481446326/grupos' => Http::response(['gruposeconomicos' => []]),
    ]);

    $this->get('/oece?cui=20481446326')
        ->assertOk()
        ->assertSee('CONSTRUCTORA SEGURA SAC')
        ->assertSee('https://apps.oece.gob.pe/perfilprov-ui/ficha/20481446326', false)
        ->assertDontSee('JSON completo')
        ->assertDontSee('<pre>', false);
});

test('rechaza identificadores inválidos, bloquea traversal desde tarjetas OECE y aplica rate limit', function () {
    $this->getJson('/oece/proveedor?cui=../../admin')->assertStatus(422);
    $this->getJson('/oece/proveedor/a')->assertNotFound();

    Http::assertNothingSent();

    Http::fake([
        '*perfilprov-bus/1.0/tarjetas*searchText=2069706*' => Http::response([
            'tarjetasProvT01' => [[
                'codProv' => '../../admin',
                'numRuc' => '20481446326',
                'nomRzsProv' => 'PROVEEDOR PRUEBA',
                'esHabilitado' => true,
                'esAptoContratar' => true,
            ]],
        ]),
    ]);

    $this->getJson('/oece/proveedor/2069706')->assertOk()
        ->assertJsonPath('data.tipo_resultado', 'lista');

    Http::assertNotSent(fn ($req) => str_contains($req->url(), '../../admin'));

    Cache::flush();
    for ($i = 1; $i <= 30; $i++) {
        $this->getJson('/oece/proveedor?cui=x')->assertStatus(422);
    }
    $this->getJson('/oece/proveedor?cui=x')->assertTooManyRequests();
});

test('protege rutas api de infobras contra CUI inválido, lotes grandes y abuso de peticiones', function () {
    $this->getJson('/api/infobras/cui/0001')->assertNotFound();
    $this->postJson('/api/infobras/consultar', ['cui' => 'abc'])->assertStatus(422);
    $this->postJson('/api/infobras/consultar-lote', [
        'cuis' => array_fill(0, 11, '2234270'),
    ])->assertStatus(422);
    $this->postJson('/api/infobras/consultar-lote', [
        'cuis' => ['2234270', 'no-valido'],
    ])->assertStatus(422);

    Http::assertNothingSent();

    Cache::flush();
    for ($i = 1; $i <= 5; $i++) {
        $this->postJson('/api/infobras/consultar-lote', ['cuis' => ['abc']])->assertStatus(422);
    }
    $this->postJson('/api/infobras/consultar-lote', ['cuis' => ['abc']])->assertTooManyRequests();
});

test('filtra URLs inseguras o fuera de gob.pe en PDFs de Contraloría', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response('<html><body><table class="Data"></table></body></html>'),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([[
            'CodigoInforme' => '2024TEST01',
            'NumeroInforme' => '001-2024-OCI',
            'Descripcion' => 'INFORME',
            'FechaPublicacion' => '2024/12/02',
            'RutaCloudInforme' => 'javascript:alert(1)',
            'RutaCloudResumen' => 'https://evil.example.com/phishing.pdf',
        ]]),
    ]);

    $this->getJson('/api/proyectos/2069706?year=2025')->assertOk()
        ->assertJsonPath('fuentes.control.datos.0.pdf_informe', null)
        ->assertJsonPath('fuentes.control.datos.0.pdf_resumen', null);
});
