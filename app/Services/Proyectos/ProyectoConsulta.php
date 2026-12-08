<?php

namespace App\Services\Proyectos;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ProyectoConsulta
{
    public function __construct(
        private PortalClient $client,
        private ConsultaAmigableService $consultaAmigable,
        private DatosLocales $local,
    ) {}

    public function consultar(string $cui, array $opciones = []): array
    {
        $refresh = (bool) ($opciones['refresh'] ?? false);
        $source = (string) ($opciones['source'] ?? 'auto');
        $yearOption = $opciones['year'] ?? null;
        $hasExplicitYear = $yearOption !== null && $yearOption !== '';
        $cooldownKey = "proyecto:refresh_cooldown:{$cui}";
        $cooldownActivo = $refresh && Cache::has($cooldownKey);
        $anioCacheKey = "proyecto:anio:v1:{$cui}";

        $anioCached = $hasExplicitYear
            ? ['year' => (int) $yearOption, 'automatico' => false, 'origen' => 'parametro', 'registro_datos_abiertos' => null, 'year_resolved' => true]
            : Cache::get($anioCacheKey);

        if (is_array($anioCached) && (! $refresh || $cooldownActivo)) {
            $cached = Cache::get("proyecto:v3:{$cui}:{$anioCached['year']}:{$source}");
            if ($cached !== null) {
                $cached['desde_cache'] = true;
                $cached['refresh_cooldown_activo'] = $cooldownActivo;
                $cached['anio_detectado_automaticamente'] = (bool) ($anioCached['automatico'] ?? false);
                $cached['anio_origen'] = (string) ($anioCached['origen'] ?? 'parametro');

                return $cached;
            }
        }

        if ($refresh) {
            $cooldownSeconds = max(0, (int) config('proyectos.refresh_cooldown_segundos', 0));
            if ($cooldownSeconds > 0) {
                Cache::put($cooldownKey, true, $cooldownSeconds);
            }
        }

        $fuentes = [];
        foreach (config('proyectos.fuentes') as $id => $fuente) {
            $fuentes[$id] = $fuente + [
                'estado' => 'pendiente',
                'via' => 'directa',
                'datos' => [],
                'mensaje' => null,
                'consulta_url' => null,
            ];
        }
        $fuentes['seace']['via'] = 'SSI del MEF · sección SEACE';
        $fuentes['dji']['via'] = 'pendiente de vínculo documental';
        $fuentes['cuaderno']['via'] = 'pendiente de acceso verificable';

        $ssiBase = rtrim((string) config('proyectos.ssi_url'), '/');
        $infobrasQuery = ['page' => 0, 'rowsPerPage' => 100, 'Parameters' => json_encode(['codSnip' => $cui])];
        $daUrl = (string) config('proyectos.datos_abiertos_url');
        $daResourceId = (string) config('proyectos.datos_abiertos_detalle_resource_id');
        $debeConsultarDatosAbiertos = ! $hasExplicitYear && (! is_array($anioCached) || $refresh) && $daUrl !== '' && $daResourceId !== '';

        // Pre-fase paralela rápida: identificación SSI, Datos Abiertos, INFOBRAS y Contraloría sin depender del año ni SNIP.
        $preRespuestas = Http::pool(function (Pool $pool) use ($ssiBase, $cui, $infobrasQuery, $daUrl, $daResourceId, $debeConsultarDatosAbiertos) {
            $reqs = [
                $this->client->configurePoolRequest($pool->as('mef'), true, ['proxy' => config('proyectos.ssi_proxy')])
                    ->asForm()
                    ->post("{$ssiBase}/invierteWS/Ssi/traeDetInvSSI", [
                        'id' => $cui,
                        'tipo' => 'SIAF',
                    ]),
                $this->client->configurePoolRequest($pool->as('infobras'), true, ['proxy' => config('services.infobras.proxy')])
                    ->post('https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/busqueda/obras?'.http_build_query($infobrasQuery)),
                $this->client->configurePoolRequest($pool->as('control'), true, ['proxy' => config('services.contraloria.proxy')])
                    ->get('https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/BusquedaInformesCGR.ashx', [
                        'ActionPage' => 'TransportType',
                        'Action' => 'loadInformesElastic',
                        'PageSize' => 20,
                        'PageNumber' => 1,
                        'pGeneral' => $cui,
                    ]),
            ];

            if ($debeConsultarDatosAbiertos) {
                $reqs[] = $this->client->configurePoolRequest($pool->as('datos_abiertos'), true, [], 8)
                    ->get($daUrl, [
                        'resource_id' => $daResourceId,
                        'filters' => json_encode(['CODIGO_UNICO' => $cui]),
                        'limit' => 1,
                    ]);
            }

            return $reqs;
        });

        $inversion = null;
        $obras = [];

        $this->intentar($fuentes['mef'], function () use ($cui, $ssiBase, &$inversion, $preRespuestas) {
            $url = "{$ssiBase}/invierteWS/Ssi/traeDetInvSSI";
            $rows = $this->client->json($preRespuestas['mef'] ?? null);
            $match = array_values(array_filter(
                $this->lista($rows, ['CODIGO_UNICO', 'NOMBRE_INVERSION', 'ESTADO', 'COSTO_ACTUALIZADO']),
                static fn ($r) => (string) ($r['CODIGO_UNICO'] ?? '') === $cui
            ));
            $inversion = $match[0] ?? null;
            if ($rows !== [] && $inversion === null) {
                throw new RuntimeException('La respuesta del MEF no confirma el CUI solicitado.');
            }

            return [
                'consulta_url' => $url,
                '_contextos' => $inversion === null ? [] : [array_intersect_key($inversion, array_flip([
                    'CODIGO_UNICO', 'COD_SNIP', 'NOMBRE_INVERSION', 'ENTIDAD', 'SECTOR', 'DEV_ACUMULADO',
                ]))],
                'datos' => array_map(fn ($r) => [
                    'nombre_inversion' => $r['NOMBRE_INVERSION'] ?? null,
                    'estado' => $r['ESTADO'] ?? null,
                    'costo_actualizado_soles' => $this->numero($r['COSTO_ACTUALIZADO'] ?? null),
                ], $match),
            ];
        });

        $abiertos = $debeConsultarDatosAbiertos
            ? $this->parsearRegistroDatosAbiertosResponse($preRespuestas['datos_abiertos'] ?? null, $cui)
            : ['row' => null, 'inversion' => $anioCached['registro_datos_abiertos'] ?? null];

        if ($inversion === null) {
            $registroAbierto = $abiertos['inversion'];
            if (
                $registroAbierto === null
                && $hasExplicitYear
                && in_array($fuentes['mef']['estado'], ['bloqueado', 'no_disponible'], true)
                && ($refresh || $this->local->respaldo($cui, 'mef') === null)
            ) {
                $registroAbierto = $this->consultarRegistroDatosAbiertos($cui)['inversion'];
            }

            if ($registroAbierto !== null) {
                $inversion = $registroAbierto;
                $fuentes['mef'] = array_replace($fuentes['mef'], [
                    'estado' => 'ok',
                    'via' => 'Datos Abiertos MEF (respaldo SSI)',
                    'consulta_url' => $daUrl,
                    '_contextos' => [array_intersect_key($inversion, array_flip([
                        'CODIGO_UNICO', 'COD_SNIP', 'NOMBRE_INVERSION', 'ENTIDAD', 'SECTOR', 'DEV_ACUMULADO',
                    ]))],
                    'mensaje' => 'SSI del MEF no respondió; metadatos obtenidos desde Datos Abiertos del MEF.',
                    'datos' => [[
                        'nombre_inversion' => $inversion['NOMBRE_INVERSION'] ?? null,
                        'estado' => $inversion['ESTADO'] ?? null,
                        'costo_actualizado_soles' => $this->numero($inversion['COSTO_ACTUALIZADO'] ?? null),
                    ]],
                ]);
            }
        }

        $this->intentar($fuentes['infobras'], function () use ($cui, &$obras, $preRespuestas, $infobrasQuery) {
            $url = 'https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/busqueda/obras';
            $rows = $this->client->json($preRespuestas['infobras'] ?? null);
            if (($rows['Code'] ?? null) !== 0 || ! is_array($rows['Result'] ?? null)) {
                throw new RuntimeException('Infobras cambió el formato de sus resultados.');
            }
            $obras = array_values(array_filter(
                $this->lista($rows['Result'], ['codUniqInv', 'estObra', 'montoObraSoles']),
                static fn ($r) => (string) ($r['codUniqInv'] ?? '') === $cui
            ));

            return [
                'consulta_url' => $url.'?'.http_build_query($infobrasQuery),
                '_contextos' => array_map(
                    static fn ($r) => array_intersect_key($r, array_flip([
                        'codUniqInv', 'codigoObra', 'rucEjecutor', 'nombreEjecutor', 'nombrObra', 'nombreEntidad', 'nombrDepartamento',
                    ])),
                    $obras
                ),
                'mensaje' => 'Se conservan solo obras cuyo CUI coincide exactamente. Hasta 100 resultados de la fuente.',
                'datos' => array_map(fn ($r) => [
                    'estado_obra' => $r['estObra'] ?? null,
                    'avance_fisico_porcentaje' => $this->porcentaje($r['realAvanceFisico'] ?? null),
                    'monto_obra_soles' => $this->numero($r['montoObraSoles'] ?? null),
                ], $obras),
            ];
        });

        // Resolver año fiscal real (Datos Abiertos o último periodo ejecutado en SSI para obras cerradas/finalizadas).
        $ssiDevengPrefetched = null;
        if ($hasExplicitYear) {
            $anioInfo = $anioCached;
        } elseif (! $refresh && is_array($anioCached)) {
            $anioCached['registro_datos_abiertos'] ??= null;
            $anioCached['year_resolved'] ??= ($anioCached['origen'] ?? 'anio_actual') !== 'anio_actual';
            $anioInfo = $anioCached;
        } else {
            $anioInfo = $this->resolverAnioConSsi($cui, $abiertos, $inversion, $ssiBase, $ssiDevengPrefetched);
        }
        $year = $anioInfo['year'];
        $cacheKey = "proyecto:v3:{$cui}:{$year}:{$source}";
        $cached = Cache::get($cacheKey);
        if (! $hasExplicitYear && $cached !== null && (! $refresh || $cooldownActivo)) {
            $cached['desde_cache'] = true;
            $cached['refresh_cooldown_activo'] = $cooldownActivo;
            $cached['anio_detectado_automaticamente'] = $anioInfo['automatico'];
            $cached['anio_origen'] = $anioInfo['origen'];

            return $cached;
        }

        $rucs = array_values(array_unique(array_filter(
            array_column($obras, 'rucEjecutor'),
            static fn ($ruc) => preg_match('/^[12][0-9]{10}$/D', (string) $ruc) === 1
        )));

        $codSnip = ($inversion['COD_SNIP'] ?? '') !== '' ? (string) $inversion['COD_SNIP'] : '0';
        $caUrls = $source !== 'mef' ? $this->consultaAmigable->buildNavegar7Urls($cui, $year) : [];
        $caTimeout = (int) config('proyectos.consulta_amigable_timeout', 35);
        $seaceTimeout = max(15, (int) config('proyectos.seace_timeout', 45));

        // Pool principal paralelo: Consulta Amigable + SEACE + OECE en una única oleada concurrente.
        $poolPrincipal = Http::pool(function (Pool $pool) use ($ssiBase, $cui, $source, $caUrls, $caTimeout, $codSnip, $rucs, $seaceTimeout, $ssiDevengPrefetched) {
            $reqs = [];

            if ($source === 'mef') {
                if ($ssiDevengPrefetched === null) {
                    $reqs[] = $this->client->configurePoolRequest($pool->as('presupuesto_ssi'), true, ['proxy' => config('proyectos.ssi_proxy')])
                        ->asForm()
                        ->post("{$ssiBase}/invierteWS/Dashboard/traeDevengSSI", [
                            'id' => $cui,
                            'tipo' => 'FINAN',
                        ]);
                }
            } else {
                foreach ($caUrls as $dim => $caUrl) {
                    $reqs[] = $this->client->configurePoolRequest($pool->as('ca:'.$dim), false, [], $caTimeout)
                        ->get($caUrl);
                }
            }

            $reqs[] = $this->client->configurePoolRequest($pool->as('seace'), true, ['proxy' => config('proyectos.ssi_proxy')], $seaceTimeout)
                ->asForm()
                ->post("{$ssiBase}/invierteWS/Ssi/traeContratoSeaceDWH", [
                    'id' => $cui,
                    'codsnip' => $codSnip,
                    'vers' => 'v2',
                ]);

            foreach (array_slice($rucs, 0, 5) as $ruc) {
                $reqs[] = $this->client->configurePoolRequest($pool->as('ruc:'.$ruc), true, ['proxy' => config('services.oece.proxy')])
                    ->get('https://eap.oece.gob.pe/perfilprov-bus/1.0/tarjetas', [
                        'searchText' => $ruc,
                        'pageSize' => 5,
                        'pageNumber' => 1,
                    ]);
            }

            return $reqs;
        });

        $caResultado = null;
        $caError = null;
        if ($source !== 'mef') {
            $caPoolResponses = [];
            foreach (array_keys($caUrls) as $dim) {
                $caPoolResponses[$dim] = $poolPrincipal['ca:'.$dim] ?? null;
            }

            $navParsed = $this->consultaAmigable->parseNavegar7Responses($cui, $year, $caUrls, $caPoolResponses);
            if ($navParsed['totales'] !== []) {
                $caResultado = $navParsed;
            } elseif ($navParsed['error'] !== null) {
                $caError = $navParsed['error'];
            } else {
                $caResultado = $this->consultaAmigable->consultarFallbackBuscar1($cui, $year, $navParsed['consulta_url']);
            }
        }

        $fuentes['presupuesto'] = $this->resolverPresupuesto(
            $fuentes['presupuesto'],
            $cui,
            $year,
            $source,
            $inversion,
            $caResultado,
            $caError,
            $ssiDevengPrefetched ?? ($poolPrincipal['presupuesto_ssi'] ?? null),
        );

        $this->intentar($fuentes['seace'], function () use ($ssiBase, $poolPrincipal, $codSnip, $inversion) {
            $url = "{$ssiBase}/invierteWS/Ssi/traeContratoSeaceDWH";
            $rows = $this->client->json($poolPrincipal['seace'] ?? null);

            $contratos = $this->lista($rows, ['NUM_CONTRATO', 'NOM_CONTRATISTA', 'MTO_TOTAL']);

            return [
                'via' => 'SSI del MEF · sección SEACE',
                'consulta_url' => $url,
                'snip' => $codSnip !== '0' ? $codSnip : null,
                'entidad' => $inversion['ENTIDAD'] ?? null,
                'estado' => ($contratos === [] && $codSnip === '0') ? 'requiere_vinculo' : 'pendiente',
                'mensaje' => ($contratos === [] && $codSnip === '0')
                    ? 'El SSI-MEF no registra un código SNIP para este CUI, por lo que no es posible vincularlo a contratos SEACE.'
                    : ($contratos === []
                        ? 'SEACE no registra contratos suscritos para el código SNIP de este CUI. Esto no descarta procesos en curso sin contrato.'
                        : 'Contratos suscritos en SEACE, vinculados al CUI por el código SNIP del SSI. Incluye documento oficial cuando está publicado.'),
                'datos' => array_map(fn ($r) => [
                    'convocatoria' => $this->texto($r['COD_CONVOCATORIA'] ?? null),
                    'nomenclatura' => $this->texto($r['NOMENCLATURA'] ?? null),
                    'fecha_convocatoria' => $this->texto($r['FEC_CONVOCATORIA'] ?? null),
                    'objeto' => $this->texto($r['OBJETO_CONTRATAC'] ?? null),
                    'descripcion_proceso' => $this->texto($r['DES_PROCESO'] ?? null),
                    'descripcion_item' => $this->texto($r['DES_ITEM'] ?? null),
                    'numero_contrato' => $this->texto($r['NUM_CONTRATO'] ?? null),
                    'contratista' => $this->texto($r['NOM_CONTRATISTA'] ?? null),
                    'monto_contrato_soles' => $this->numero($r['MTO_TOTAL'] ?? null),
                    'fecha_suscripcion' => $this->texto($r['FEC_SUSCRIPCION'] ?? null),
                    'url_contrato' => $this->urlHttps($r['URL_CONTRATO'] ?? null),
                ], array_slice($contratos, 0, 100)),
            ];
        });

        $this->intentar($fuentes['control'], function () use ($preRespuestas) {
            $url = 'https://appbp.contraloria.gob.pe/BuscadorCGR/Informes/BusquedaInformesCGR.ashx';
            $rows = $this->client->json($preRespuestas['control'] ?? null);
            $validRows = $this->lista($rows, ['NumeroInforme', 'Descripcion', 'FechaPublicacion']);
            $normalizePdf = static function ($raw): ?string {
                if (! is_string($raw) || trim($raw) === '') {
                    return null;
                }
                $candidate = preg_replace('/^http:\/\//i', 'https://', trim($raw));
                if (! is_string($candidate) || filter_var($candidate, FILTER_VALIDATE_URL) === false) {
                    return null;
                }
                $scheme = strtolower((string) parse_url($candidate, PHP_URL_SCHEME));
                $host = strtolower((string) parse_url($candidate, PHP_URL_HOST));
                if ($scheme !== 'https' || ($host !== 'gob.pe' && ! str_ends_with($host, '.gob.pe'))) {
                    return null;
                }

                return $candidate;
            };

            return [
                'estado' => $validRows === [] ? 'sin_resultados' : 'por_verificar',
                'consulta_url' => $url,
                'mensaje' => $validRows === []
                    ? 'No se encontraron informes de control en el buscador de Contraloría para este CUI.'
                    : 'Se encontraron '.count($validRows).' informe(s) coincidente(s) por búsqueda textual de CUI en Contraloría. Verifica su relación leyendo el PDF oficial.',
                'datos' => array_map(static fn ($r) => [
                    'codigo_informe' => $r['CodigoInforme'] ?? null,
                    'numero_informe' => $r['NumeroInforme'] ?? null,
                    'modalidad' => $r['ModalidadServicio'] ?? null,
                    'entidad' => $r['Entidad'] ?? null,
                    'titulo' => $r['Descripcion'] ?? null,
                    'fecha_publicacion' => $r['FechaPublicacion'] ?? null,
                    'pdf_informe' => $normalizePdf($r['RutaCloudInforme'] ?? null),
                    'pdf_resumen' => $normalizePdf($r['RutaCloudResumen'] ?? null),
                ], $validRows),
            ];
        });

        if ($rucs === []) {
            $fuentes['proveedores']['estado'] = 'requiere_vinculo';
            $fuentes['proveedores']['mensaje'] = 'Se necesita el RUC del contratista asociado exactamente al CUI en Infobras.';
        } else {
            $this->intentar($fuentes['proveedores'], function () use ($rucs, $poolPrincipal) {
                $url = 'https://eap.oece.gob.pe/perfilprov-bus/1.0/tarjetas';
                $datos = [];
                foreach (array_slice($rucs, 0, 5) as $ruc) {
                    $rows = $this->client->json($poolPrincipal['ruc:'.$ruc] ?? null);
                    if (($rows['resultadoT01']['codigo'] ?? null) !== '00' || ! is_array($rows['tarjetasProvT01'] ?? null)) {
                        throw new RuntimeException('El buscador de proveedores no devolvió el formato esperado.');
                    }
                    foreach ($rows['tarjetasProvT01'] as $row) {
                        if ((string) ($row['numRuc'] ?? '') === (string) $ruc) {
                            $datos[] = [
                                'ruc' => (string) $ruc,
                                'razon_social' => $row['nomRzsProv'] ?? null,
                                'apto_contratar' => $row['esAptoContratar'] ?? null,
                            ];
                        }
                    }
                }

                return [
                    'datos' => $datos,
                    'consulta_url' => $url,
                    'mensaje' => 'RUC vinculado al CUI por Infobras y verificado exactamente en OECE (hasta 5 contratistas).',
                ];
            });
        }

        $fuentes['dji']['estado'] = 'requiere_vinculo';
        $fuentes['dji']['mensaje'] = 'DJI consulta personas, no CUI. Falta vínculo documental con funcionarios de la inversión.';
        $fuentes['cuaderno']['estado'] = 'requiere_verificacion';
        $fuentes['cuaderno']['mensaje'] = 'El buscador oficial de cuaderno de obra exige verificación interactiva (reCAPTCHA).';

        $aGuardar = [];
        foreach ($fuentes as $id => &$fuente) {
            $respaldoKey = $id === 'presupuesto' ? "presupuesto:{$year}" : $id;
            if (! $refresh && in_array($fuente['estado'], ['bloqueado', 'no_disponible'], true)) {
                $anterior = $this->local->respaldo($cui, $respaldoKey);
                if ($anterior !== null) {
                    $fuente = array_replace($fuente, $anterior);
                    $fuente['mensaje'] = trim(($fuente['mensaje'] ?? '').' La actualización en línea falló; se conserva la última respuesta válida.');
                }
            }

            $fuente['obtenido_en'] ??= in_array($fuente['estado'], ['ok', 'sin_resultados', 'por_verificar'], true)
                ? now()->toIso8601String()
                : null;
            $fuente['modo_origen'] ??= in_array($fuente['estado'], ['requiere_vinculo', 'requiere_verificacion'], true)
                ? 'pendiente'
                : 'en_linea';
            $fuente['corte_fuente'] ??= null;
            $fuente['antiguedad_horas'] = $fuente['obtenido_en'] === null
                ? null
                : max(0, (int) Carbon::parse($fuente['obtenido_en'])->diffInHours(now()));

            if ($fuente['modo_origen'] === 'en_linea') {
                $toSave = $fuente;
                unset($toSave['_contextos']);
                $aGuardar[$respaldoKey] = $toSave;
            }

            unset($fuente['_contextos']);
        }
        unset($fuente);

        if ($aGuardar !== []) {
            $this->local->guardarLote($cui, $aGuardar);
        }

        $conDatos = count(array_filter($fuentes, static fn ($f) => $f['datos'] !== []));
        $result = [
            'cui' => $cui,
            'anio_fiscal' => $year,
            'anio_detectado_automaticamente' => $anioInfo['automatico'],
            'anio_origen' => $anioInfo['origen'],
            'consultado_en' => now()->toIso8601String(),
            'desde_cache' => false,
            'refresh_cooldown_activo' => false,
            'resultado' => $conDatos > 0 ? 'parcial' : 'sin_datos_confirmados',
            'proyecto' => [
                'nombre' => $inversion['NOMBRE_INVERSION'] ?? $obras[0]['nombrObra'] ?? null,
                'entidad' => $inversion['ENTIDAD'] ?? $obras[0]['nombreEntidad'] ?? null,
                'departamento' => $obras[0]['nombrDepartamento'] ?? $inversion['DEPARTAMENTO'] ?? null,
            ],
            'fuentes' => $fuentes,
        ];

        if ($conDatos > 0 || $cached === null) {
            Cache::put($cacheKey, $result, $conDatos > 0 ? $this->cacheTtlSegundos() : 60);
        }
        if (! $hasExplicitYear && $conDatos > 0 && ! ($anioInfo['year_resolved'] ?? false)) {
            Cache::put($anioCacheKey, $anioInfo + ['year_resolved' => true], $this->cacheTtlSegundos());
        }

        return $result;
    }

