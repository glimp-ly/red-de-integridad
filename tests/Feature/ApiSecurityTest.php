<?php

use App\Services\InfobrasScraperService;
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

test('cachea respuestas de OECE e INFOBRAS evitando peticiones repetidas al portal externo', function () {
    Http::fake([
        '*perfilprov-bus/1.0/ficha/20481446326' => Http::response([
            'dataInfo' => ['updatedTo' => '2026-12-01'],
            'proveedorT01' => [
                'codProv' => '20481446326',
                'numRuc' => '20481446326',
                'nomRzsProv' => 'EMPRESA CACHEADA SAC',
                'esHabilitado' => true,
                'esAptoContratar' => true,
            ],
        ]),
        '*ficha-proveedor-cns/1.0/ficha/20481446326/resumen' => Http::response([]),
        '*ficha-proveedor-cns/1.0/smv/20481446326/grupos' => Http::response([]),
        '*infobras.contraloria.gob.pe/*' => Http::response([
            'Code' => 0,
            'Result' => [],
        ]),
    ]);

    $this->getJson('/oece/proveedor/20481446326')->assertOk()
        ->assertJsonPath('desde_cache', false)
        ->assertJsonPath('data.proveedor.razon_social', 'EMPRESA CACHEADA SAC');

    $enviosDespuesPrimero = count(Http::recorded());

    $this->getJson('/oece/proveedor/20481446326')->assertOk()
        ->assertJsonPath('desde_cache', true);

    expect(count(Http::recorded()))->toBe($enviosDespuesPrimero);

    $this->mock(InfobrasScraperService::class, function ($mock) {
        $mock->shouldReceive('consultarPorCui')
            ->once()
            ->with('2234270', ['page' => 1, 'page_size' => 20])
            ->andReturn([
                'cui' => '2234270',
                'status' => 'not_found',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => 'Sin obras.',
            ]);
    });

    $this->getJson('/api/infobras/cui/2234270')->assertOk()
        ->assertJsonPath('desde_cache', false)
        ->assertJsonPath('status', 'not_found');

    $this->getJson('/api/infobras/cui/2234270')->assertOk()
        ->assertJsonPath('desde_cache', true);
});

test('refresh=1 omite la cache en OECE e INFOBRAS', function () {
    Http::fake([
        '*perfilprov-bus/1.0/ficha/20481446326' => Http::response([
            'dataInfo' => ['updatedTo' => '2026-12-01'],
            'proveedorT01' => [
                'codProv' => '20481446326',
                'numRuc' => '20481446326',
                'nomRzsProv' => 'EMPRESA EN VIVO SAC',
                'esHabilitado' => true,
                'esAptoContratar' => true,
            ],
        ]),
        '*ficha-proveedor-cns/1.0/ficha/20481446326/resumen' => Http::response([]),
        '*ficha-proveedor-cns/1.0/smv/20481446326/grupos' => Http::response([]),
    ]);

    $this->getJson('/oece/proveedor/20481446326')->assertOk()
        ->assertJsonPath('desde_cache', false);

    $enviosPrimero = count(Http::recorded());

    $this->getJson('/oece/proveedor/20481446326')->assertOk()
        ->assertJsonPath('desde_cache', true);

    expect(count(Http::recorded()))->toBe($enviosPrimero);

    $this->getJson('/oece/proveedor/20481446326?refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', false);

    expect(count(Http::recorded()))->toBeGreaterThan($enviosPrimero);

    $this->mock(InfobrasScraperService::class, function ($mock) {
        $mock->shouldReceive('consultarPorCui')
            ->twice()
            ->with('2234270', ['page' => 1, 'page_size' => 20])
            ->andReturn([
                'cui' => '2234270',
                'status' => 'not_found',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => 'Sin obras.',
            ]);
    });

    $this->getJson('/api/infobras/cui/2234270')->assertOk()
        ->assertJsonPath('desde_cache', false);

    $this->getJson('/api/infobras/cui/2234270?refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', false);
});

test('infobras extrae departamento sin desplazamiento con ubicacion vacia y enriquece sumario en pool', function () {
    Http::fake([
        '*infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosGenerales*' => Http::response('<html><body><table><tr><td>Responsable de la obra</td><td>MUNICIPALIDAD DISTRITAL DE CAYALTI</td></tr></table></body></html>'),
        '*infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosEjecucion*' => Http::response('<html><body><div>Sin ejecución</div></body></html>'),
        '*infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Sumario*' => Http::response('<html><body><div id="progress-circle-avance" aria-valuenow="100"></div><table><tr><td>CONTRATISTA</td><td>CONSORCIO CAYALTI</td></tr></table></body></html>'),
    ]);

    $this->mock(InfobrasScraperService::class, function ($mock) {
        $mock->shouldReceive('consultarPorCui')
            ->once()
            ->with('2138917', ['page' => 1, 'page_size' => 20])
            ->andReturn([
                'cui' => '2138917',
                'status' => 'success',
                'http_code' => 200,
                'total' => 1,
                'data' => [[
                    'codigo_infobras' => '135328',
                    'nombre_obra' => 'CONSTRUCCION AGUA POTABLE - DISTRITO DE CAYALTI - CHICLAYO - LAMBAYEQUE',
                    'ubicacion' => '',
                    'avance_fisico' => '0%',
                ]],
                'message' => '1 obra encontrada.',
            ]);
    });

    $this->getJson('/api/infobras/cui/2138917')->assertOk()
        ->assertJsonPath('data.0.departamento', 'LAMBAYEQUE')
        ->assertJsonPath('data.0.provincia', 'CHICLAYO')
        ->assertJsonPath('data.0.distrito', 'CAYALTI')
        ->assertJsonPath('data.0.avance_fisico', '100%')
        ->assertJsonPath('data.0.contratista', 'CONSORCIO CAYALTI');
});
