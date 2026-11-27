<?php

/**
 * ============================================================================
 * SCRAPER DE OBRAS PÚBLICAS - PLATAFORMA INFOBRAS (CONTRALORÍA DEL PERÚ)
 * ============================================================================
 * 
 * Script de Data Scraping en PHP Puro (sin dependencias externas).
 * Permite consultar el estado de obras públicas mediante el CUI (Código Único
 * de Inversiones) apuntando directamente al endpoint AJAX del visor cartográfico.
 *
 * USO POR LÍNEA DE COMANDOS (CLI):
 * -------------------------------------------------------------
 * 1. Consultar un CUI individual:
 *    php scripts/infobras_scraper.php 2314930
 *
 * 2. Consultar múltiples CUIs:
 *    php scripts/infobras_scraper.php 2314930 2111665 2106321
 *
 * 3. Consultar desde un archivo y exportar a JSON:
 *    php scripts/infobras_scraper.php --file=cuis.txt --output=resultados.json --delay=2.5
 *
 * 4. Cambiar método HTTP (GET o POST):
 *    php scripts/infobras_scraper.php 2314930 --method=GET
 *
 * USO COMO LIBRERÍA / CLASE EN TU PROPIO CÓDIGO:
 * -------------------------------------------------------------
 * require_once __DIR__ . '/scripts/infobras_scraper.php';
 * $scraper = new InfobrasScraperStandalone();
 * $resultado = $scraper->consultar('2314930');
 * print_r($resultado);
 * ============================================================================
 */

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| ========================== RELLENAR AQUÍ ===============================
|--------------------------------------------------------------------------
| Si la Contraloría cambia el endpoint o añade protección por Cookies/Tokens,
| actualiza estas constantes.
|
| CÓMO EXTRAER ESTOS DATOS CON GOOGLE CHROME (PASO A PASO):
| 1. Abre Google Chrome y visita:
|    https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Index?search-level=avanzada
| 2. Abre las Herramientas de Desarrollador (F12 o Ctrl+Mayús+I) y ve a la pestaña "Network" (Red).
| 3. Filtra por "Fetch/XHR".
| 4. En la interfaz web, ingresa un CUI en la búsqueda avanzada (ej: 2314930) y presiona "BUSCAR".
| 5. En el listado de peticiones de Network, localiza la llamada "BusquedaAvanzada".
| 6. Haz clic derecho en ella -> Copy -> Copy as cURL.
| 7. Revisa las cabeceras y parámetros:
|    - URL del endpoint => Actualiza INFOBRAS_URL_BASE e INFOBRAS_ENDPOINT
|    - Cookie => Si aparece una cabecera "Cookie: ASP.NET_SessionId=...", cópiala
|      y pégala en INFOBRAS_COOKIE_SESION abajo.
|--------------------------------------------------------------------------
*/
define('INFOBRAS_URL_BASE', 'https://infobras.contraloria.gob.pe/InfobrasWeb');
define('INFOBRAS_ENDPOINT', '/Mapa/MapaEstadistico/BusquedaAvanzada'); // <!-- RELLENAR AQUÍ si cambia la ruta
define('INFOBRAS_COOKIE_SESION', '');                                // <!-- RELLENAR AQUÍ si exige cookie de sesión
define('INFOBRAS_METODO_DEFAULT', 'POST');                           // POST o GET
define('INFOBRAS_TIMEOUT_SEG', 15);                                  // Timeout máximo por petición
define('INFOBRAS_DELAY_MIN_SEG', 2.0);                               // Pausa mínima de cortesía (Rate Limiting)
define('INFOBRAS_DELAY_MAX_SEG', 3.5);                               // Pausa máxima con jitter aleatorio

class InfobrasScraperStandalone
{
    private string $baseUrl;
    private string $endpoint;
    private string $method;
    private int $timeout;
    private int $connectTimeout;
    private float $delayMin;
    private float $delayMax;
    private string $cookie;
    private string $userAgent;