    public function consultarPresupuesto(string $cui, array $opciones = []): array
    {
        $refresh = (bool) ($opciones['refresh'] ?? false);
        $source = (string) ($opciones['source'] ?? 'auto');
        $yearOption = $opciones['year'] ?? null;
        $hasExplicitYear = $yearOption !== null && $yearOption !== '';
        $cooldownKey = "presupuesto:refresh_cooldown:{$cui}";
        $cooldownActivo = $refresh && Cache::has($cooldownKey);
        $anioCacheKey = "proyecto:anio:v1:{$cui}";

        $anioCached = $hasExplicitYear
            ? ['year' => (int) $yearOption, 'automatico' => false, 'origen' => 'parametro', 'registro_datos_abiertos' => null, 'year_resolved' => true]
            : Cache::get($anioCacheKey);

        if (is_array($anioCached) && (! $refresh || $cooldownActivo)) {
            $cached = Cache::get("presupuesto:v3:{$cui}:{$anioCached['year']}:{$source}");
            if ($cached !== null) {
                $cached['desde_cache'] = true;
                $cached['refresh_cooldown_activo'] = $cooldownActivo;
                $cached['anio_detectado_automaticamente'] = (bool) ($anioCached['automatico'] ?? false);
                $cached['anio_origen'] = (string) ($anioCached['origen'] ?? 'parametro');

                return $cached;
            }
        }

        if ($refresh) {
            $cooldownSeconds = max(0, (int) config('proyectos.refresh_cooldown_segundos', 0));
            if ($cooldownSeconds > 0) {
                Cache::put($cooldownKey, true, $cooldownSeconds);
            }
        }

        $ssiDevengPrefetched = null;
        if ($hasExplicitYear) {
            $anioInfo = $anioCached;
        } elseif (! $refresh && is_array($anioCached)) {
            $anioCached['registro_datos_abiertos'] ??= null;
            $anioInfo = $anioCached;
        } else {
            $abiertos = $this->consultarRegistroDatosAbiertos($cui);
            $ssiBase = rtrim((string) config('proyectos.ssi_url'), '/');
            $anioInfo = $this->resolverAnioConSsi($cui, $abiertos, null, $ssiBase, $ssiDevengPrefetched, true);
        }
        $year = $anioInfo['year'];

        $cacheKey = "presupuesto:v3:{$cui}:{$year}:{$source}";
        $cached = Cache::get($cacheKey);
        if (! $hasExplicitYear && $cached !== null && (! $refresh || $cooldownActivo)) {
            $cached['desde_cache'] = true;
            $cached['refresh_cooldown_activo'] = $cooldownActivo;
            $cached['anio_detectado_automaticamente'] = $anioInfo['automatico'];
            $cached['anio_origen'] = $anioInfo['origen'];

            return $cached;
        }

        $base = config('proyectos.fuentes.presupuesto') + [
            'estado' => 'pendiente',
            'via' => 'directa',
            'datos' => [],
            'mensaje' => null,
            'consulta_url' => null,
        ];

        $caResultado = null;
        $caError = null;
        if ($source !== 'mef') {
            try {
                $caResultado = $this->consultaAmigable->consultar($cui, $year);
            } catch (Throwable $e) {
                $caError = $e;
            }
        }

        $ssiResponse = $ssiDevengPrefetched;
        if ($source === 'mef' && $ssiResponse === null) {
            $ssiBase = rtrim((string) config('proyectos.ssi_url'), '/');
            $ssiResponse = $this->safePostSsi("{$ssiBase}/invierteWS/Dashboard/traeDevengSSI", ['id' => $cui, 'tipo' => 'FINAN']);
        }

        $presupuesto = $this->resolverPresupuesto(
            $base,
            $cui,
            $year,
            $source,
            $anioInfo['registro_datos_abiertos'] ?? null,
            $caResultado,
            $caError,
            $ssiResponse,
        );
        if (! $refresh && in_array($presupuesto['estado'], ['bloqueado', 'no_disponible'], true)) {
            $anterior = $this->local->respaldo($cui, "presupuesto:{$year}");
            if ($anterior !== null) {
                $presupuesto = array_replace($presupuesto, $anterior);
            }
        }

        $presupuesto['obtenido_en'] ??= in_array($presupuesto['estado'], ['ok', 'sin_resultados'], true)
            ? now()->toIso8601String()
            : null;
        $presupuesto['modo_origen'] ??= 'en_linea';

        if ($presupuesto['modo_origen'] === 'en_linea') {
            $this->local->guardar($cui, "presupuesto:{$year}", $presupuesto);
        }

        $payload = [
            'cui' => $cui,
            'anio_fiscal' => $year,
            'anio_detectado_automaticamente' => $anioInfo['automatico'],
            'anio_origen' => $anioInfo['origen'],
            'consultado_en' => now()->toIso8601String(),
            'desde_cache' => false,
            'refresh_cooldown_activo' => false,
            'presupuesto' => $presupuesto,
        ];

        if ($presupuesto['datos'] !== [] || $cached === null) {
            Cache::put(
                $cacheKey,
                $payload,
                $presupuesto['datos'] !== [] ? $this->cacheTtlSegundos() : 60
            );
        }
        if (! $hasExplicitYear && $presupuesto['datos'] !== [] && ! ($anioInfo['year_resolved'] ?? false)) {
            Cache::put($anioCacheKey, $anioInfo + ['year_resolved' => true], $this->cacheTtlSegundos());
        }

        return $payload;
    }

