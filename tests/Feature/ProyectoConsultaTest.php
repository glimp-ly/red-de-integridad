<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
    Http::preventStrayRequests();
});

function htmlNavegar7ConFilas(array $filas): string
{
    $trs = '';
    foreach ($filas as $idx => $fila) {
        $trs .= sprintf(
            '<tr id="tr%d"><td><input type="radio" name="grp1" value="%s/%s/%s/0/0/0/0/0"></td><td>%s: %s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            $idx,
            $fila['codigo'],
            $fila['pia'],
            $fila['pim'],
            $fila['codigo'],
            $fila['descripcion'],
            $fila['pia'],
            $fila['pim'],
            $fila['certificacion'],
            $fila['comp_anual'],
            $fila['comp_mensual'],
            $fila['devengado'],
            $fila['girado'],
            $fila['avance']
        );
    }

    return "<html><body><table class=\"Data\">{$trs}</table></body></html>";
}

function htmlNavegar7Vacio(): string
{
    return '<html><body><table class="Data"></table></body></html>';
}

test('valida el CUI y los parámetros antes de realizar peticiones externas', function () {
    foreach (['0000000', '123', 'ABC1234', '12345678'] as $cui) {
        $this->getJson('/api/proyectos/'.$cui)->assertUnprocessable();
        $this->getJson('/api/proyectos/'.$cui.'/presupuesto')->assertUnprocessable();
    }

    $this->getJson('/api/proyectos/2000028?source=desconocida')->assertUnprocessable();
    $this->getJson('/api/proyectos/2000028?year=1990')->assertUnprocessable();

    Http::assertNothingSent();
});

test('extrae presupuesto directamente desde Consulta Amigable como fuente primaria sin activar fallback MEF', function () {
    $htmlNiv = htmlNavegar7ConFilas([[
        'codigo' => 'M',
        'descripcion' => 'GOBIERNOS LOCALES',
        'pia' => '1,089,897',
        'pim' => '302,809',
        'certificacion' => '169,451',
        'comp_anual' => '157,235',
        'comp_mensual' => '157,235',
        'devengado' => '138,635',
        'girado' => '138,635',
        'avance' => '45.8',
    ]]);
    $htmlFun = htmlNavegar7ConFilas([
        [
            'codigo' => '16',
            'descripcion' => 'COMUNICACIONES',
            'pia' => '0',
            'pim' => '244,574',
            'certificacion' => '169,451',
            'comp_anual' => '157,235',
            'comp_mensual' => '157,235',
            'devengado' => '138,635',
            'girado' => '138,635',
            'avance' => '56.7',
        ],
        [
            'codigo' => '21',
            'descripcion' => 'CULTURA Y DEPORTE',
            'pia' => '1,089,897',
            'pim' => '58,235',
            'certificacion' => '0',
            'comp_anual' => '0',
            'comp_mensual' => '0',
            'devengado' => '0',
            'girado' => '0',
            'avance' => '0.0',
        ],
    ]);

    Http::fake([
        '*Navegar_7.aspx*&1=' => Http::response($htmlNiv),
        '*Navegar_7.aspx*&8=' => Http::response($htmlFun),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*traeDetInvSSI' => Http::response([[
            'CODIGO_UNICO' => 2000028,
            'COD_SNIP' => null,
            'NOMBRE_INVERSION' => 'APOYO A LA COMUNICACION COMUNAL',
            'ESTADO' => 'ACTIVO',
            'COSTO_ACTUALIZADO' => 0,
            'ENTIDAD' => 'MUNICIPALIDAD DE PRUEBA',
            'DEV_ACUMULADO' => 174470710.22,
        ]]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => [
            ['codUniqInv' => '2000028', 'estObra' => 'En ejecución', 'montoObraSoles' => 500000, 'realAvanceFisico' => 80.5, 'rucEjecutor' => '20353947614', 'nombrDepartamento' => 'LAMBAYEQUE'],
            ['codUniqInv' => '9999999', 'estObra' => 'Ajena', 'montoObraSoles' => 1, 'rucEjecutor' => '20123456789'],
        ]]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
        '*perfilprov-bus*' => Http::response(['resultadoT01' => ['codigo' => '00'], 'tarjetasProvT01' => [
            ['numRuc' => '20353947614', 'nomRzsProv' => 'Proveedor Exacto SAC', 'esAptoContratar' => true],
        ]]),
        '*traeDevengSSI' => Http::response([['CODIGO_UNICO' => 2000028, 'MTO_PIM' => 999, 'DEV_ANIO1' => 999, 'MTO_DEVEN' => 999]]),
    ]);

    $response = $this->getJson('/api/proyectos/2000028?year=2026')->assertOk()
        ->assertJsonCount(8, 'fuentes')
        ->assertJsonPath('anio_fiscal', 2026)
        ->assertJsonPath('fuentes.presupuesto.estado', 'ok')
        ->assertJsonPath('fuentes.presupuesto.fuente_utilizada', 'consulta_amigable')
        ->assertJsonPath('fuentes.presupuesto.fallback_aplicado', false)
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 302809)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_anio_vigente_soles', 138635)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_acumulado_soles', 174470710.22)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.totales.pia', 1089897)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.totales.avance_pct', 45.8)
        ->assertJsonCount(2, 'fuentes.presupuesto.detalle_presupuestal.cadenas_funcionales.funciones')
        ->assertJsonCount(1, 'fuentes.infobras.datos')
        ->assertJsonCount(1, 'fuentes.proveedores.datos');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'traeDevengSSI'));
    Http::assertSent(fn ($request) => str_contains($request->url(), 'traeContratoSeaceDWH') && $request['codsnip'] === '0');

    // Caché en segunda petición y refresco forzado
    $this->getJson('/api/proyectos/2000028?year=2026')->assertOk()->assertJsonPath('desde_cache', true);

    Cache::flush();
    $this->getJson('/api/proyectos/2000028/presupuesto?year=2026')->assertOk()
        ->assertJsonPath('presupuesto.fuente_utilizada', 'consulta_amigable')
        ->assertJsonPath('presupuesto.fallback_aplicado', false)
        ->assertJsonPath('presupuesto.datos.0.pim_anio_vigente_soles', 302809);
});

