<?php

declare(strict_types=1);

namespace App\Services;

use Generator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Servicio de extracción y consulta de obras públicas desde INFOBRAS (Contraloría de la República del Perú).
 *
 * Busca obras públicas mediante el CUI (Código Único de Inversiones / Código SNIP),
 * apuntando al endpoint AJAX del visor cartográfico sin realizar scraping de DOM/HTML.
 */
class InfobrasScraperService
{
    /*
    |--------------------------------------------------------------------------
    | ========================== RELLENAR AQUÍ ===============================
    |--------------------------------------------------------------------------
    | Si la Contraloría General de la República actualiza su endpoint o exige
    | cookies de sesión / tokens anti-CSRF dinámicos, actualiza estos valores
    | aquí o en tu archivo .env.
    |
    | INSTRUCCIONES PARA OBTENER LOS DATOS DESDE GOOGLE CHROME:
    | 1. Abre Google Chrome y entra a:
    |    https://infobras.contraloria.gob.pe/InfobrasWeb/Mapa/Index?search-level=avanzada
    | 2. Presiona F12 (o Clic derecho -> Inspeccionar) y ve a la pestaña "Network" (Red).
    | 3. En el filtro de red, selecciona "Fetch/XHR".
    | 4. En el mapa, abre el panel de búsqueda avanzada, ingresa un CUI (ej: 2314930) y presiona "BUSCAR".
    | 5. Busca en la lista de peticiones la llamada a:
    |    "BusquedaAvanzada" o "busqueda/obras"
    | 6. Haz clic derecho sobre esa petición -> Copy -> Copy as cURL (bash).
    | 7. Revisa los valores copiados:
    |    - Request URL  => Copia la ruta a INFOBRAS_ENDPOINT (ej: /Mapa/MapaEstadistico/BusquedaAvanzada)
    |    - Request Method => GET o POST (colócalo en INFOBRAS_METHOD)
    |    - Headers: "Cookie" => Si aparece una cookie como "ASP.NET_SessionId=xxxx",
    |      pégala en INFOBRAS_COOKIE.
    |--------------------------------------------------------------------------
    */
    public const DEFAULT_BASE_URL = 'https://infobras.contraloria.gob.pe/InfobrasWeb';
    public const DEFAULT_ENDPOINT = '/Mapa/MapaEstadistico/BusquedaAvanzada';
    public const DEFAULT_METHOD = 'POST'; // 'POST' o 'GET'
    public const DEFAULT_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36';
    public const DEFAULT_TIMEOUT = 60;
    public const DEFAULT_CONNECT_TIMEOUT = 45;
    public const DEFAULT_MAX_RETRIES = 3;
    public const DEFAULT_RETRY_DELAY = 2; // segundos de espera entre reintentos

    protected string $baseUrl;
    protected string $endpoint;
    protected string $method;
    protected int $timeout;
    protected int $connectTimeout;
    protected int $maxRetries;
    protected int $retryDelay;
    protected float $delayMin;
    protected float $delayMax;
    protected string $cookie;
    protected string $userAgent;
    protected ?string $proxy;