    private function cacheTtlSegundos(): int
    {
        return min(86400, max(60, (int) config('proyectos.cache_segundos', 86400)));
    }

    /**
     * Determina el año fiscal a consultar usando Datos Abiertos del MEF o,
     * para obras cerradas/antiguas ausentes allí, el último periodo ejecutado del SSI.
     *
     * @param  array{row:?array,inversion:?array}  $abiertos
     * @return array{year:int,automatico:bool,origen:string,registro_datos_abiertos:?array,year_resolved:bool}
     */
    private function resolverAnioConSsi(
        string $cui,
        array $abiertos,
        ?array $inversion,
        string $ssiBase,
        mixed &$ssiDevengPrefetched,
        bool $allowSsiLookupIfInversionNull = false,
    ): array {
        $fallbackYear = (int) now()->format('Y');
        $resolved = $this->resolverAnioDesdeDatosAbiertosRow($abiertos['row'] ?? null);
        $resolvedYear = $resolved['year'];
        $origen = $resolved['origen'];

        if ($resolvedYear === null && ($inversion !== null || $allowSsiLookupIfInversionNull)) {
            if (($anioInvUlt = $this->extraerAnioValido($inversion['PER_ULT_DEVEN'] ?? null)) !== null) {
                $resolvedYear = $anioInvUlt;
                $origen = 'ssi_mef_ultimo_devengado';
            } elseif (($anioInvPrim = $this->extraerAnioValido($inversion['PER_PRIM_DEVEN'] ?? null)) !== null) {
                $resolvedYear = $anioInvPrim;
                $origen = 'ssi_mef_primer_devengado';
            } else {
                $ssiDevengPrefetched = $this->safePostSsi("{$ssiBase}/invierteWS/Dashboard/traeDevengSSI", [
                    'id' => $cui,
                    'tipo' => 'FINAN',
                ]);
                $ssiRow = $this->extraerFilaSsiDeveng($ssiDevengPrefetched, $cui);
                if (is_array($ssiRow)) {
                    if (($anioSsiUlt = $this->extraerAnioValido($ssiRow['PER_ULT_DEVENG'] ?? null)) !== null) {
                        $resolvedYear = $anioSsiUlt;
                        $origen = 'ssi_mef_ultimo_devengado';
                    } elseif (($anioSsiPrim = $this->extraerAnioValido($ssiRow['PER_PRIM_DEVENG'] ?? null)) !== null) {
                        $resolvedYear = $anioSsiPrim;
                        $origen = 'ssi_mef_primer_devengado';
                    }
                }
            }
        }

        $result = [
            'year' => $resolvedYear ?? $fallbackYear,
            'automatico' => true,
            'origen' => $origen,
            'registro_datos_abiertos' => $abiertos['inversion'] ?? null,
            'year_resolved' => $resolvedYear !== null,
        ];

        Cache::put(
            "proyecto:anio:v1:{$cui}",
            $result,
            $resolvedYear !== null ? $this->cacheTtlSegundos() : 60
        );

        return $result;
    }