    public function __construct(array $config = [])
    {
        $this->baseUrl = rtrim($config['base_url'] ?? INFOBRAS_URL_BASE, '/');
        $this->endpoint = '/' . ltrim($config['endpoint'] ?? INFOBRAS_ENDPOINT, '/');
        $this->method = strtoupper($config['method'] ?? INFOBRAS_METODO_DEFAULT);
        $this->timeout = (int) ($config['timeout'] ?? INFOBRAS_TIMEOUT_SEG);
        $this->connectTimeout = (int) ($config['connect_timeout'] ?? 8);
        $this->delayMin = (float) ($config['delay_min'] ?? INFOBRAS_DELAY_MIN_SEG);
        $this->delayMax = (float) ($config['delay_max'] ?? INFOBRAS_DELAY_MAX_SEG);
        $this->cookie = (string) ($config['cookie'] ?? INFOBRAS_COOKIE_SESION);
        $this->userAgent = $config['user_agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';
    }

    /**
     * Consulta una obra pública individual en INFOBRAS a través de su CUI.
     *
     * @param string|int $cui Código Único de Inversiones (ej: '2314930')
     * @return array Estructura con estado, total de obras y detalle normalizado
     */
    public function consultar(string|int $cui): array
    {
        $cuiLimpio = trim((string) $cui);

        if ($cuiLimpio === '' || !ctype_digit($cuiLimpio)) {
            return [
                'cui' => (string) $cui,
                'status' => 'error',
                'http_code' => 422,
                'total' => 0,
                'data' => [],
                'message' => 'El CUI debe ser un valor estrictamente numérico.',
                'error_detail' => 'Formato de CUI no válido',
            ];
        }

        $url = $this->baseUrl . $this->endpoint;

        $headers = [
            'User-Agent: ' . $this->userAgent,
            'Accept: application/json, text/javascript, */*; q=0.01',
            'X-Requested-With: XMLHttpRequest',
            'Referer: ' . $this->baseUrl . '/Mapa/Index?search-level=avanzada',
            'Origin: ' . $this->baseUrl,
        ];

        if ($this->cookie !== '') {
            $headers[] = 'Cookie: ' . $this->cookie;
        }

        // Parámetros compatibles con BusquedaAvanzada
        $params = [
            'nombre' => '',
            'codigo' => '',
            'valor' => $cuiLimpio,
            'codigoCUI' => $cuiLimpio,
            'searchLevel' => 'avanzada',
            'desde' => '',
            'hasta' => '',
            'minimo' => '',
            'maximo' => '',
            'nivel1' => '',
            'nivel2' => '',
            'nivel3' => '',
            'controlSocial' => '',
            'controlGubernamental' => '',
            'tipoControl' => '',
            'marca' => '',
            'departamento' => '',
            'provincia' => '',
            'distrito' => '',
            'estado' => '',
            'modalidadEjecucion' => '',
            'orderBy' => '',
            'pageNumber' => 1,
            'pageSize' => 20,
        ];

        $ch = curl_init();
        $curlOptions = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => 'gzip, deflate',
        ];

        if ($this->method === 'GET') {
            $curlOptions[CURLOPT_URL] = $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
            $curlOptions[CURLOPT_HTTPGET] = true;
            $curlOptions[CURLOPT_HTTPHEADER] = $headers;
        } else {
            // POST JSON
            $payload = json_encode($params, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json; charset=utf-8';
            $headers[] = 'Content-Length: ' . strlen((string) $payload);

            $curlOptions[CURLOPT_URL] = $url;
            $curlOptions[CURLOPT_POST] = true;
            $curlOptions[CURLOPT_POSTFIELDS] = $payload;
            $curlOptions[CURLOPT_HTTPHEADER] = $headers;
        }

        curl_setopt_array($ch, $curlOptions);

        $tiempoInicio = microtime(true);
        $body = curl_exec($ch);
        $duracionMs = round((microtime(true) - $tiempoInicio) * 1000, 2);

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $curlError = curl_error($ch);
        curl_close($ch);

        $rawBody = is_string($body) ? trim($body) : '';

        // 1. Error de transporte / timeout
        if ($errno !== 0) {
            $esTimeout = ($errno === CURLE_OPERATION_TIMEDOUT || $errno === 28);
            return [
                'cui' => $cuiLimpio,
                'status' => $esTimeout ? 'timeout' : 'error',
                'http_code' => $statusCode > 0 ? $statusCode : 504,
                'total' => 0,
                'data' => [],
                'message' => $esTimeout
                    ? "Tiempo de espera agotado al consultar Infobras (timeout {$this->timeout}s)."
                    : "Error de red cURL: {$curlError}",
                'error_detail' => $curlError,
            ];
        }

        // 2. HTTP 403 Forbidden (WAF / Firewall)
        if ($statusCode === 403) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'blocked',
                'http_code' => 403,
                'total' => 0,
                'data' => [],
                'message' => 'Acceso denegado (403 Forbidden). La Contraloría ha bloqueado la IP o requiere verificación.',
                'error_detail' => 'Bloqueo por WAF/Firewall',
            ];
        }