test('usa Buscar_1.aspx como respaldo interno de Consulta Amigable cuando Navegar_7 viene vacío', function () {
    $buscarInicial = '<form><input type="hidden" name="__VIEWSTATE" value="VS1"><input type="hidden" name="__EVENTVALIDATION" value="EV1"></form>';
    $buscarCadFun = '<form><input type="hidden" name="__VIEWSTATE" value="VS2"><input type="hidden" name="__EVENTVALIDATION" value="EV2"><input type="checkbox" name="ctl00$CPH1$cblCadFun$3" value="Actividad/Proyecto"></form>';
    $buscarResultado = '<table><tr><td>05.014.0031</td><td>ORDEN PUBLICO Y SEGURIDAD</td></tr></table>';
    $defaultTabla = '<html><body><table><tr><td>ACT1</td><td>10,000</td><td>25,000</td><td>12,000</td><td>11,000</td><td>9,500</td><td>9,500</td><td>38.0</td></tr></table></body></html>';

    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::sequence()
            ->push($buscarInicial)
            ->push($buscarCadFun)
            ->push($buscarResultado),
        '*Default.aspx*' => Http::response($defaultTabla),
    ]);

    $this->getJson('/api/proyectos/2094320/presupuesto?year=2017')->assertOk()
        ->assertJsonPath('presupuesto.estado', 'ok')
        ->assertJsonPath('presupuesto.fuente_utilizada', 'consulta_amigable')
        ->assertJsonPath('presupuesto.fallback_aplicado', false)
        ->assertJsonPath('presupuesto.detalle_presupuestal.metodo', 'buscar_1')
        ->assertJsonPath('presupuesto.datos.0.pim_anio_vigente_soles', 25000)
        ->assertJsonPath('presupuesto.datos.0.devengado_anio_vigente_soles', 9500);
});