    /**
     * @return array{year:?int,origen:string}
     */
    private function resolverAnioDesdeDatosAbiertosRow(?array $row): array
    {
        if (! is_array($row)) {
            return ['year' => null, 'origen' => 'anio_actual'];
        }

        $anioProceso = $this->extraerAnioValido($row['ANIO_PROCESO'] ?? null);
        $tieneMovimientoActual = false;
        foreach ([
            'PIM_ANIO_ACTUAL',
            'PIA_ANIO_ACTUAL',
            'DEV_ANIO_ACTUAL',
            'CERTIF_ANIO_ACTUAL',
            'COMPROM_ANUAL_ANIO_ACTUAL',
        ] as $campo) {
            if (($this->numero($row[$campo] ?? null) ?? 0.0) > 0.0) {
                $tieneMovimientoActual = true;
                break;
            }
        }

        if ($anioProceso !== null && $tieneMovimientoActual) {
            return ['year' => $anioProceso, 'origen' => 'datos_abiertos_mef_activo'];
        }

        if (($anioUltDev = $this->extraerAnioValido($row['ULTIMO_DEVENGADO'] ?? null)) !== null) {
            return ['year' => $anioUltDev, 'origen' => 'datos_abiertos_mef_ultimo_devengado'];
        }

        foreach ([
            $anioProceso,
            $this->extraerAnioValido($row['PRIMER_DEVENGADO'] ?? null),
            $this->extraerAnioValido($row['FECHA_VIABILIDAD'] ?? null),
            $this->extraerAnioValido($row['FECHA_REGISTRO'] ?? null),
        ] as $candidato) {
            if ($candidato !== null) {
                return ['year' => $candidato, 'origen' => 'datos_abiertos_mef_registro'];
            }
        }

        return ['year' => null, 'origen' => 'anio_actual'];
    }