        // 3. HTTP 401 Unauthorized
        if ($statusCode === 401) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'blocked',
                'http_code' => 401,
                'total' => 0,
                'data' => [],
                'message' => 'No autorizado (401). La sesión o token de Infobras expiró.',
                'error_detail' => 'HTTP 401 Unauthorized',
            ];
        }

        // 4. HTTP 5xx Server Error
        if ($statusCode >= 500) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'error',
                'http_code' => $statusCode,
                'total' => 0,
                'data' => [],
                'message' => "Error interno en el servidor de Infobras (HTTP {$statusCode}).",
                'error_detail' => substr($rawBody, 0, 300),
            ];
        }

        // 5. Detectar HTML encubierto en vez de JSON
        if (str_starts_with($rawBody, '<!') || str_starts_with(strtolower($rawBody), '<html')) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'blocked',
                'http_code' => $statusCode,
                'total' => 0,
                'data' => [],
                'message' => 'El servidor devolvió una página HTML en lugar de JSON.',
                'error_detail' => 'Respuesta HTML no parseable',
            ];
        }

        // 6. Decodificar JSON
        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'error',
                'http_code' => $statusCode,
                'total' => 0,
                'data' => [],
                'message' => 'El servidor no devolvió un JSON válido: ' . json_last_error_msg(),
                'error_detail' => json_last_error_msg(),
            ];
        }

        // 7. Validar código de respuesta interno de Infobras
        $code = $decoded['Code'] ?? 0;
        if ($code !== 0 && $code !== '0') {
            $errDesc = $decoded['Description'] ?? $decoded['ErrorDescription'] ?? 'Error desconocido';
            return [
                'cui' => $cuiLimpio,
                'status' => 'error',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => "Infobras reportó un error: {$errDesc}",
                'error_detail' => (string) $errDesc,
            ];
        }

        // 8. Normalizar array de obras
        $rawResult = $decoded['Result'] ?? [];
        if (!is_array($rawResult) || count($rawResult) === 0) {
            return [
                'cui' => $cuiLimpio,
                'status' => 'not_found',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => "No se encontraron obras registradas en Infobras con el CUI {$cuiLimpio}.",
            ];
        }

        $obras = [];
        foreach ($rawResult as $item) {
            if (!is_array($item)) continue;

            $codigo = $item['Codigo'] ?? $item['codigoObra'] ?? null;
            $imagen = $item['Imagen'] ?? null;
            $imagenUrl = ($imagen && is_string($imagen) && trim($imagen) !== '')
                ? "{$this->baseUrl}/Archivo/ShowFile?filename=" . urlencode($imagen) . '&contentType=image/jpg'
                : null;

            $obras[] = [
                'codigo_infobras' => $codigo,
                'cui' => (string) ($item['CUI'] ?? $item['codUniqInv'] ?? $cuiLimpio),
                'snip' => $item['SNIP'] ?? $item['codSnip'] ?? null,
                'nombre_obra' => trim((string) ($item['NombreObra'] ?? $item['nombrObra'] ?? 'Sin nombre')),
                'estado' => trim((string) ($item['Estado'] ?? $item['estObra'] ?? 'No especificado')),
                'ubicacion' => trim((string) ($item['Ubicacion'] ?? '')),
                'entidad' => $item['EntidadNombre'] ?? $item['nombreEntidad'] ?? null,
                'modalidad' => $item['ModalidadEjecucion'] ?? $item['nombrModalidad'] ?? null,
                'monto' => $item['Monto'] ?? $item['montoObraSoles'] ?? null,
                'avance_fisico' => $item['AvanceFisico'] ?? $item['realAvanceFisico'] ?? null,
                'imagen_url' => $imagenUrl,
                'url_ficha_sumario' => $codigo ? "{$this->baseUrl}/Mapa/Sumario?ObraId={$codigo}" : null,
                'raw' => $item,
            ];
        }

        return [
            'cui' => $cuiLimpio,
            'status' => 'success',
            'http_code' => 200,
            'total' => count($obras),
            'data' => $obras,
            'message' => "Se encontraron " . count($obras) . " obra(s) para el CUI {$cuiLimpio}.",
        ];
    }

    /**
     * Procesa múltiples CUIs aplicando rate limiting inteligente entre peticiones.
     *
     * @param array<int, string|int> $cuis
     * @return array
     */
    public function consultarMultiples(array $cuis): array
    {
        $resultados = [];
        $total = count($cuis);
        $i = 0;

        foreach ($cuis as $cui) {
            $i++;
            $resultados[] = $this->consultar($cui);

            if ($i < $total) {
                $this->pausaRateLimiting();
            }
        }

        return $resultados;
    }

    /**
     * Generador para procesar hasta 10,000+ CUIs sin saturar la memoria RAM.
     *
     * @param iterable $cuis
     * @return Generator
     */
    public function streamConsultar(iterable $cuis): Generator
    {
        $idx = 0;
        foreach ($cuis as $cui) {
            yield $idx => $this->consultar($cui);
            $idx++;
            $this->pausaRateLimiting();

            if ($idx % 250 === 0 && function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }
    }

    /**
     * Pausa con jitter aleatorio para no crear patrones fijos detectables por WAFs.
     */
    private function pausaRateLimiting(): void
    {
        $min = (int) ($this->delayMin * 1_000_000);
        $max = (int) ($this->delayMax * 1_000_000);
        $pausa = ($max > $min) ? random_int($min, $max) : $min;
        if ($pausa > 0) {
            usleep($pausa);
        }
    }
}