test('hace fallback automático al SSI del MEF cuando Consulta Amigable falla por error o bloqueo', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response('Service Unavailable', 503),
        '*Buscar_1.aspx*' => Http::response('Service Unavailable', 503),
        '*traeDetInvSSI' => Http::response([[
            'CODIGO_UNICO' => 2111665,
            'COD_SNIP' => '99123',
            'NOMBRE_INVERSION' => 'MEJORAMIENTO HOSPITAL CHANCAY',
            'ESTADO' => 'ACTIVO',
            'COSTO_ACTUALIZADO' => 5200000,
            'ENTIDAD' => 'GOBIERNO REGIONAL LIMA',
        ]]),
        '*traeDevengSSI' => Http::response([[
            'CODIGO_UNICO' => 2111665,
            'MTO_PIA' => 100000,
            'MTO_PIM' => 450000,
            'MTO_CERT' => 400000,
            'MTO_COMPROM' => 350000,
            'DEV_ANIO1' => 225000,
            'MTO_GIRADO' => 220000,
            'MTO_DEVEN' => 2677398.59,
            'PER_PRIM_DEVENG' => '201201',
            'PER_ULT_DEVENG' => '202607',
        ]]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2111665?year=2026')->assertOk()
        ->assertJsonPath('fuentes.presupuesto.estado', 'ok')
        ->assertJsonPath('fuentes.presupuesto.fuente_utilizada', 'mef_ssi')
        ->assertJsonPath('fuentes.presupuesto.fallback_aplicado', true)
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 450000)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_anio_vigente_soles', 225000)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_acumulado_soles', 2677398.59)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.totales.girado', null)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.girado_acumulado', 220000)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.periodo_ultimo_devengado', '202607');
});

test('hace fallback automático al SSI del MEF cuando Consulta Amigable no tiene ejecución en el año consultado', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDevengSSI' => Http::response([[
            'CODIGO_UNICO' => 2094320,
            'MTO_PIM' => 0,
            'DEV_ANIO1' => 0,
            'MTO_DEVEN' => 3620652.43,
            'PER_ULT_DEVENG' => '201703',
        ]]),
    ]);

    $this->getJson('/api/proyectos/2094320/presupuesto?year=2026')->assertOk()
        ->assertJsonPath('presupuesto.estado', 'ok')
        ->assertJsonPath('presupuesto.fuente_utilizada', 'mef_ssi')
        ->assertJsonPath('presupuesto.fallback_aplicado', true)
        ->assertJsonPath('presupuesto.datos.0.pim_anio_vigente_soles', 0)
        ->assertJsonPath('presupuesto.datos.0.devengado_acumulado_soles', 3620652.43)
        ->assertJsonPath('presupuesto.detalle_presupuestal.periodo_ultimo_devengado', '201703');
});

test('incluye FONAFE en fallback SSI y conserva respaldo local cuando ambos portales fallan después', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response('Blocked', 403),
        '*Buscar_1.aspx*' => Http::response('Blocked', 403),
        '*traeDetInvSSI' => Http::sequence()
            ->push([[
                'CODIGO_UNICO' => 2663079,
                'NOMBRE_INVERSION' => 'PROYECTO FONAFE',
                'ESTADO' => 'ACTIVO',
                'COSTO_ACTUALIZADO' => 1500,
                'SECTOR' => 'FONAFE',
            ]])
            ->push('Forbidden', 403),
        '*traeDevengSSI' => Http::sequence()
            ->push([['CODIGO_UNICO' => 2663079, 'MTO_PIM' => 10, 'DEV_ANIO1' => 5, 'MTO_DEVEN' => 20]])
            ->push('Forbidden', 403),
        '*traeFonafeSSI' => Http::sequence()
            ->push([['pimHistoricoPorAnio' => 50, 'totalEjecutadoAlMes' => 20, 'sumaTotalEjecAlMes' => 100]])
            ->push('Forbidden', 403),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2663079?year=2026')->assertOk()
        ->assertJsonPath('fuentes.presupuesto.fallback_aplicado', true)
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 60)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_anio_vigente_soles', 25)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_acumulado_soles', 120);

    Cache::flush();

    $this->getJson('/api/proyectos/2663079?year=2026')->assertOk()
        ->assertJsonPath('fuentes.mef.modo_origen', 'respaldo_local')
        ->assertJsonPath('fuentes.presupuesto.modo_origen', 'respaldo_local')
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 60);
});