    /**
     * Consulta DETALLE_INVERSIONES en Datos Abiertos del MEF por CUI y devuelve
     * tanto el registro crudo como el arreglo normalizado compatible con SSI.
     *
     * @return array{row:?array,inversion:?array}
     */
    private function consultarRegistroDatosAbiertos(string $cui): array
    {
        $url = (string) config('proyectos.datos_abiertos_url');
        $resourceId = (string) config('proyectos.datos_abiertos_detalle_resource_id');
        if ($url === '' || $resourceId === '') {
            return ['row' => null, 'inversion' => null];
        }

        try {
            $response = $this->client->request(true, [], 8)->get($url, [
                'resource_id' => $resourceId,
                'filters' => json_encode(['CODIGO_UNICO' => $cui]),
                'limit' => 1,
            ]);

            return $this->parsearRegistroDatosAbiertosResponse($response, $cui);
        } catch (Throwable $e) {
            report($e);

            return ['row' => null, 'inversion' => null];
        }
    }

    /**
     * @return array{row:?array,inversion:?array}
     */
    private function parsearRegistroDatosAbiertosResponse(mixed $response, string $cui): array
    {
        try {
            if (! $response instanceof \Illuminate\Http\Client\Response || ! $response->successful()) {
                return ['row' => null, 'inversion' => null];
            }

            $json = $response->json();
            $row = is_array($json)
                ? ($json['records'][0] ?? $json['result']['records'][0] ?? null)
                : null;
            if (! is_array($row)) {
                return ['row' => null, 'inversion' => null];
            }

            return [
                'row' => $row,
                'inversion' => $this->normalizarRegistroDatosAbiertos($row, $cui),
            ];
        } catch (Throwable $e) {
            report($e);

            return ['row' => null, 'inversion' => null];
        }
    }