// ============================================================================
// LÓGICA DE EJECUCIÓN DIRECTA POR CLI
// ============================================================================

if (php_sapi_name() === 'cli' && isset($argv[0]) && realpath($argv[0]) === __FILE__) {
    $opciones = getopt('', ['file:', 'output:', 'delay:', 'method:', 'help']);

    if (isset($opciones['help']) || (count($argv) <= 1 && empty($opciones))) {
        echo "=== INFOBRAS SCRAPER (PHP PURO) ===\n";
        echo "Uso:\n";
        echo "  php scripts/infobras_scraper.php <CUI_1> [CUI_2 ...]\n";
        echo "  php scripts/infobras_scraper.php --file=cuis.txt [--output=resultados.json] [--delay=2.5] [--method=POST|GET]\n\n";
        echo "Ejemplo:\n";
        echo "  php scripts/infobras_scraper.php 2314930\n";
        exit(0);
    }

    $config = [];
    if (isset($opciones['delay'])) {
        $delay = (float) $opciones['delay'];
        $config['delay_min'] = $delay;
        $config['delay_max'] = $delay + 1.0;
    }
    if (isset($opciones['method'])) {
        $config['method'] = strtoupper((string) $opciones['method']);
    }

    $scraper = new InfobrasScraperStandalone($config);

    $cuis = [];
    if (isset($opciones['file'])) {
        $rutaArchivo = $opciones['file'];
        if (!file_exists($rutaArchivo)) {
            fwrite(STDERR, "[ERROR] No existe el archivo: {$rutaArchivo}\n");
            exit(1);
        }
        $lineas = file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lineas !== false) {
            foreach ($lineas as $l) {
                $limpio = trim($l);
                if ($limpio !== '' && ctype_digit($limpio)) {
                    $cuis[] = $limpio;
                }
            }
        }
    } else {
        // Tomar argumentos posicionales que no sean opciones con guión
        for ($i = 1; $i < count($argv); $i++) {
            if (!str_starts_with($argv[$i], '--')) {
                $cuis[] = trim($argv[$i]);
            }
        }
    }

    if (empty($cuis)) {
        fwrite(STDERR, "[AVISO] No se proporcionaron CUIs válidos.\n");
        exit(1);
    }

    echo "Consultando " . count($cuis) . " CUI(s) en INFOBRAS...\n";
    $resultados = [];

    if (count($cuis) > 100) {
        // Modo stream para no consumir RAM
        foreach ($scraper->streamConsultar($cuis) as $idx => $res) {
            $resultados[] = $res;
            echo " [" . ($idx + 1) . "/" . count($cuis) . "] CUI {$res['cui']} => {$res['status']} ({$res['total']} obras)\n";
        }
    } else {
        foreach ($cuis as $idx => $cui) {
            $res = $scraper->consultar($cui);
            $resultados[] = $res;
            echo " [" . ($idx + 1) . "/" . count($cuis) . "] CUI {$cui} => {$res['status']} ({$res['total']} obras)\n";

            if ($idx < count($cuis) - 1) {
                $delaySec = $config['delay_min'] ?? INFOBRAS_DELAY_MIN_SEG;
                echo "   ...pausa de cortesía ({$delaySec}s)...\n";
                usleep((int) ($delaySec * 1_000_000));
            }
        }
    }

    // Salida por pantalla formateada
    echo "\n=== RESUMEN DE RESULTADOS ===\n";
    foreach ($resultados as $r) {
        echo "\n------------------------------------------------------------\n";
        echo "CUI: {$r['cui']} | Estado: {$r['status']} | Obras: {$r['total']}\n";
        echo "Mensaje: {$r['message']}\n";
        if (!empty($r['data'])) {
            foreach ($r['data'] as $obra) {
                echo "  * Código Infobras : {$obra['codigo_infobras']}\n";
                echo "    Obra            : {$obra['nombre_obra']}\n";
                echo "    Estado          : {$obra['estado']}\n";
                echo "    Ubicación       : {$obra['ubicacion']}\n";
                echo "    Ficha Sumario   : {$obra['url_ficha_sumario']}\n";
            }
        }
    }
    echo "------------------------------------------------------------\n";

    if (isset($opciones['output'])) {
        $rutaSalida = $opciones['output'];
        file_put_contents($rutaSalida, json_encode($resultados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "\n[OK] Resultados guardados en: {$rutaSalida}\n";
    }
}
