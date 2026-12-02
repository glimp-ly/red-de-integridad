<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Servicio para consultar la ficha de un proveedor del Estado en OECE
 * (https://apps.oece.gob.pe/perfilprov-ui/) a través de sus APIs internas.
 *
 * El parámetro de entrada se denomina "CUI" en la app, pero en la práctica
 * OECE identifica al proveedor por su RUC / código de proveedor. Se valida
 * el formato y se usa ese valor directamente en los endpoints.
 */
class OecePerfilProvService
{
    protected string $baseUrlBus = 'https://eap.oece.gob.pe/perfilprov-bus/1.0';
    protected string $baseUrlCns = 'https://eap.oece.gob.pe/ficha-proveedor-cns/1.0';

    protected array $headers = [
        'Accept' => 'application/json',
        'Origin' => 'https://apps.oece.gob.pe',
        'Referer' => 'https://apps.oece.gob.pe/',
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
    ];

    protected function http(int $timeout = 25, int $retries = 1)
    {
        $client = Http::withHeaders($this->headers)
            ->connectTimeout(12)
            ->timeout($timeout);

        $options = [];
        $caBundle = config('proyectos.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            $options['verify'] = $caBundle;
        }
        $proxy = config('services.oece.proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $options['proxy'] = trim($proxy);
        }
        if ($options !== []) {
            $client = $client->withOptions($options);
        }

        if ($retries > 0) {
            $client = $client->retry($retries, 400);
        }

        return $client;
    }

    protected function isValidPathIdentifier(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9\-]{3,30}$/', trim($value)) === 1;
    }

    /**
     * Consulta y devuelve los datos estructurados del proveedor para un CUI/RUC.
     *
     * @param string $cui
     * @param bool $refresh
     * @return array{success:bool,message:string,data?:array,desde_cache?:bool}
     */
    public function consultarPorCui(string $cui, bool $refresh = false): array
    {
        $cui = trim($cui);

        // Validación de formato antes de consultar
        if (!$this->isValidPathIdentifier($cui)) {
            return [
                'success' => false,
                'message' => 'Formato de CUI/identificador inválido. Use solo caracteres alfanuméricos o guiones (3-30 caracteres).',
            ];
        }

        $cacheKey = 'oece:proveedor:v1:' . strtolower($cui);
        if (!$refresh && ($cached = Cache::get($cacheKey)) !== null) {
            $cached['desde_cache'] = true;
            return $cached;
        }

        $cacheTtl = min(86400, max(60, (int) config('services.oece.cache_ttl', 86400)));
        $safeCui = rawurlencode($cui);
        $fichaJson = null;
        $proveedor = null;
        $tieneDatos = false;
        $huboErrorRemoto = false;

        // Un CUI numérico de 7 dígitos no es un RUC/código de proveedor OECE: pasar directo a /tarjetas
        $esCuiProyecto = (bool) preg_match('/^\d{7}$/', $cui);

        try {
            // 1) Ficha básica del proveedor (cuando el identificador puede ser RUC o codProv)
            if (!$esCuiProyecto) {
                try {
                    $fichaResponse = $this->http(20, 1)
                        ->get("{$this->baseUrlBus}/ficha/{$safeCui}");

                    if ($fichaResponse->successful()) {
                        $fichaJson = $fichaResponse->json();
                        $proveedor = $fichaJson['proveedorT01'] ?? null;
                        $tieneDatos = is_array($proveedor) && (!empty($proveedor['nomRzsProv']) || !empty($proveedor['numRuc']) || !empty($proveedor['codProv']));
                    } else {
                        $huboErrorRemoto = $fichaResponse->serverError();
                        Log::warning('OECE ficha HTTP error', [
                            'cui' => $cui,
                            'status' => $fichaResponse->status(),
                            'body' => substr($fichaResponse->body(), 0, 500),
                        ]);
                    }
                } catch (\Throwable $e) {
                    $huboErrorRemoto = true;
                    Log::warning('OECE ficha exception (se intentará /tarjetas): ' . $e->getMessage(), ['cui' => $cui]);
                }
            }

            if (!$tieneDatos) {
                // Intentar búsqueda por texto (permite CUI de obra o respaldo cuando /ficha expira)
                try {
                    $searchResponse = $this->http(25, 1)
                        ->get("{$this->baseUrlBus}/tarjetas", [
                            'searchText' => $cui,
                            'pageSize' => 20,
                            'pageNumber' => 1,
                            'export' => 1,
                            'langTag' => 'es',
                        ]);

                    if ($searchResponse->successful()) {
                        $huboErrorRemoto = false;
                        $searchJson = $searchResponse->json();
                        $tarjetas = $searchJson['tarjetasProvT01'] ?? [];
                        if (is_array($tarjetas) && count($tarjetas) > 0) {
                            $proveedores = array_map(function ($t) {
                                return [
                                    'codigo_proveedor' => $t['codProv'] ?? null,
                                    'ruc' => $t['numRuc'] ?? null,
                                    'razon_social' => $t['nomRzsProv'] ?? null,
                                    'habilitado' => $t['esHabilitado'] ?? null,
                                    'apto_contratar' => $t['esAptoContratar'] ?? null,
                                    'tipos_registro' => $t['lscIdTipReg'] ?? null,
                                    'tipos_registro_vigentes' => $t['lscIdTipRegVig'] ?? null,
                                    'entidad_contratante' => $t['nomEntCont'] ?? null,
                                    'monto' => $t['montoOrigenTexto'] ?? null,
                                ];
                            }, $tarjetas);

                            // Si solo hay un resultado, validar código antes de construir ruta (anti path-traversal/SSRF)
                            if (count($tarjetas) === 1) {
                                $codigoRaw = $tarjetas[0]['codProv'] ?? $tarjetas[0]['numRuc'] ?? null;
                                $codigo = is_scalar($codigoRaw) ? trim((string) $codigoRaw) : null;
                                if ($this->isValidPathIdentifier($codigo)) {
                                    $safeCodigo = rawurlencode($codigo);
                                    try {
                                        $ficha2 = $this->http(18, 0)->get("{$this->baseUrlBus}/ficha/{$safeCodigo}");
                                        if ($ficha2->successful()) {
                                            $fj = $ficha2->json();
                                            $prov2 = $fj['proveedorT01'] ?? null;
                                            if (is_array($prov2) && (!empty($prov2['nomRzsProv']) || !empty($prov2['numRuc']))) {
                                                [$resumen2, $grupos2] = $this->fetchResumenYGrupos($safeCodigo);
                                                $data2 = $this->buildData($codigo, $prov2, $fj, $resumen2, $grupos2);
                                                $data2['tipo_resultado'] = 'ficha';
                                                $payload = [
                                                    'success' => true,
                                                    'message' => 'Consulta realizada correctamente.',
                                                    'data' => $data2,
                                                    'desde_cache' => false,
                                                ];
                                                Cache::put($cacheKey, $payload, $cacheTtl);
                                                return $payload;
                                            }
                                        }
                                    } catch (\Throwable $e) {
                                        Log::warning('OECE ficha secundaria exception: ' . $e->getMessage(), ['codigo' => $codigo]);
                                    }
                                }
                            }

                            $payload = [
                                'success' => true,
                                'message' => 'Se encontraron proveedores relacionados a la búsqueda.',
                                'data' => [
                                    'cui' => $cui,
                                    'tipo_resultado' => 'lista',
                                    'proveedores' => $proveedores,
                                ],
                                'desde_cache' => false,
                            ];
                            Cache::put($cacheKey, $payload, $cacheTtl);
                            return $payload;
                        }
                    } elseif ($searchResponse->serverError()) {
                        $huboErrorRemoto = true;
                    }
                } catch (\Throwable $e) {
                    $huboErrorRemoto = true;
                    Log::warning('OECE search exception: ' . $e->getMessage(), ['cui' => $cui]);
                }

                if ($huboErrorRemoto) {
                    return [
                        'success' => false,
                        'message' => 'El servidor oficial de OECE (eap.oece.gob.pe) no respondió a tiempo. Puedes verificar el proveedor directamente en apps.oece.gob.pe.',
                    ];
                }

                Log::info('OECE proveedor no encontrado', ['cui' => $cui]);
                $notFound = [
                    'success' => false,
                    'message' => "No se encontró un proveedor en OECE para el identificador '{$cui}'.",
                    'desde_cache' => false,
                ];
                Cache::put($cacheKey, $notFound, min(600, $cacheTtl));
                return $notFound;
            }

            // 2) Resumen y Grupos económicos SMV en paralelo
            [$resumen, $grupos] = $this->fetchResumenYGrupos($safeCui);

            // 3) Construir estructura limpia
            $data = $this->buildData($cui, $proveedor, is_array($fichaJson) ? $fichaJson : [], $resumen, $grupos);
            $data['tipo_resultado'] = 'ficha';

            $payload = [
                'success' => true,
                'message' => 'Consulta realizada correctamente.',
                'data' => $data,
                'desde_cache' => false,
            ];
            Cache::put($cacheKey, $payload, $cacheTtl);
            return $payload;
        } catch (\Throwable $e) {
            Log::error('OECE scraping exception: ' . $e->getMessage(), ['cui' => $cui]);
            return [
                'success' => false,
                'message' => 'El servidor oficial de OECE no respondió en este momento. Intenta nuevamente o consulta en apps.oece.gob.pe.',
            ];
        }
    }

    /**
     * Consulta /resumen y /smv/.../grupos en paralelo mediante Http::pool().
     *
     * @return array{0:?array,1:?array}
     */
    protected function fetchResumenYGrupos(string $safeId): array
    {
        $caBundle = config('proyectos.ca_bundle');
        $headers = $this->headers;
        $httpOptions = (is_string($caBundle) && $caBundle !== '' && is_file($caBundle))
            ? ['verify' => $caBundle]
            : [];
        $proxy = config('services.oece.proxy');
        if (is_string($proxy) && trim($proxy) !== '') {
            $httpOptions['proxy'] = trim($proxy);
        }

        $responses = Http::pool(function (Pool $pool) use ($safeId, $headers, $httpOptions) {
            $resumenReq = $pool->as('resumen')->withHeaders($headers)->connectTimeout(10)->timeout(18);
            $gruposReq = $pool->as('grupos')->withHeaders($headers)->connectTimeout(10)->timeout(15);
            if ($httpOptions !== []) {
                $resumenReq = $resumenReq->withOptions($httpOptions);
                $gruposReq = $gruposReq->withOptions($httpOptions);
            }

            return [
                $resumenReq->get("{$this->baseUrlCns}/ficha/{$safeId}/resumen"),
                $gruposReq->get("{$this->baseUrlCns}/smv/{$safeId}/grupos"),
            ];
        });

        $resumen = null;
        $resResp = $responses['resumen'] ?? null;
        if ($resResp instanceof Response && $resResp->successful()) {
            $json = $resResp->json();
            if (is_array($json)) {
                $resumen = $json;
            }
        }

        $grupos = null;
        $grpResp = $responses['grupos'] ?? null;
        if ($grpResp instanceof Response && $grpResp->successful()) {
            $json = $grpResp->json();
            if (is_array($json)) {
                $grupos = $json;
            }
        }

        return [$resumen, $grupos];
    }

    protected function buildData(string $cui, ?array $proveedor, array $fichaJson, ?array $resumen, ?array $grupos): array
    {
        $proveedor = $proveedor ?: [];

        $sunat = [];
        $conformacion = [];
        $antecedentes = [];
        $gruposData = [];

        if (is_array($resumen)) {
            $datosSunat = $resumen['datosSunat'] ?? [];
            $sunat = [
                'ruc' => $datosSunat['ruc'] ?? null,
                'razon_social' => $datosSunat['razon'] ?? null,
                'tipo_empresa' => $datosSunat['tipoEmpresa'] ?? null,
                'estado' => $datosSunat['estado'] ?? null,
                'condicion' => $datosSunat['condicion'] ?? null,
                'departamento' => $datosSunat['departamento'] ?? null,
                'provincia' => $datosSunat['provincia'] ?? null,
                'distrito' => $datosSunat['distrito'] ?? null,
                'personeria' => $datosSunat['personeria'] ?? null,
            ];

            $conf = $resumen['conformacion'] ?? [];
            $provConf = $conf['proveedor'] ?? [];
            $conformacion = [
                'codigo_registro' => $provConf['codigoRegistro'] ?? null,
                'personeria' => $provConf['personeria'] ?? null,
                'es_ejecutor' => $provConf['esEjecutor'] ?? null,
                'socios' => array_map(function ($s) {
                    return [
                        'id' => $s['idSocio'] ?? null,
                        'documento_tipo' => $s['descDocIde'] ?? null,
                        'documento_numero' => $s['nroDocumento'] ?? null,
                        'razon_social' => $s['razonSocial'] ?? null,
                        'numero_acciones' => $s['numeroAcciones'] ?? null,
                        'porcentaje_acciones' => $s['porcentajeAcciones'] ?? null,
                        'fecha_ingreso' => $s['fechaIngreso'] ?? null,
                    ];
                }, $conf['socios'] ?? []),
                'representantes' => array_map(function ($r) {
                    return [
                        'id' => $r['idRepresentante'] ?? null,
                        'documento_tipo' => $r['descDocIde'] ?? null,
                        'documento_numero' => $r['nroDocumento'] ?? null,
                        'razon_social' => $r['razonSocial'] ?? null,
                        'cargo' => $r['descCargo'] ?? null,
                        'fecha_ingreso' => $r['fechaIngreso'] ?? null,
                    ];
                }, $conf['representantes'] ?? []),
                'organos_administracion' => array_map(function ($o) {
                    return [
                        'id' => $o['idOrgano'] ?? null,
                        'documento_tipo' => $o['descDocIde'] ?? null,
                        'documento_numero' => $o['nroDocumento'] ?? null,
                        'apellidos_nombres' => $o['apellidosNomb'] ?? null,
                        'tipo_organo' => $o['descTipoOrgano'] ?? null,
                        'cargo' => $o['descCargo'] ?? null,
                        'fecha_ingreso' => $o['fechaIngreso'] ?? null,
                    ];
                }, $conf['organosAdm'] ?? []),
            ];

            $ant = $resumen['antecedentes'] ?? [];
            $antecedentes = [
                'sanciones' => $ant['sanciones'] ?? [],
                'medidas_cautelares' => $ant['medidasCautelares'] ?? [],
                'inhabilitaciones_judiciales' => $ant['inhsJudicial'] ?? [],
                'inhabilitaciones_administrativas' => $ant['inhsAdministrativa'] ?? [],
                'penalidades' => $ant['penalidades'] ?? [],
                'fecha_consulta_sanciones' => $ant['fechaConsultaSancTCE'] ?? null,
            ];
        }

        if (is_array($grupos)) {
            $gruposData = $grupos['gruposeconomicos'] ?? [];
        }

        return [
            'cui' => $cui,
            'actualizado' => $fichaJson['dataInfo']['updatedTo'] ?? null,
            'proveedor' => [
                'codigo_proveedor' => $proveedor['codProv'] ?? null,
                'id_origen' => $proveedor['idOrigenProv'] ?? null,
                'ruc' => $proveedor['numRuc'] ?? null,
                'razon_social' => $proveedor['nomRzsProv'] ?? null,
                'habilitado' => $proveedor['esHabilitado'] ?? null,
                'apto_contratar' => $proveedor['esAptoContratar'] ?? null,
                'tipos_registro' => $proveedor['lscIdTipReg'] ?? null,
                'tipos_registro_vigentes' => $proveedor['lscIdTipRegVig'] ?? null,
                'emails' => $proveedor['emails'] ?? [],
                'telefonos' => $proveedor['telefonos'] ?? [],
                'tipo_personeria' => $proveedor['tipoPersoneria'] ?? null,
            ],
            'sunat' => $sunat,
            'conformacion' => $conformacion,
            'antecedentes' => $antecedentes,
            'estadisticas' => $fichaJson['estadisticaT01'] ?? null,
            'grupos_economicos_smv' => $gruposData,
            'total_contrataciones' => $fichaJson['totalContrataciones'] ?? null,
        ];
    }
}