test('aísla fallos totales de Consulta Amigable y MEF sin respaldo previo', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response('Down', 503),
        '*Buscar_1.aspx*' => Http::response('Down', 503),
        '*traeDevengSSI' => Http::response('<html>Incapsula</html>', 200),
    ]);

    $this->getJson('/api/proyectos/2999999/presupuesto?year=2026')->assertOk()
        ->assertJsonPath('presupuesto.estado', 'bloqueado')
        ->assertJsonPath('presupuesto.fallback_aplicado', true);
});

test('la interfaz web buscar-obra carga sin depender de archivos Vite', function () {
    $this->get('/buscar-obra')->assertOk()->assertSee('Código Único de Inversión');
    Http::assertNothingSent();
});

test('incluye enlace PDF y metadatos completos de Contraloría cuando hay informes coincidentes', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([[
            'CodigoInforme' => '2024CSI042700055',
            'NumeroInforme' => '056-2024-OCI/0427-SOO',
            'ModalidadServicio' => 'ORIENTACIÓN DE OFICIO',
            'Entidad' => 'MUNICIPALIDAD DISTRITAL DE MORROPE',
            'Descripcion' => 'INFORME CON CUI 2069706',
            'FechaPublicacion' => '2024/12/02',
            'RutaCloudInforme' => 'http://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI042700055&TIPOARCHIVO=ADJUNTO',
            'RutaCloudResumen' => 'http://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI042700055&TIPOARCHIVO=RE',
        ]]),
    ]);

    $this->getJson('/api/proyectos/2069706?year=2025')->assertOk()
        ->assertJsonPath('fuentes.control.estado', 'por_verificar')
        ->assertJsonPath('fuentes.control.datos.0.codigo_informe', '2024CSI042700055')
        ->assertJsonPath('fuentes.control.datos.0.numero_informe', '056-2024-OCI/0427-SOO')
        ->assertJsonPath('fuentes.control.datos.0.modalidad', 'ORIENTACIÓN DE OFICIO')
        ->assertJsonPath('fuentes.control.datos.0.entidad', 'MUNICIPALIDAD DISTRITAL DE MORROPE')
        ->assertJsonPath('fuentes.control.datos.0.pdf_informe', 'https://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI042700055&TIPOARCHIVO=ADJUNTO')
        ->assertJsonPath('fuentes.control.datos.0.pdf_resumen', 'https://apps8.contraloria.gob.pe/SPIC/srvDownload/ViewPDF?CRES_CODIGO=2024CSI042700055&TIPOARCHIVO=RE');
});

test('oece usa tarjetas como respaldo si ficha falla y omite ficha directa para CUI de 7 dígitos', function () {
    Http::fake([
        '*perfilprov-bus/1.0/ficha/20481446326' => Http::response('Gateway Timeout', 504),
        '*perfilprov-bus/1.0/tarjetas*searchText=20481446326*' => Http::response([
            'tarjetasProvT01' => [[
                'codProv' => '20481446326',
                'numRuc' => '20481446326',
                'nomRzsProv' => 'CONSTRUCTORA EJEMPLO SAC',
                'esHabilitado' => true,
                'esAptoContratar' => true,
            ], [
                'codProv' => '20481446327',
                'numRuc' => '20481446327',
                'nomRzsProv' => 'CONSTRUCTORA DOS SAC',
                'esHabilitado' => true,
                'esAptoContratar' => false,
            ]],
        ]),
        '*perfilprov-bus/1.0/tarjetas*searchText=2069706*' => Http::response([
            'tarjetasProvT01' => [],
        ]),
    ]);

    $this->getJson('/oece/proveedor/20481446326')->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.tipo_resultado', 'lista')
        ->assertJsonPath('data.proveedores.0.razon_social', 'CONSTRUCTORA EJEMPLO SAC');

    $this->getJson('/oece/proveedor/2069706')->assertStatus(404)
        ->assertJsonPath('success', false);

    Http::assertNotSent(fn ($request) => str_contains($request->url(), '/ficha/2069706'));
});

