<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InfobrasScraperService;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Controlador API para la consulta y extracción de obras públicas desde INFOBRAS.
 * Diseñado para ser consumido tanto por el Observatorio de la web como por módulos AJAX/Fetch.
 */
class InfobrasApiController extends Controller
{
    protected InfobrasScraperService $scraper;

    public function __construct(InfobrasScraperService $scraper)
    {
        $this->scraper = $scraper;
    }

    /**
     * Consulta una obra pública por CUI individual.
     * Soporta tanto GET /api/infobras/cui/{cui} como POST /api/infobras/consultar {"cui": "2314930"}
     *
     * @param Request $request
     * @param string|null $cui
     * @return JsonResponse
     */
    public function consultar(Request $request, ?string $cui = null): JsonResponse
    {
        $cuiConsultar = $cui ?? $request->input('cui') ?? $request->input('codigoCUI');

        if (!$cuiConsultar || !is_string($cuiConsultar) && !is_numeric($cuiConsultar)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Debe proporcionar un Código Único de Inversiones (CUI) válido.',
                'data' => [],
            ], 422);
        }

        $cuiString = trim((string) $cuiConsultar);

        if (preg_match('/^[1-9]\d{4,10}$/', $cuiString) !== 1) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'El formato del CUI es inválido. Debe contener entre 5 y 11 dígitos numéricos sin iniciar en cero.',
                'data' => [],
            ], 422);
        }

        // --- PASO 1: CACHE <= 24H Y BÚSQUEDA INICIAL ---
        $page = max(1, min(50, (int) $request->input('page', 1)));
        $pageSize = max(1, min(20, (int) $request->input('page_size', 20)));
        $cacheKey = "infobras:cui:v1:{$cuiString}:p{$page}:s{$pageSize}";
        if (!$request->boolean('refresh') && ($cached = Cache::get($cacheKey)) !== null) {
            $cached['desde_cache'] = true;

            return response()->json($cached, 200);
        }

        $resultado = $this->scraper->consultarPorCui($cuiString, [
            'page' => $page,
            'page_size' => $pageSize,
        ]);

        // --- PASO 2: ENRIQUECIMIENTO MULTI-ENDPOINT (FILTRO GLOBAL + ATRIBUTOS DOM + FECHAS) ---
        if (isset($resultado['data']) && is_array($resultado['data']) && count($resultado['data']) > 0) {
            
            $headers = [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ];

            // 🛡️ FILTRO GLOBAL
            $sanitizador = function ($html) {
                $html = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $html);
                $html = preg_replace('/<input[^>]*type=["\']hidden["\'][^>]*>/is', '', $html);
                $html = preg_replace('/<input[^>]*value=["\']([^"\']+)["\'][^>]*>/is', ' $1 ', $html);
                $html = preg_replace('/<option[^>]*selected[^>]*>([^<]+)<\/option>/is', ' $1 ', $html);
                $html = preg_replace('/<\/(td|th|tr|div|li|p|h[1-6])>/i', ' | ', $html);
                
                $texto = strip_tags($html);
                $texto = html_entity_decode($texto, ENT_QUOTES, 'UTF-8');
                return trim(preg_replace('/\s+/', ' ', $texto));
            };

            $maxEnrich = min(10, count($resultado['data']));
            $enrichedCount = 0;
            $caBundle = config('proyectos.ca_bundle');
            $httpOptions = (is_string($caBundle) && $caBundle !== '' && is_file($caBundle))
                ? ['verify' => $caBundle]
                : [];
            $proxy = config('services.infobras.proxy');
            if (is_string($proxy) && trim($proxy) !== '') {
                $httpOptions['proxy'] = trim($proxy);
            }

            $elegibles = [];
            foreach ($resultado['data'] as $idx => &$obra) {
                unset($obra['raw']);
                $codigoRaw = $obra['codigo_infobras'] ?? null;
                $codigo = is_scalar($codigoRaw) ? trim((string) $codigoRaw) : null;

                // Inicializar claves nuevas para mantener consistencia en el JSON
                $obra['departamento'] = $obra['departamento'] ?? null;
                $obra['provincia']    = $obra['provincia'] ?? null;
                $obra['distrito']     = $obra['distrito'] ?? null;
                $obra['fecha_inicio'] = $obra['fecha_inicio'] ?? null;
                $obra['fecha_fin']    = $obra['fecha_fin'] ?? null;

                if ($enrichedCount < $maxEnrich && $codigo !== null && ctype_digit($codigo)) {
                    $enrichedCount++;
                    $elegibles[$idx] = rawurlencode($codigo);
                }
            }
            unset($obra);

            if ($elegibles !== []) {
                $connectTimeout = isset($httpOptions['proxy']) ? 10 : 8;
                $poolResp = Http::pool(function (Pool $pool) use ($elegibles, $headers, $httpOptions, $connectTimeout) {
                    $reqs = [];
                    foreach ($elegibles as $idx => $safeCodigo) {
                        $endpoints = [
                            "gen:{$idx}" => "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosGenerales?obraId={$safeCodigo}",
                            "ejec:{$idx}" => "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosEjecucion?obraId={$safeCodigo}",
                            "sum:{$idx}" => "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Sumario?ObraId={$safeCodigo}",
                        ];
                        foreach ($endpoints as $alias => $url) {
                            $req = $pool->as($alias)->withHeaders($headers)->connectTimeout($connectTimeout)->timeout(15);
                            if ($httpOptions !== []) {
                                $req = $req->withOptions($httpOptions);
                            }
                            $reqs[] = $req->get($url);
                        }
                    }

                    return $reqs;
                });

                foreach ($elegibles as $idx => $safeCodigo) {
                    $obra = &$resultado['data'][$idx];
                    try {
                        $respGen = $poolResp["gen:{$idx}"] ?? null;
                        if ($respGen instanceof Response && $respGen->successful()) {
                            $textoGen = $sanitizador($respGen->body());

                            if (preg_match('/S\/\.?\s*\|?\s*([0-9.,]{4,})/i', $textoGen, $match) || preg_match('/(?:Costo|Monto|Inversi[óo]n)[^|]*\|\s*(?:S\/\.?\s*\|?\s*)?([0-9.,]{4,})/i', $textoGen, $match)) {
                                $obra['monto'] = 'S/. ' . rtrim($match[1], '.,');
                            }
                            if (preg_match('/RESPONSABLE DE LA OBRA\s*\|\s*([^|]+)/iu', $textoGen, $match) || preg_match('/Entidad Ejecu[^\s]+\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                $val = trim($match[1]);
                                if ($val) $obra['entidad'] = $val;
                            }
                            if (preg_match('/Modalidad de Ejecuci[óo]n\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                $val = trim($match[1]);
                                if ($val && stripos($val, 'Seleccione') === false) $obra['modalidad'] = $val;
                            }

                            foreach (['Departamento', 'Provincia', 'Distrito'] as $ubi) {
                                $key = strtolower($ubi);
                                if (preg_match('/' . $ubi . '\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                    $val = trim($match[1]);
                                    if ($val && stripos($val, 'Seleccione') === false) {
                                        $obra[$key] = $val;
                                    }
                                }
                            }

                            if (empty($obra['departamento'])) {
                                $textoUbi = mb_strtoupper(implode(' - ', array_filter([
                                    trim((string) ($obra['nombre_obra'] ?? '')),
                                    trim((string) ($obra['ubicacion'] ?? '')),
                                ], static fn ($v) => $v !== '')), 'UTF-8');

                                if (preg_match('/DEPARTAMENTO\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$)/', $textoUbi, $m)) {
                                    $obra['departamento'] = trim($m[1]);
                                }
                                if (preg_match('/PROVINCIA\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$|DEPARTAMENTO)/', $textoUbi, $m)) {
                                    $obra['provincia'] = trim($m[1]);
                                }
                                if (preg_match('/DISTRITO\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$|PROVINCIA)/', $textoUbi, $m)) {
                                    $obra['distrito'] = trim($m[1]);
                                }

                                if (empty($obra['departamento']) && strpos($textoUbi, '-') !== false) {
                                    $partes = array_values(array_filter(
                                        array_map('trim', explode('-', $textoUbi)),
                                        static fn ($v) => $v !== ''
                                    ));
                                    $deptosPeru = [
                                        'AMAZONAS', 'ANCASH', 'ÁNCASH', 'APURIMAC', 'APURÍMAC', 'AREQUIPA',
                                        'AYACUCHO', 'CAJAMARCA', 'CALLAO', 'CUSCO', 'HUANCAVELICA', 'HUANUCO',
                                        'HUÁNUCO', 'ICA', 'JUNIN', 'JUNÍN', 'LA LIBERTAD', 'LAMBAYEQUE', 'LIMA',
                                        'LORETO', 'MADRE DE DIOS', 'MOQUEGUA', 'PASCO', 'PIURA', 'PUNO',
                                        'SAN MARTIN', 'SAN MARTÍN', 'TACNA', 'TUMBES', 'UCAYALI',
                                    ];
                                    if (count($partes) >= 3) {
                                        $depto = trim(str_replace('.', '', array_pop($partes)));
                                        if (in_array($depto, $deptosPeru, true)) {
                                            $prov = trim((string) array_pop($partes));
                                            $dist = trim(preg_replace('/.*?(DISTRITO DE|DISTRITO)\s+/i', '', trim((string) array_pop($partes))));
                                            $obra['departamento'] = $depto;
                                            if ($prov !== '' && empty($obra['provincia'])) $obra['provincia'] = $prov;
                                            if ($dist !== '' && empty($obra['distrito'])) $obra['distrito'] = $dist;
                                        }
                                    }
                                }
                            }
                        }

                        $respEjec = $poolResp["ejec:{$idx}"] ?? null;
                        if ($respEjec instanceof Response && $respEjec->successful()) {
                            $textoEjec = $sanitizador($respEjec->body());

                            if (preg_match('/Avance F[íi]sico(.{1,150}?%)/iu', $textoEjec, $bloque)) {
                                if (preg_match_all('/(\d+(?:\.\d+)?)\s*%/i', $bloque[1], $matches)) {
                                    $avances = $matches[1];
                                    rsort($avances, SORT_NUMERIC);
                                    $obra['avance_fisico'] = $avances[0] . '%';
                                }
                            }

                            if (preg_match('/(20\d{9}|10\d{9})\s*\|\s*([^|]+)/i', $textoEjec, $match)) {
                                $obra['contratista'] = trim($match[2]);
                            } elseif (preg_match('/Contratista\s*\|\s*([^|]+)/i', $textoEjec, $match)) {
                                $val = trim($match[1]);
                                if ($val && stripos($val, 'Supervisor') === false) $obra['contratista'] = $val;
                            }

                            if (preg_match('/Fecha (?:de )?Inicio(?: de Obra| de Ejecuci[óo]n)?[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoEjec, $match)) {
                                $obra['fecha_inicio'] = $match[1];
                            }
                            if (preg_match('/Fecha (?:de )?(?:T[ée]rmino|Fin)(?: de Obra| Programada| Real)?[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoEjec, $match)) {
                                $obra['fecha_fin'] = $match[1];
                            }
                        }

                        if (
                            empty($obra['contratista']) ||
                            empty($obra['avance_fisico']) ||
                            $obra['avance_fisico'] === '0%' ||
                            empty($obra['fecha_inicio']) ||
                            empty($obra['fecha_fin'])
                        ) {
                            $respSumario = $poolResp["sum:{$idx}"] ?? null;
                            if ($respSumario instanceof Response && $respSumario->successful()) {
                                $htmlSumario = $respSumario->body();

                                if (preg_match('/<div[^>]*id=["\']progress-circle-avance["\'][^>]*>/is', $htmlSumario, $divAvance)) {
                                    $tagAvance = $divAvance[0];
                                    if (preg_match('/aria-valuenow=["\']([\d.]+)["\']/i', $tagAvance, $m)) {
                                        $obra['avance_fisico'] = $m[1] . '%';
                                    } elseif (preg_match('/--progress-percent:\s*([\d.]+)\s*%/i', $tagAvance, $m)) {
                                        $obra['avance_fisico'] = $m[1] . '%';
                                    }
                                } elseif (preg_match('/--progress-percent:\s*([\d.]+)\s*%/i', $htmlSumario, $m)) {
                                    $obra['avance_fisico'] = $m[1] . '%';
                                }

                                $textoSumario = $sanitizador($htmlSumario);

                                if (empty($obra['contratista']) && preg_match('/CONTRATISTA[^|]*\|\s*([^|]+)/iu', $textoSumario, $match)) {
                                    $val = trim($match[1]);
                                    if ($val && stripos($val, 'Supervisor') === false) $obra['contratista'] = $val;
                                }

                                if (empty($obra['fecha_inicio']) && preg_match('/FECHA DE INICIO[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoSumario, $match)) {
                                    $obra['fecha_inicio'] = $match[1];
                                }

                                if (empty($obra['fecha_fin']) && preg_match('/FECHA DE FIN[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoSumario, $match)) {
                                    $obra['fecha_fin'] = $match[1];
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::warning('Error consultando detalle INFOBRAS', [
                            'cui' => $cuiString,
                            'codigo_infobras' => $safeCodigo,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
                unset($obra);
            }
        }

        $httpCode = 200;
        if ($resultado['status'] === 'blocked') {
            $httpCode = 503; // Servicio temporalmente bloqueado por WAF
        } elseif ($resultado['status'] === 'timeout') {
            $httpCode = 504; // Gateway Timeout de Infobras
        } elseif ($resultado['status'] === 'error' && ($resultado['http_code'] ?? 200) >= 500) {
            $httpCode = 502; // Bad Gateway
        }

        $payload = [
            'success' => in_array($resultado['status'], ['success', 'not_found'], true),
            'cui' => $cuiString,
            'status' => $resultado['status'],
            'total_obras' => $resultado['total'] ?? 0,
            'message' => $resultado['message'] ?? '',
            'data' => $resultado['data'] ?? [],
            'desde_cache' => false,
        ];

        if ($httpCode === 200) {
            $cacheTtl = min(86400, max(60, (int) config('services.infobras.cache_ttl', 86400)));
            Cache::put(
                $cacheKey,
                $payload,
                $resultado['status'] === 'success' ? $cacheTtl : min(600, $cacheTtl)
            );
        }

        return response()->json($payload, $httpCode);
    }

    /**
     * Consulta un lote de CUIs.
     * Recibe: { "cuis": ["2314930", "2111665", ...], "limite": 10 }
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function consultarLote(Request $request): JsonResponse
    {
        $cuis = $request->input('cuis');

        if (!is_array($cuis) || count($cuis) === 0) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Debe enviar un array de CUIs en el campo "cuis".',
                'data' => [],
            ], 422);
        }

        // Límite de seguridad para peticiones HTTP síncronas
        $maxLote = min(max(1, (int) config('services.infobras.max_batch_web', 10)), 10);
        if (count($cuis) > $maxLote) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => "El número de CUIs excede el límite permitido para peticiones web síncronas (máximo {$maxLote}). Para lotes mayores, utilice el comando CLI artisan infobras:scrape.",
                'data' => [],
            ], 422);
        }

        $cuisLimpios = [];
        foreach ($cuis as $item) {
            if (!is_string($item) && !is_int($item)) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Todos los elementos del lote deben ser CUIs numéricos válidos.',
                    'data' => [],
                ], 422);
            }
            $limpio = trim((string) $item);
            if (preg_match('/^[1-9]\d{4,10}$/', $limpio) !== 1) {
                return response()->json([
                    'success' => false,
                    'status' => 'error',
                    'message' => 'Uno o más CUIs del lote tienen formato inválido (use 5-11 dígitos sin iniciar en cero).',
                    'data' => [],
                ], 422);
            }
            $cuisLimpios[] = $limpio;
        }

        $resultados = $this->scraper->consultarMultiples($cuisLimpios);

        $totalExitosos = count(array_filter($resultados, fn($r) => $r['status'] === 'success'));
        $totalNoEncontrados = count(array_filter($resultados, fn($r) => $r['status'] === 'not_found'));
        $totalErrores = count(array_filter($resultados, fn($r) => in_array($r['status'], ['error', 'blocked', 'timeout'], true)));

        return response()->json([
            'success' => true,
            'total_consultados' => count($cuisLimpios),
            'resumen' => [
                'con_obras' => $totalExitosos,
                'sin_obras' => $totalNoEncontrados,
                'errores' => $totalErrores,
            ],
            'resultados' => $resultados,
        ]);
    }

    /**
     * Ping de diagnóstico para verificar si el endpoint de INFOBRAS está activo y respondiendo.
     *
     * @return JsonResponse
     */
    public function estadoServicio(): JsonResponse
    {
        // Se prueba con un CUI conocido para medir latencia y estado
        $inicio = microtime(true);
        $prueba = $this->scraper->consultarPorCui('2314930');
        $latenciaMs = round((microtime(true) - $inicio) * 1000, 2);

        $enLinea = in_array($prueba['status'], ['success', 'not_found'], true);

        return response()->json([
            'servicio' => 'INFOBRAS Contraloría',
            'estado' => $enLinea ? 'online' : 'degraded_or_offline',
            'latencia_ms' => $latenciaMs,
            'detalle' => $enLinea ? 'Servicio operativo.' : 'El portal oficial no respondió correctamente.',
        ], $enLinea ? 200 : 503);
    }

    protected function infobrasHttp(int $timeout = 15)
    {
        $options = [];
        $caBundle = config('proyectos.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            $options['verify'] = $caBundle;
        }
        $proxy = config('services.infobras.proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }

        $client = Http::timeout($timeout)->connectTimeout(isset($options['proxy']) ? 10 : 8);
        if ($options !== []) {
            $client = $client->withOptions($options);
        }

        return $client;
    }
}