    /**
     * @param array<string, mixed> $config Opciones de configuración personalizadas
     */
    public function __construct(array $config = [])
    {
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? config('services.infobras.base_url', env('INFOBRAS_BASE_URL', self::DEFAULT_BASE_URL))), '/');
        $this->endpoint = '/' . ltrim((string) ($config['endpoint'] ?? config('services.infobras.endpoint', env('INFOBRAS_ENDPOINT', self::DEFAULT_ENDPOINT))), '/');
        $this->method = strtoupper((string) ($config['method'] ?? config('services.infobras.method', env('INFOBRAS_METHOD', self::DEFAULT_METHOD))));
        $this->timeout = (int) ($config['timeout'] ?? config('services.infobras.timeout', env('INFOBRAS_TIMEOUT', self::DEFAULT_TIMEOUT)));
        $this->connectTimeout = (int) ($config['connect_timeout'] ?? config('services.infobras.connect_timeout', env('INFOBRAS_CONNECT_TIMEOUT', self::DEFAULT_CONNECT_TIMEOUT)));
        $this->maxRetries = (int) ($config['max_retries'] ?? config('services.infobras.max_retries', self::DEFAULT_MAX_RETRIES));
        $this->retryDelay = (int) ($config['retry_delay'] ?? config('services.infobras.retry_delay', self::DEFAULT_RETRY_DELAY));
        $this->delayMin = (float) ($config['delay_min'] ?? config('services.infobras.delay_min', env('INFOBRAS_DELAY_MIN', 2.0)));
        $this->delayMax = (float) ($config['delay_max'] ?? config('services.infobras.delay_max', env('INFOBRAS_DELAY_MAX', 3.5)));
        $this->cookie = (string) ($config['cookie'] ?? config('services.infobras.cookie', env('INFOBRAS_COOKIE', '')));
        $this->userAgent = (string) ($config['user_agent'] ?? config('services.infobras.user_agent', env('INFOBRAS_USER_AGENT', self::DEFAULT_USER_AGENT)));
        $proxy = trim((string) ($config['proxy'] ?? config('services.infobras.proxy') ?? ''));
        $this->proxy = $proxy !== '' ? $proxy : null;
    }

    /**
     * Consulta una obra pública individual en INFOBRAS a través de su CUI.
     *
     * @param string|int $cui Código Único de Inversiones (ej: '2314930')
     * @param array<string, mixed> $opciones Opciones adicionales de petición
     * @return array{
     *     cui: string,
     *     status: 'success'|'not_found'|'error'|'blocked'|'timeout',
     *     http_code: int,
     *     total: int,
     *     data: array<int, array<string, mixed>>,
     *     message: string,
     *     error_detail?: ?string
     * }
     */
    public function consultarPorCui(string|int $cui, array $opciones = []): array
    {
        $cuiLimpio = trim((string) $cui);

        if ($cuiLimpio === '' || !ctype_digit($cuiLimpio)) {
            $this->logWarning("CUI inválido proporcionado: '{$cui}'");
            return [
                'cui' => (string) $cui,
                'status' => 'error',
                'http_code' => 422,
                'total' => 0,
                'data' => [],
                'message' => 'El CUI debe ser un valor numérico válido.',
                'error_detail' => 'Formato no numérico o vacío',
            ];
        }

        return $this->ejecutarPeticion($cuiLimpio, $opciones);
    }

    /**
     * Consulta múltiples CUIs devolviendo un array con los resultados estructurados.
     * Aplica pausa (rate limiting) entre llamadas consecutivas para evitar bloqueos por IP.
     *
     * NOTA: Para listas masivas (> 1,000 CUIs) se recomienda usar streamConsultar()
     * para optimizar el consumo de memoria RAM.
     *
     * @param array<int, string|int> $cuis Lista de CUIs a consultar
     * @param array<string, mixed> $opciones Opciones adicionales
     * @return array<int, array<string, mixed>>
     */
    public function consultarMultiples(array $cuis, array $opciones = []): array
    {
        $resultados = [];
        $total = count($cuis);
        $contador = 0;

        foreach ($cuis as $cui) {
            $contador++;
            $resultados[] = $this->consultarPorCui($cui, $opciones);

            // Aplicar pausa solo si aún quedan elementos por procesar
            if ($contador < $total) {
                $this->aplicarRateLimiting();
            }
        }

        return $resultados;
    }

    /**
     * Generador PHP (yield) para procesar grandes volúmenes de CUIs (ej. 10,000 CUIs)
     * sin agotar la memoria del servidor. Libera periódicamente la recolección de basura.
     *
     * @param iterable<int, string|int> $cuis Colección o array de CUIs
     * @param array<string, mixed> $opciones Opciones adicionales
     * @return Generator<int, array<string, mixed>>
     */
    public function streamConsultar(iterable $cuis, array $opciones = []): Generator
    {
        $indice = 0;

        foreach ($cuis as $cui) {
            $resultado = $this->consultarPorCui($cui, $opciones);
            yield $indice => $resultado;
            $indice++;

            // Rate limiting entre iteraciones
            $this->aplicarRateLimiting();

            // Limpieza periódica de ciclos de memoria para lotes masivos
            if ($indice % 200 === 0 && function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        }
    }

    /**
     * Construye y despacha la petición HTTP hacia el endpoint de INFOBRAS.
     *
     * @param string $cui CUI numérico limpio
     * @param array<string, mixed> $opciones Opciones que pueden sobreescribir método o parámetros
     * @return array<string, mixed>
     */
    protected function ejecutarPeticion(string $cui, array $opciones = []): array
    {
        $url = $this->baseUrl . $this->endpoint;
        $metodo = strtoupper((string) ($opciones['method'] ?? $this->method));
        $pageNumber = (int) ($opciones['page'] ?? 1);
        $pageSize = (int) ($opciones['page_size'] ?? 20);

        // Cabeceras simulando navegador legítimo y AJAX
        $headers = [
            'User-Agent' => $this->userAgent,
            'Accept' => 'application/json, text/javascript, */*; q=0.01',
            'X-Requested-With' => 'XMLHttpRequest',
            'Referer' => $this->baseUrl . '/Mapa/Index?search-level=avanzada',
            'Origin' => $this->baseUrl,
        ];

        if ($this->cookie !== '') {
            $headers['Cookie'] = $this->cookie;
        }

        // Payload compatible tanto con el controlador BusquedaAvanzada como con busqueda/obras
        $params = [
            'nombre' => '',
            'codigo' => '',
            'valor' => $cui,
            'codigoCUI' => $cui,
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
            'pageNumber' => $pageNumber,
            'pageSize' => $pageSize,
        ];

        $tiempoInicio = microtime(true);
        $maxIntentos = max(1, $this->maxRetries);
        $httpResponse = null;

        try {
            // Sistema de reintentos: hasta 3 intentos con 2s de espera en caso de Timeout o Error 500
            for ($intento = 1; $intento <= $maxIntentos; $intento++) {
                // Se despacha la petición usando el cliente cURL nativo configurado
                $httpResponse = $this->despacharCurl($url, $metodo, $headers, $params);

                $esTimeout = in_array($httpResponse['errno'], [CURLE_OPERATION_TIMEDOUT, 28], true);
                $esErrorServidor = $httpResponse['status'] >= 500;

                if (($esTimeout || $esErrorServidor) && $intento < $maxIntentos) {
                    $motivo = $esTimeout
                        ? "Timeout de conexión ({$httpResponse['curl_error']} - límite {$this->timeout}s)"
                        : "Error HTTP {$httpResponse['status']} del servidor de Infobras";

                    $this->logWarning("Intento {$intento}/{$maxIntentos} falló para CUI {$cui} debido a {$motivo}. Reintentando en {$this->retryDelay}s...");

                    sleep($this->retryDelay);
                    continue;
                }

                // Si no es timeout ni error 5xx, o si ya se agotaron los intentos, salir del bucle
                break;
            }

            $duracionMs = round((microtime(true) - $tiempoInicio) * 1000, 2);

            return $this->procesarRespuesta($cui, $httpResponse, $duracionMs);
        } catch (\Throwable $e) {
            $duracionMs = round((microtime(true) - $tiempoInicio) * 1000, 2);
            $this->logError("Excepción consultando CUI {$cui}: {$e->getMessage()}", [
                'cui' => $cui,
                'duracion_ms' => $duracionMs,
                'excepcion' => get_class($e),
            ]);

            return [
                'cui' => $cui,
                'status' => 'error',
                'http_code' => 500,
                'total' => 0,
                'data' => [],
                'message' => 'No se pudo completar la consulta a INFOBRAS en este momento.',
            ];
        }
    }

    /**
     * Ejecutor cURL nativo de alta eficiencia con soporte dual (GET / POST JSON / POST Form-Data).
     *
     * @param string $url URL completa del endpoint
     * @param string $metodo GET o POST
     * @param array<string, string> $headers Cabeceras HTTP
     * @param array<string, mixed> $params Parámetros de búsqueda
     * @return array{status: int, body: string, curl_error: string, errno: int}
     */
    protected function despacharCurl(string $url, string $metodo, array $headers, array $params): array
    {
        $ch = curl_init();

        $formatearHeaders = [];
        foreach ($headers as $k => $v) {
            $formatearHeaders[] = "{$k}: {$v}";
        }

        $opciones = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => $this->userAgent, // User-Agent real de navegador web moderno
            CURLOPT_ENCODING => 'gzip, deflate',
        ];

        $caBundle = config('proyectos.ca_bundle');
        if (is_string($caBundle) && $caBundle !== '' && is_file($caBundle)) {
            $opciones[CURLOPT_CAINFO] = $caBundle;
        }
        if ($this->proxy !== null) {
            $opciones[CURLOPT_PROXY] = $this->proxy;
        }

        if ($metodo === 'GET') {
            $urlConQuery = $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
            $opciones[CURLOPT_URL] = $urlConQuery;
            $opciones[CURLOPT_HTTPGET] = true;
            $opciones[CURLOPT_HTTPHEADER] = $formatearHeaders;
        } else {
            // POST: se envía payload JSON como requiere el endpoint AJAX moderno de Infobras
            $jsonPayload = json_encode($params, JSON_UNESCAPED_UNICODE);
            $formatearHeaders[] = 'Content-Type: application/json; charset=utf-8';
            $formatearHeaders[] = 'Content-Length: ' . strlen((string) $jsonPayload);

            $opciones[CURLOPT_URL] = $url;
            $opciones[CURLOPT_POST] = true;
            $opciones[CURLOPT_POSTFIELDS] = $jsonPayload;
            $opciones[CURLOPT_HTTPHEADER] = $formatearHeaders;
        }

        curl_setopt_array($ch, $opciones);

        $body = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $curlError = curl_error($ch);

        curl_close($ch);

        return [
            'status' => $statusCode,
            'body' => is_string($body) ? $body : '',
            'curl_error' => $curlError,
            'errno' => $errno,
        ];
    }

    /**
     * Valida exhaustivamente la respuesta HTTP, analizando códigos de estado,
     * formato JSON, respuestas HTML encubiertas y estructuración de obras.
     *
     * @param string $cui CUI consultado
     * @param array{status: int, body: string, curl_error: string, errno: int} $httpResponse
     * @param float $duracionMs
     * @return array<string, mixed>
     */
    protected function procesarRespuesta(string $cui, array $httpResponse, float $duracionMs): array
    {
        $status = $httpResponse['status'];
        $rawBody = trim($httpResponse['body']);
        $errno = $httpResponse['errno'];

        // 1. Manejo de errores a nivel de transporte (Timeouts o caída de red)
        if ($errno !== 0) {
            $esTimeout = in_array($errno, [CURLE_OPERATION_TIMEDOUT, 28], true);
            $this->logWarning("Fallo de conexión cURL al consultar CUI {$cui}: {$httpResponse['curl_error']} (errno {$errno})");

            return [
                'cui' => $cui,
                'status' => $esTimeout ? 'timeout' : 'error',
                'http_code' => $status > 0 ? $status : 504,
                'total' => 0,
                'data' => [],
                'message' => $esTimeout
                    ? 'Tiempo de espera agotado al consultar el portal oficial de INFOBRAS.'
                    : 'No se pudo establecer conexión segura con el portal oficial de INFOBRAS.',
            ];
        }

        // 2. Manejo de bloqueos WAF / Cloudflare / 403 Forbidden
        if ($status === 403) {
            $this->logError("Bloqueo 403 Forbidden detectado en INFOBRAS para CUI {$cui}. Posible WAF/IP rate limit.");
            return [
                'cui' => $cui,
                'status' => 'blocked',
                'http_code' => 403,
                'total' => 0,
                'data' => [],
                'message' => 'Acceso denegado (403). La Contraloría ha bloqueado temporalmente la petición o requiere captcha/cookies.',
                'error_detail' => 'HTTP 403 Forbidden - WAF o Firewall de Contraloría activo',
            ];
        }

        // 3. Manejo de autenticación / sesión requerida (401)
        if ($status === 401) {
            $this->logWarning("Respuesta 401 Unauthorized para CUI {$cui}. Se requiere renovar sesión o cookie.");
            return [
                'cui' => $cui,
                'status' => 'blocked',
                'http_code' => 401,
                'total' => 0,
                'data' => [],
                'message' => 'No autorizado (401). El token o la cookie de sesión de Infobras ha expirado.',
                'error_detail' => 'HTTP 401 Unauthorized',
            ];
        }

        // 4. Manejo de error de servidor interno de Contraloría (500)
        if ($status >= 500) {
            $this->logError("Error 5xx del servidor de Infobras para CUI {$cui}. Código HTTP: {$status}", [
                'preview' => substr($rawBody, 0, 200),
            ]);
            return [
                'cui' => $cui,
                'status' => 'error',
                'http_code' => $status,
                'total' => 0,
                'data' => [],
                'message' => "El servidor oficial de INFOBRAS respondió con error (HTTP {$status}).",
            ];
        }

        // 5. Validar si la respuesta es HTML encubierto (ej: pantalla de error IIS o captcha con HTTP 200)
        if (str_starts_with($rawBody, '<!') || str_starts_with(strtolower($rawBody), '<html')) {
            $this->logWarning("Infobras devolvió HTML en vez de JSON para CUI {$cui}. Posible página de bloqueo o redirección.", [
                'preview' => substr($rawBody, 0, 200),
            ]);

            return [
                'cui' => $cui,
                'status' => 'blocked',
                'http_code' => $status,
                'total' => 0,
                'data' => [],
                'message' => 'El servidor devolvió una página HTML en lugar del JSON esperado. Verifique cookies o WAF.',
                'error_detail' => 'Respuesta HTML no parseable como JSON',
            ];
        }

        // 6. Decodificar JSON
        $decoded = json_decode($rawBody, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $this->logError("Respuesta JSON inválida de Infobras para CUI {$cui}: " . json_last_error_msg());
            return [
                'cui' => $cui,
                'status' => 'error',
                'http_code' => $status,
                'total' => 0,
                'data' => [],
                'message' => 'Respuesta no válida del servidor de Infobras (JSON malformado).',
                'error_detail' => json_last_error_msg(),
            ];
        }

        // 7. Evaluar códigos de error lógicos del API de Infobras (ej: Oracle ORA-XXXX o Code != 0)
        $code = $decoded['Code'] ?? 0;
        if ($code !== 0 && $code !== '0') {
            $descripcionError = $decoded['Description'] ?? $decoded['ErrorDescription'] ?? 'Error desconocido en backend de Infobras';
            $this->logWarning("Infobras reportó Code {$code} para CUI {$cui}: {$descripcionError}");

            return [
                'cui' => $cui,
                'status' => 'error',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => "Infobras reportó un error en la consulta: {$descripcionError}",
                'error_detail' => (string) $descripcionError,
            ];
        }

        // 8. Normalizar array de obras
        $rawResult = $decoded['Result'] ?? [];
        if (!is_array($rawResult) || count($rawResult) === 0) {
            $this->logInfo("CUI {$cui} consultado exitosamente: no se encontraron obras registradas ({$duracionMs}ms).");
            return [
                'cui' => $cui,
                'status' => 'not_found',
                'http_code' => 200,
                'total' => 0,
                'data' => [],
                'message' => "No se encontraron obras registradas en Infobras con el CUI {$cui}.",
            ];
        }

        $obrasNormalizadas = [];
        foreach ($rawResult as $item) {
            if (!is_array($item)) {
                continue;
            }

            $codigoObra = $item['Codigo'] ?? $item['codigoObra'] ?? null;
            $imagenHash = $item['Imagen'] ?? null;
            $imagenUrl = ($imagenHash && is_string($imagenHash) && trim($imagenHash) !== '')
                ? "{$this->baseUrl}/Archivo/ShowFile?filename=" . urlencode($imagenHash) . '&contentType=image/jpg'
                : null;

            $obrasNormalizadas[] = [
                'codigo_infobras' => $codigoObra,
                'cui' => (string) ($item['CUI'] ?? $item['codUniqInv'] ?? $cui),
                'snip' => $item['SNIP'] ?? $item['codSnip'] ?? null,
                'nombre_obra' => trim((string) ($item['NombreObra'] ?? $item['nombrObra'] ?? 'Sin nombre')),
                'estado' => trim((string) ($item['Estado'] ?? $item['estObra'] ?? 'No especificado')),
                'ubicacion' => trim((string) ($item['Ubicacion'] ?? $this->construirUbicacion($item))),
                'entidad' => $item['EntidadNombre'] ?? $item['nombreEntidad'] ?? null,
                'modalidad' => $item['ModalidadEjecucion'] ?? $item['nombrModalidad'] ?? null,
                'monto' => $item['Monto'] ?? $item['montoObraSoles'] ?? null,
                'avance_fisico' => $item['AvanceFisico'] ?? $item['realAvanceFisico'] ?? null,
                'contratista' => $item['Contratista'] ?? $item['nombreEjecutor'] ?? null,
                'imagen_url' => $imagenUrl,
                'url_ficha_sumario' => $codigoObra ? "{$this->baseUrl}/Mapa/Sumario?ObraId={$codigoObra}" : null,
                'raw' => $item,
            ];
        }

        $totalRegistros = count($obrasNormalizadas);
        $this->logInfo("CUI {$cui} consultado con éxito: {$totalRegistros} obras encontradas ({$duracionMs}ms).");

        return [
            'cui' => $cui,
            'status' => 'success',
            'http_code' => 200,
            'total' => $totalRegistros,
            'data' => $obrasNormalizadas,
            'message' => "Se encontraron {$totalRegistros} obras asociadas al CUI {$cui}.",
        ];
    }

    /**
     * Aplica pausa (rate limiting) con jitter aleatorio para prevenir bloqueos por WAF.
     */
    protected function aplicarRateLimiting(): void
    {
        $min = (int) ($this->delayMin * 1_000_000);
        $max = (int) ($this->delayMax * 1_000_000);

        if ($max > $min) {
            $pausaMicrosegundos = random_int($min, $max);
        } else {
            $pausaMicrosegundos = $min;
        }

        if ($pausaMicrosegundos > 0) {
            usleep($pausaMicrosegundos);
        }
    }

    /**
     * Construye un texto de ubicación amigable a partir de los campos departamentales si vienen separados.
     *
     * @param array<string, mixed> $item
     */
    protected function construirUbicacion(array $item): string
    {
        $partes = array_filter([
            $item['nombrDistrito'] ?? $item['Distrito'] ?? null,
            $item['nombrProvincia'] ?? $item['Provincia'] ?? null,
            $item['nombrDepartamento'] ?? $item['Departamento'] ?? null,
        ]);

        return implode(', ', $partes);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers para registro de Logs (compatibles con Laravel o entornos puros)
    |--------------------------------------------------------------------------
    */

    protected function logInfo(string $mensaje, array $contexto = []): void
    {
        if (class_exists(Log::class)) {
            Log::info("[InfobrasScraper] {$mensaje}", $contexto);
        }
    }

    protected function logWarning(string $mensaje, array $contexto = []): void
    {
        if (class_exists(Log::class)) {
            Log::warning("[InfobrasScraper] {$mensaje}", $contexto);
        }
    }

    protected function logError(string $mensaje, array $contexto = []): void
    {
        if (class_exists(Log::class)) {
            Log::error("[InfobrasScraper] {$mensaje}", $contexto);
        }
    }
}