    private function extraerFilaSsiDeveng(mixed $ssiResponse, string $cui): ?array
    {
        try {
            $rawRows = $this->client->json($ssiResponse);
            $rows = array_values(array_filter(
                $this->lista($rawRows, ['CODIGO_UNICO', 'MTO_PIM', 'DEV_ANIO1', 'MTO_DEVEN']),
                static fn ($r) => (string) ($r['CODIGO_UNICO'] ?? '') === $cui
            ));

            return $rows[0] ?? null;
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizarRegistroDatosAbiertos(array $row, string $cui): ?array
    {
        $texto = static function (array $source, array $keys): ?string {
            foreach ($keys as $key) {
                $val = $source[$key] ?? null;
                if (is_string($val) && trim($val) !== '') {
                    return trim($val);
                }
            }

            return null;
        };

        $nombre = $texto($row, ['NOMBRE_INVERSION', 'NOM_INVERSION', 'PROYECTO']);
        $entidad = $texto($row, ['ENTIDAD', 'DES_UNIDAD_EJECUTORA', 'NOMBRE_UEI', 'NOMBRE_UE', 'UNIDAD_EJECUTORA', 'NOMBRE_OPMI', 'PLIEGO']);
        $departamento = $texto($row, ['DEPARTAMENTO', 'NOM_DEPARTAMENTO', 'REGION']);
        $estado = $texto($row, ['ESTADO', 'SITUACION']);
        $costo = $this->numero($row['COSTO_ACTUALIZADO'] ?? $row['MONTO_ACTUALIZADO'] ?? null);

        if ($nombre === null && $entidad === null && $estado === null && $costo === null) {
            return null;
        }

        $devAcumulado = $this->numero($row['DEV_ACUMULADO'] ?? null);
        if ($devAcumulado === null) {
            $devAnt = $this->numero($row['DEVEN_ACUMUL_ANIO_ANT'] ?? null);
            $devAct = $this->numero($row['DEV_ANIO_ACTUAL'] ?? null);
            if ($devAnt !== null || $devAct !== null) {
                $devAcumulado = round(($devAnt ?? 0.0) + ($devAct ?? 0.0), 2);
            }
        }

        $snipRaw = $row['CODIGO_SNIP'] ?? $row['COD_SNIP'] ?? null;

        return [
            'CODIGO_UNICO' => (string) ($row['CODIGO_UNICO'] ?? $cui),
            'COD_SNIP' => is_scalar($snipRaw) && trim((string) $snipRaw) !== '' ? trim((string) $snipRaw) : null,
            'NOMBRE_INVERSION' => $nombre,
            'ENTIDAD' => $entidad,
            'DEPARTAMENTO' => $departamento,
            'ESTADO' => $estado,
            'COSTO_ACTUALIZADO' => $costo,
            'SECTOR' => $texto($row, ['SECTOR', 'NIVEL']),
            'DEV_ACUMULADO' => $devAcumulado,
        ];
    }

    private function extraerAnioValido(mixed $valor): ?int
    {
        if ($valor === null) {
            return null;
        }

        $raw = trim((string) $valor);
        if (preg_match('/^(19\d{2}|20\d{2})/', $raw, $m) !== 1) {
            return null;
        }

        $year = (int) $m[1];
        $maxYear = (int) now()->format('Y') + 1;

        return ($year >= 1999 && $year <= $maxYear) ? $year : null;
    }

    private function resolverPresupuesto(
        array $base,
        string $cui,
        int $year,
        string $source,
        ?array $inversion,
        ?array $caResultado,
        ?Throwable $caError,
        mixed $ssiResponse = null,
    ): array {
        $ssiBase = rtrim((string) config('proyectos.ssi_url'), '/');
        $base['anio_fiscal'] = $year;
        $base['fuente_utilizada'] = null;
        $base['fallback_aplicado'] = false;
        $base['fallback_motivo'] = null;
        $base['detalle_presupuestal'] = null;

        if ($source !== 'mef' && $caError === null && is_array($caResultado) && $caResultado['totales'] !== []) {
            $totales = $caResultado['totales'];
            $ssiHist = $ssiResponse !== null ? $this->extraerFilaSsiDeveng($ssiResponse, $cui) : null;
            $devAcumulado = $this->numero($inversion['DEV_ACUMULADO'] ?? null)
                ?? $this->numero($ssiHist['MTO_DEVEN'] ?? null);

            return array_replace($base, [
                'estado' => 'ok',
                'via' => 'Consulta Amigable · MEF (extracción directa)',
                'fuente_utilizada' => 'consulta_amigable',
                'fallback_aplicado' => false,
                'fallback_motivo' => null,
                'consulta_url' => $caResultado['consulta_url'],
                'mensaje' => "Ejecución presupuestal extraída directamente de Consulta Amigable ({$year}).",
                'datos' => [[
                    'pim_anio_vigente_soles' => $totales['pim'],
                    'devengado_anio_vigente_soles' => $totales['devengado'],
                    'devengado_acumulado_soles' => $devAcumulado,
                ]],
                'detalle_presupuestal' => [
                    'metodo' => $caResultado['metodo'],
                    'totales' => $totales,
                    'devengado_acumulado' => $devAcumulado,
                    'girado_acumulado' => $this->numero($ssiHist['MTO_GIRADO'] ?? null),
                    'periodo_primer_devengado' => $ssiHist['PER_PRIM_DEVENG'] ?? null,
                    'periodo_ultimo_devengado' => $ssiHist['PER_ULT_DEVENG'] ?? null,
                    'cadenas_funcionales' => $caResultado['cadenas_funcionales'],
                ],
            ]);
        }

        if ($source === 'consulta_amigable') {
            if ($caError !== null) {
                report($caError);

                return array_replace($base, [
                    'estado' => $caError->getCode() === 403 ? 'bloqueado' : 'no_disponible',
                    'consulta_url' => $caResultado['consulta_url'] ?? null,
                    'mensaje' => 'Consulta Amigable no respondió dentro del plazo esperado.',
                ]);
            }

            return array_replace($base, [
                'estado' => 'sin_resultados',
                'via' => 'Consulta Amigable · MEF (extracción directa)',
                'consulta_url' => $caResultado['consulta_url'] ?? null,
                'mensaje' => "Sin ejecución registrada en Consulta Amigable para el año {$year}.",
            ]);
        }

        $isFallback = $source === 'auto';
        $fallbackReason = null;
        if ($isFallback) {
            $fallbackReason = $caError !== null
                ? 'Consulta Amigable no disponible ('.$caError->getMessage().'); se usó el SSI del MEF.'
                : "Consulta Amigable no devolvió ejecución en el año {$year}; se consultó el SSI del MEF.";
        }

        $ssiUrl = "{$ssiBase}/invierteWS/Dashboard/traeDevengSSI";
        if ($ssiResponse === null && $isFallback) {
            $ssiResponse = $this->safePostSsi($ssiUrl, ['id' => $cui, 'tipo' => 'FINAN']);
        }

        try {
            $rawRows = $this->client->json($ssiResponse);
            $rows = array_values(array_filter(
                $this->lista($rawRows, ['CODIGO_UNICO', 'MTO_PIM', 'DEV_ANIO1', 'MTO_DEVEN']),
                static fn ($r) => (string) ($r['CODIGO_UNICO'] ?? '') === $cui
            ));

            if (strtoupper((string) ($inversion['SECTOR'] ?? '')) === 'FONAFE') {
                $fonafeRes = $this->safePostSsi("{$ssiBase}/invierteWS/Ssi/traeFonafeSSI", ['id' => $cui, 'tipo' => 'FINAN']);
                $fonafe = $this->lista($this->client->json($fonafeRes), ['sumaTotalEjecAlMes', 'totalEjecutadoAlMes', 'pimHistoricoPorAnio']);
                if ($rows === [] && $fonafe !== []) {
                    $rows = [['MTO_PIM' => 0, 'DEV_ANIO1' => 0, 'MTO_DEVEN' => 0]];
                }
                foreach ($fonafe as $item) {
                    foreach (['MTO_PIM' => 'pimHistoricoPorAnio', 'DEV_ANIO1' => 'totalEjecutadoAlMes', 'MTO_DEVEN' => 'sumaTotalEjecAlMes'] as $to => $from) {
                        $a = $this->numero($rows[0][$to] ?? null);
                        $b = $this->numero($item[$from] ?? null);
                        $rows[0][$to] = $a === null || $b === null ? null : round($a + $b, 2);
                    }
                }
            }

            $first = $rows[0] ?? null;

            return array_replace($base, [
                'estado' => $rows === [] ? 'sin_resultados' : 'ok',
                'via' => $isFallback ? 'MEF · SSI (fallback de Consulta Amigable)' : 'SSI del MEF · ejecución financiera',
                'fuente_utilizada' => 'mef_ssi',
                'fallback_aplicado' => $isFallback,
                'fallback_motivo' => $fallbackReason,
                'consulta_url' => $ssiUrl,
                'mensaje' => $isFallback
                    ? $fallbackReason
                    : 'Información financiera consultada en el SSI del MEF.',
                'datos' => array_map(fn ($r) => [
                    'pim_anio_vigente_soles' => $this->numero($r['MTO_PIM'] ?? null),
                    'devengado_anio_vigente_soles' => $this->numero($r['DEV_ANIO1'] ?? null),
                    'devengado_acumulado_soles' => $this->numero($r['MTO_DEVEN'] ?? null),
                ], $rows),
                'detalle_presupuestal' => $first === null ? null : [
                    'metodo' => 'ssi_traeDevengSSI',
                    'totales' => [
                        'pia' => $this->numero($first['MTO_PIA'] ?? null),
                        'pim' => $this->numero($first['MTO_PIM'] ?? null),
                        'certificacion' => $this->numero($first['MTO_CERT'] ?? null),
                        'compromiso_anual' => $this->numero($first['MTO_COMPROM'] ?? null),
                        'compromiso_mensual' => null,
                        'devengado' => $this->numero($first['DEV_ANIO1'] ?? null),
                        'girado' => null,
                        'avance_pct' => null,
                    ],
                    'devengado_acumulado' => $this->numero($first['MTO_DEVEN'] ?? null),
                    'girado_acumulado' => $this->numero($first['MTO_GIRADO'] ?? null),
                    'periodo_primer_devengado' => $first['PER_PRIM_DEVENG'] ?? null,
                    'periodo_ultimo_devengado' => $first['PER_ULT_DEVENG'] ?? null,
                    'cadenas_funcionales' => null,
                ],
            ]);
        } catch (Throwable $e) {
            report($e);
            if ($caError !== null) {
                report($caError);
            }

            return array_replace($base, [
                'estado' => $e->getCode() === 403 ? 'bloqueado' : 'no_disponible',
                'fuente_utilizada' => null,
                'fallback_aplicado' => $isFallback,
                'fallback_motivo' => $fallbackReason,
                'consulta_url' => $ssiUrl,
                'mensaje' => $isFallback
                    ? 'Consulta Amigable y su fallback en el SSI del MEF no pudieron completar la consulta.'
                    : 'El SSI del MEF no pudo completar la consulta presupuestal.',
            ]);
        }
    }

    private function safePostSsi(string $url, array $form): mixed
    {
        try {
            return $this->client->request(true, ['proxy' => config('proyectos.ssi_proxy')])->asForm()->post($url, $form);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function intentar(array &$fuente, callable $consulta): void
    {
        try {
            $result = $consulta();
            $fuente = array_replace($fuente, $result);
            if ($fuente['estado'] === 'pendiente') {
                $fuente['estado'] = $fuente['datos'] === [] ? 'sin_resultados' : 'ok';
            }
        } catch (Throwable $e) {
            report($e);
            $fuente['estado'] = $e->getCode() === 403 ? 'bloqueado' : 'no_disponible';
            $fuente['mensaje'] = 'La consulta no pudo completarse. Esto no significa que el proyecto carezca de registros.';
        }
    }

    private function lista(array $rows, array $campos = []): array
    {
        if (! array_is_list($rows) || count(array_filter($rows, 'is_array')) !== count($rows)) {
            throw new RuntimeException('El portal cambió el esquema de los resultados.');
        }
        foreach ($rows as $row) {
            foreach ($campos as $campo) {
                if (! array_key_exists($campo, $row)) {
                    throw new RuntimeException('La respuesta ya no contiene los campos públicos esperados.');
                }
            }
        }

        return $rows;
    }

    private function numero(mixed $value): ?float
    {
        return ConsultaAmigableService::sanitizeAmount($value);
    }

    private function texto(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function urlHttps(mixed $value): ?string
    {
        $text = $this->texto($value);
        if ($text === null) {
            return null;
        }
        if (str_starts_with($text, '//')) {
            $text = 'https:'.$text;
        }
        if (filter_var($text, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return str_starts_with(strtolower($text), 'https://') ? $text : null;
    }

    private function porcentaje(mixed $value): ?float
    {
        $number = $this->numero($value);

        return $number !== null && $number >= 0 && $number <= 100 ? $number : null;
    }
}
