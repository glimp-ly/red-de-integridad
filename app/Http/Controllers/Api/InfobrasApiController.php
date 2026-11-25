<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\InfobrasScraperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http; // <-- Importación añadida para hacer las peticiones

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

        if (!ctype_digit($cuiString)) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'El formato del CUI es inválido. Debe contener únicamente dígitos numéricos.',
                'data' => [],
            ], 422);
        }

        // --- PASO 1: BÚSQUEDA INICIAL ---
        $resultado = $this->scraper->consultarPorCui($cuiString, [
            'page' => (int) $request->input('page', 1),
            'page_size' => (int) $request->input('page_size', 20),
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

            foreach ($resultado['data'] as &$obra) {
                $codigo = $obra['codigo_infobras'] ?? null;

                // Inicializar claves nuevas para mantener consistencia en el JSON
                $obra['departamento'] = $obra['departamento'] ?? null;
                $obra['provincia']    = $obra['provincia'] ?? null;
                $obra['distrito']     = $obra['distrito'] ?? null;
                $obra['fecha_inicio'] = $obra['fecha_inicio'] ?? null;
                $obra['fecha_fin']    = $obra['fecha_fin'] ?? null;
                
                if ($codigo) {
                    try {
                        // =======================================================
                        // ENDPOINT 1: DATOS GENERALES
                        // =======================================================
                        $urlGen = "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosGenerales?obraId={$codigo}";
                        $respGen = Http::timeout(15)->withoutVerifying()->withHeaders($headers)->get($urlGen);
                        
                        if ($respGen->successful()) {
                            $textoGen = $sanitizador($respGen->body());
                            
                            if (preg_match('/S\/\.?\s*\|?\s*([0-9.,]{4,})/i', $textoGen, $match) || preg_match('/(?:Costo|Monto|Inversi[óo]n)[^|]*\|\s*(?:S\/\.?\s*\|?\s*)?([0-9.,]{4,})/i', $textoGen, $match)) {
                                $obra['monto'] = 'S/. ' . rtrim($match[1], '.,');
                            }
                            if (preg_match('/RESPONSABLE DE LA OBRA\s*\|\s*([^|]+)/iu', $textoGen, $match) || preg_match('/Entidad Ejecu[^\s]+\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                $val = trim($match[1]); if ($val) $obra['entidad'] = $val;
                            }
                            if (preg_match('/Modalidad de Ejecuci[óo]n\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                $val = trim($match[1]); if ($val && stripos($val, 'Seleccione') === false) $obra['modalidad'] = $val;
                            }

                            $ubicaciones = ['Departamento', 'Provincia', 'Distrito'];
                            foreach ($ubicaciones as $ubi) {
                                $key = strtolower($ubi);
                                if (preg_match('/' . $ubi . '\s*\|\s*([^|]+)/iu', $textoGen, $match)) {
                                    $val = trim($match[1]);
                                    if ($val && stripos($val, 'Seleccione') === false) {
                                        $obra[$key] = $val;
                                    }
                                }
                            }

                            if (empty($obra['departamento'])) {
                                $textoUbi = mb_strtoupper(($obra['nombre_obra'] ?? '') . ' - ' . ($obra['ubicacion'] ?? ''), 'UTF-8');
                                if (preg_match('/DEPARTAMENTO\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$)/', $textoUbi, $m)) { 
                                    $obra['departamento'] = trim($m[1]); 
                                }
                                if (preg_match('/PROVINCIA\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$|DEPARTAMENTO)/', $textoUbi, $m)) { 
                                    $obra['provincia'] = trim($m[1]); 
                                }
                                if (preg_match('/DISTRITO\s+(?:DE\s+)?([A-ZÑÁÉÍÓÚ ]+?)(?:-|,|\.|$|PROVINCIA)/', $textoUbi, $m)) { 
                                    $obra['distrito'] = trim($m[1]); 
                                }
                                
                                if (empty($obra['departamento']) && strpos($textoUbi, '-') !== false && preg_match('/-([^-]+)-([^-]+)$/', $textoUbi)) {
                                    $partes = explode('-', $textoUbi);
                                    if (count($partes) >= 3) {
                                        $obra['departamento'] = trim(str_replace('.', '', array_pop($partes))); 
                                        $obra['provincia'] = trim(array_pop($partes)); 
                                        $obra['distrito'] = trim(preg_replace('/.*?(DISTRITO DE|DISTRITO)\s+/i', '', trim(array_pop($partes)))); 
                                    }
                                }
                            }
                        }

                        // =======================================================
                        // ENDPOINT 2: DATOS DE EJECUCIÓN
                        // =======================================================
                        $urlEjec = "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/DatosEjecucion?obraId={$codigo}";
                        $respEjec = Http::timeout(15)->withoutVerifying()->withHeaders($headers)->get($urlEjec);

                        if ($respEjec->successful()) {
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

                            // Fechas en Datos de Ejecución
                            if (preg_match('/Fecha (?:de )?Inicio(?: de Obra| de Ejecuci[óo]n)?[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoEjec, $match)) {
                                $obra['fecha_inicio'] = $match[1];
                            }
                            if (preg_match('/Fecha (?:de )?(?:T[ée]rmino|Fin)(?: de Obra| Programada| Real)?[^a-zA-Z0-9]{1,25}(\d{2}\/\d{2}\/\d{4})/iu', $textoEjec, $match)) {
                                $obra['fecha_fin'] = $match[1];
                            }
                        }

                        // =======================================================
                        // ENDPOINT 3: SUMARIO (ATRIBUTOS DOM + CONTRATISTA + FECHAS)
                        // =======================================================
                        if (
                            empty($obra['contratista']) ||
                            empty($obra['avance_fisico']) ||
                            $obra['avance_fisico'] === '0%' ||
                            empty($obra['fecha_inicio']) ||
                            empty($obra['fecha_fin'])
                        ) {
                            $urlSumario = "https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Sumario?ObraId={$codigo}";
                            $respSumario = Http::timeout(15)->withoutVerifying()->withHeaders($headers)->get($urlSumario);
                            
                            if ($respSumario->successful()) {
                                $htmlSumario = $respSumario->body();

                                // 1. Avance desde atributos del círculo de progreso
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

                                // 2. Sanitizar para extraer Contratista y Fechas de la tarjeta principal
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

                        // =======================================================
                        // SINCRONIZACIÓN CON EL BLOQUE 'RAW'
                        // =======================================================
                        if (isset($obra['raw']) && is_array($obra['raw'])) {
                            $obra['raw']['EntidadNombre']        = $obra['entidad'] ?? null;
                            $obra['raw']['ModalidadEjecucion']   = $obra['modalidad'] ?? null;
                            $obra['raw']['Monto']                = $obra['monto'] ?? null;
                            $obra['raw']['AvanceFisico']         = $obra['avance_fisico'] ?? null;
                            $obra['raw']['Contratista']          = $obra['contratista'] ?? null;
                            $obra['raw']['Departamento']         = $obra['departamento'] ?? null;
                            $obra['raw']['Provincia']            = $obra['provincia'] ?? null;
                            $obra['raw']['Distrito']             = $obra['distrito'] ?? null;
                            $obra['raw']['FechaInicioEjecucion'] = $obra['fecha_inicio'] ?? null;
                            $obra['raw']['FechaFinalizacion']    = $obra['fecha_fin'] ?? null;
                        }

                    } catch (\Exception $e) {
                        $obra['error_detalle_ficha'] = "Error consultando endpoints: " . $e->getMessage();
                    }
                    
                    usleep(1500000); 
                }
            }
            unset($obra);
        }

        $httpCode = 200;
        if ($resultado['status'] === 'blocked') {
            $httpCode = 503; // Servicio temporalmente bloqueado por WAF
        } elseif ($resultado['status'] === 'timeout') {
            $httpCode = 504; // Gateway Timeout de Infobras
        } elseif ($resultado['status'] === 'error' && ($resultado['http_code'] ?? 200) >= 500) {
            $httpCode = 502; // Bad Gateway
        }

        return response()->json([
            'success' => in_array($resultado['status'], ['success', 'not_found'], true),
            'cui' => $cuiString,
            'status' => $resultado['status'],
            'total_obras' => $resultado['total'] ?? 0,
            'message' => $resultado['message'] ?? '',
            'data' => $resultado['data'] ?? [],
            'error_detail' => $resultado['error_detail'] ?? null,
        ], $httpCode);
    }

    /**
     * Consulta un lote de CUIs.
     * Recibe: { "cuis": ["2314930", "2111665", ...], "limite": 20 }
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
        $maxLote = (int) config('services.infobras.max_batch_web', 30);
        if (count($cuis) > $maxLote) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => "El número de CUIs excede el límite permitido para peticiones web síncronas (máximo {$maxLote}). Para lotes mayores, utilice el comando CLI artisan infobras:scrape.",
                'data' => [],
            ], 422);
        }

        $resultados = $this->scraper->consultarMultiples($cuis);

        $totalExitosos = count(array_filter($resultados, fn($r) => $r['status'] === 'success'));
        $totalNoEncontrados = count(array_filter($resultados, fn($r) => $r['status'] === 'not_found'));
        $totalErrores = count(array_filter($resultados, fn($r) => in_array($r['status'], ['error', 'blocked', 'timeout'], true)));

        return response()->json([
            'success' => true,
            'total_consultados' => count($cuis),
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
            'detalle' => $prueba['message'] ?? '',
            'http_code_origen' => $prueba['http_code'] ?? null,
            'status_scraper' => $prueba['status'] ?? 'unknown',
        ], $enLinea ? 200 : 503);
    }
}