test('detecta el año automáticamente desde ULTIMO_DEVENGADO en Datos Abiertos cuando no hay ejecución en el año actual', function () {
    Http::fake([
        '*datastore_search*' => Http::response([
            'sucess' => 'true',
            'records' => [[
                'CODIGO_UNICO' => '2094320',
                'ANIO_PROCESO' => '2026',
                'PIM_ANIO_ACTUAL' => '0',
                'PIA_ANIO_ACTUAL' => '0',
                'DEV_ANIO_ACTUAL' => '0.0',
                'CERTIF_ANIO_ACTUAL' => '',
                'COMPROM_ANUAL_ANIO_ACTUAL' => '',
                'ULTIMO_DEVENGADO' => '201703',
            ]],
        ]),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([[
            'CODIGO_UNICO' => 2094320,
            'NOMBRE_INVERSION' => 'MEJORAMIENTO DEMO',
            'ESTADO' => 'ACTIVO',
            'COSTO_ACTUALIZADO' => 500000,
            'DEV_ACUMULADO' => 400000,
        ]]),
        '*traeDevengSSI' => Http::response([[
            'CODIGO_UNICO' => 2094320,
            'MTO_PIM' => 100000,
            'DEV_ANIO1' => 95000,
            'MTO_DEVEN' => 400000,
            'PER_ULT_DEVENG' => '201703',
        ]]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2094320')->assertOk()
        ->assertJsonPath('anio_fiscal', 2017)
        ->assertJsonPath('anio_detectado_automaticamente', true)
        ->assertJsonPath('anio_origen', 'datos_abiertos_mef_ultimo_devengado')
        ->assertJsonPath('fuentes.presupuesto.anio_fiscal', 2017);
});

test('detecta ANIO_PROCESO automáticamente desde Datos Abiertos cuando existe PIM o devengado en el año en curso', function () {
    Http::fake([
        '*datastore_search*' => Http::response([
            'sucess' => 'true',
            'records' => [[
                'CODIGO_UNICO' => '2234270',
                'ANIO_PROCESO' => '2026',
                'PIM_ANIO_ACTUAL' => '15200',
                'PIA_ANIO_ACTUAL' => '0.0',
                'DEV_ANIO_ACTUAL' => '0.0',
                'ULTIMO_DEVENGADO' => '202510',
            ]],
        ]),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2234270')->assertOk()
        ->assertJsonPath('anio_fiscal', 2026)
        ->assertJsonPath('anio_detectado_automaticamente', true)
        ->assertJsonPath('anio_origen', 'datos_abiertos_mef_activo');
});

test('usa el año actual como respaldo si Datos Abiertos del MEF falla al detectar el año', function () {
    $currentYear = (int) now()->format('Y');

    Http::fake([
        '*datastore_search*' => Http::response('Server Error', 500),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2000029')->assertOk()
        ->assertJsonPath('anio_fiscal', $currentYear)
        ->assertJsonPath('anio_detectado_automaticamente', true)
        ->assertJsonPath('anio_origen', 'anio_actual');
});

test('acota la cache a 24 horas maximo, usa cache sin refresh y actualiza en vivo cuando se solicita', function () {
    expect(config('proyectos.cache_segundos'))->toBe(86400);
    expect(config('services.infobras.cache_ttl'))->toBeLessThanOrEqual(86400);
    expect(config('services.oece.cache_ttl'))->toBeLessThanOrEqual(86400);
    expect(config('services.contraloria.cache_ttl'))->toBe(86400);

    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::response([[
            'CODIGO_UNICO' => 2000028,
            'NOMBRE_INVERSION' => 'OBRA CACHE Y VIVO',
            'ESTADO' => 'ACTIVO',
            'COSTO_ACTUALIZADO' => 50000,
        ]]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    // Primera consulta puebla caché de 24 h
    $this->getJson('/api/proyectos/2000028?year=2026')->assertOk()
        ->assertJsonPath('desde_cache', false);

    // Con casilla desmarcada (refresh=0), responde desde caché
    $this->getJson('/api/proyectos/2000028?year=2026&refresh=0')->assertOk()
        ->assertJsonPath('desde_cache', true);

    // Con casilla marcada (refresh=1), siempre actualiza en vivo sin bloqueo por defecto
    $this->getJson('/api/proyectos/2000028?year=2026&refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', false)
        ->assertJsonPath('refresh_cooldown_activo', false);

    $this->getJson('/api/proyectos/2000028?year=2026&refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', false)
        ->assertJsonPath('refresh_cooldown_activo', false);

    // Si se configura un cooldown explícito por entorno, protege frente a ráfagas
    config(['proyectos.refresh_cooldown_segundos' => 10]);

    $this->getJson('/api/proyectos/2000028?year=2026&refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', false)
        ->assertJsonPath('refresh_cooldown_activo', false);

    $this->getJson('/api/proyectos/2000028?year=2026&refresh=1')->assertOk()
        ->assertJsonPath('desde_cache', true)
        ->assertJsonPath('refresh_cooldown_activo', true);
});

test('respalda metadatos y devengado acumulado desde Datos Abiertos del MEF cuando SSI e Infobras fallan', function () {
    $htmlNiv = htmlNavegar7ConFilas([[
        'codigo' => 'E',
        'descripcion' => 'GOBIERNO NACIONAL',
        'pia' => '0',
        'pim' => '9,826',
        'certificacion' => '1,826',
        'comp_anual' => '1,826',
        'comp_mensual' => '1,826',
        'devengado' => '1,826',
        'girado' => '1,826',
        'avance' => '18.6',
    ]]);

    Http::fake([
        '*datastore_search*' => Http::response([
            'records' => [[
                'CODIGO_UNICO' => '2201328',
                'CODIGO_SNIP' => '225269',
                'NOMBRE_INVERSION' => 'MEJORAMIENTO MANGLARES DE TUMBES',
                'ENTIDAD' => 'MINISTERIO DE COMERCIO EXTERIOR Y TURISMO - MINCETUR',
                'DEPARTAMENTO' => 'TUMBES',
                'ESTADO' => 'ACTIVO',
                'COSTO_ACTUALIZADO' => '13074650.16',
                'ANIO_PROCESO' => '2026',
                'PIM_ANIO_ACTUAL' => '9826',
                'DEVEN_ACUMUL_ANIO_ANT' => '1000000.00',
                'DEV_ANIO_ACTUAL' => '1826.00',
            ]],
        ]),
        '*Navegar_7.aspx*&1=' => Http::response($htmlNiv),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*traeDetInvSSI' => Http::response('Forbidden', 403),
        '*Mapa/busqueda/obras*' => Http::response('Gateway Timeout', 504),
        '*traeContratoSeaceDWH' => Http::response('Forbidden', 403),
        '*BusquedaInformesCGR.ashx*' => Http::response('Timeout', 504),
    ]);

    $this->getJson('/api/proyectos/2201328')->assertOk()
        ->assertJsonPath('anio_fiscal', 2026)
        ->assertJsonPath('proyecto.nombre', 'MEJORAMIENTO MANGLARES DE TUMBES')
        ->assertJsonPath('proyecto.entidad', 'MINISTERIO DE COMERCIO EXTERIOR Y TURISMO - MINCETUR')
        ->assertJsonPath('proyecto.departamento', 'TUMBES')
        ->assertJsonPath('fuentes.mef.estado', 'ok')
        ->assertJsonPath('fuentes.mef.via', 'Datos Abiertos MEF (respaldo SSI)')
        ->assertJsonPath('fuentes.mef.datos.0.costo_actualizado_soles', 13074650.16)
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 9826)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_acumulado_soles', 1001826);
});

test('enriquece contratos SEACE con metadatos HTTPS y distingue requiere_vinculo vs ok', function () {
    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::response('<html><body>Sin coincidencias</body></html>'),
        '*traeDetInvSSI' => Http::sequence()
            ->push([[
                'CODIGO_UNICO' => 2518752,
                'COD_SNIP' => '345678',
                'NOMBRE_INVERSION' => 'MEJORAMIENTO VIAL',
                'ENTIDAD' => 'GOBIERNO REGIONAL DE LAMBAYEQUE',
                'ESTADO' => 'ACTIVO',
                'COSTO_ACTUALIZADO' => 950000,
            ]])
            ->push([[
                'CODIGO_UNICO' => 2518753,
                'COD_SNIP' => null,
                'NOMBRE_INVERSION' => 'SIN SNIP SIN CONTRATO',
                'ENTIDAD' => 'ENTIDAD SIN SNIP',
                'ESTADO' => 'ACTIVO',
                'COSTO_ACTUALIZADO' => 100000,
            ]])
            ->push([[
                'CODIGO_UNICO' => 2518754,
                'COD_SNIP' => null,
                'NOMBRE_INVERSION' => 'SIN SNIP CON CONTRATO',
                'ENTIDAD' => 'ENTIDAD CON CONTRATO',
                'ESTADO' => 'ACTIVO',
                'COSTO_ACTUALIZADO' => 200000,
            ]]),
        '*traeDevengSSI' => Http::response([]),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::sequence()
            ->push([
                [
                    'COD_CONVOCATORIA' => '998877',
                    'NOMENCLATURA' => 'LP-SM-1-2026-GR.LAMB',
                    'FEC_CONVOCATORIA' => '2026-03-10',
                    'OBJETO_CONTRATAC' => 'Obra',
                    'DES_PROCESO' => 'EJECUCION DE OBRA',
                    'DES_ITEM' => 'TRAMO I',
                    'NUM_CONTRATO' => '001-2026',
                    'NOM_CONTRATISTA' => 'CONSORCIO NORTE',
                    'MTO_TOTAL' => '850000.50',
                    'FEC_SUSCRIPCION' => '2026-04-01',
                    'URL_CONTRATO' => 'https://prod2.seace.gob.pe/contrato/1.pdf',
                ],
                [
                    'NUM_CONTRATO' => '002-2026',
                    'NOM_CONTRATISTA' => 'CONSORCIO INSEGURO',
                    'MTO_TOTAL' => '12000',
                    'URL_CONTRATO' => 'javascript:alert(1)',
                ],
            ])
            ->push([])
            ->push([[
                'NUM_CONTRATO' => '003-2026',
                'NOM_CONTRATISTA' => 'CONSORCIO SIN SNIP',
                'MTO_TOTAL' => '50000',
                'URL_CONTRATO' => '//prod2.seace.gob.pe/contrato/3.pdf',
            ]]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2518752?year=2026')->assertOk()
        ->assertJsonPath('fuentes.seace.estado', 'ok')
        ->assertJsonPath('fuentes.seace.snip', '345678')
        ->assertJsonPath('fuentes.seace.entidad', 'GOBIERNO REGIONAL DE LAMBAYEQUE')
        ->assertJsonPath('fuentes.seace.datos.0.convocatoria', '998877')
        ->assertJsonPath('fuentes.seace.datos.0.nomenclatura', 'LP-SM-1-2026-GR.LAMB')
        ->assertJsonPath('fuentes.seace.datos.0.url_contrato', 'https://prod2.seace.gob.pe/contrato/1.pdf')
        ->assertJsonPath('fuentes.seace.datos.1.url_contrato', null);

    $this->getJson('/api/proyectos/2518753?year=2026')->assertOk()
        ->assertJsonPath('fuentes.seace.estado', 'requiere_vinculo');

    $this->getJson('/api/proyectos/2518754?year=2026')->assertOk()
        ->assertJsonPath('fuentes.seace.estado', 'ok')
        ->assertJsonPath('fuentes.seace.datos.0.url_contrato', 'https://prod2.seace.gob.pe/contrato/3.pdf');
});

test('detecta ultimo anio ejecutado desde traeDevengSSI para obras cerradas ausentes en Datos Abiertos y cachea 24h', function () {
    $htmlNiv = htmlNavegar7ConFilas([[
        'codigo' => 'M',
        'descripcion' => 'GOBIERNOS LOCALES',
        'pia' => '0',
        'pim' => '10,000',
        'certificacion' => '10,000',
        'comp_anual' => '10,000',
        'comp_mensual' => '10,000',
        'devengado' => '10,000',
        'girado' => '10,000',
        'avance' => '100.0',
    ]]);

    Http::fake([
        '*datastore_search*' => Http::response(['records' => null]),
        '*traeDetInvSSI' => Http::response([[
            'CODIGO_UNICO' => 2138917,
            'COD_SNIP' => '173562',
            'NOMBRE_INVERSION' => 'AGUA POTABLE COJAL Y NUEVA ESPERANZA',
            'ENTIDAD' => 'MUNICIPALIDAD DISTRITAL DE CAYALTI',
            'ESTADO' => 'CERRADO',
            'COSTO_ACTUALIZADO' => 2624416.9,
            'DEV_ACUMULADO' => 2593950.23,
        ]]),
        '*traeDevengSSI' => Http::response([[
            'CODIGO_UNICO' => 2138917,
            'MTO_PIM' => 0,
            'DEV_ANIO1' => 0,
            'MTO_DEVEN' => 2593950.23,
            'MTO_GIRADO' => 2593652.03,
            'PER_PRIM_DEVENG' => '201112',
            'PER_ULT_DEVENG' => '201506',
        ]]),
        '*Navegar_7.aspx*y=2015*&1=*' => Http::response($htmlNiv),
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Mapa/busqueda/obras*' => Http::response(['Code' => 0, 'Result' => []]),
        '*traeContratoSeaceDWH' => Http::response([]),
        '*BusquedaInformesCGR.ashx*' => Http::response([]),
    ]);

    $this->getJson('/api/proyectos/2138917')->assertOk()
        ->assertJsonPath('anio_fiscal', 2015)
        ->assertJsonPath('anio_detectado_automaticamente', true)
        ->assertJsonPath('anio_origen', 'ssi_mef_ultimo_devengado')
        ->assertJsonPath('fuentes.presupuesto.fuente_utilizada', 'consulta_amigable')
        ->assertJsonPath('fuentes.presupuesto.datos.0.pim_anio_vigente_soles', 10000)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_anio_vigente_soles', 10000)
        ->assertJsonPath('fuentes.presupuesto.datos.0.devengado_acumulado_soles', 2593950.23)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.girado_acumulado', 2593652.03)
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.periodo_primer_devengado', '201112')
        ->assertJsonPath('fuentes.presupuesto.detalle_presupuestal.periodo_ultimo_devengado', '201506');

    $enviosIniciales = count(Http::recorded());

    $this->getJson('/api/proyectos/2138917')->assertOk()
        ->assertJsonPath('desde_cache', true)
        ->assertJsonPath('anio_fiscal', 2015);

    expect(count(Http::recorded()))->toBe($enviosIniciales);
});

test('usa parametros modernos 33, 34 y 31 en fallback Buscar_1 para anios >= 2012', function () {
    $buscarInicial = '<form><input type="hidden" name="__VIEWSTATE" value="VS1"><input type="hidden" name="__EVENTVALIDATION" value="EV1"></form>';
    $buscarCadFun = '<form><input type="hidden" name="__VIEWSTATE" value="VS2"><input type="hidden" name="__EVENTVALIDATION" value="EV2"><input type="checkbox" name="ctl00$CPH1$cblCadFun$3" value="Actividad/Proyecto"></form>';
    $buscarResultado = '<table><tr><td>18.040.0089</td><td>SANEAMIENTO RURAL</td></tr></table>';
    $defaultTabla = '<html><body><table><tr><td>ACT1</td><td>0</td><td>10,000</td><td>10,000</td><td>10,000</td><td>10,000</td><td>10,000</td><td>100.0</td></tr></table></body></html>';

    Http::fake([
        '*Navegar_7.aspx*' => Http::response(htmlNavegar7Vacio()),
        '*Buscar_1.aspx*' => Http::sequence()
            ->push($buscarInicial)
            ->push($buscarCadFun)
            ->push($buscarResultado),
        '*Default.aspx*' => Http::response($defaultTabla),
    ]);

    $this->getJson('/api/proyectos/2138917/presupuesto?year=2015')->assertOk()
        ->assertJsonPath('presupuesto.estado', 'ok')
        ->assertJsonPath('presupuesto.detalle_presupuestal.metodo', 'buscar_1')
        ->assertJsonPath('presupuesto.datos.0.pim_anio_vigente_soles', 10000);

    Http::assertSent(fn ($req) => str_contains($req->url(), 'Default.aspx?y=2015&8=18&33=040&34=0089&31=2138917'));
});
