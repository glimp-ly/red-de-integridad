<?php

namespace App\Services\Proyectos;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ConsultaAmigableService
{
    public function __construct(private PortalClient $client) {}

    public function consultar(string $cui, int $year): array
    {
        $navResult = $this->consultarNavegar7($cui, $year);

        if ($navResult['totales'] !== []) {
            return $navResult;
        }

        if ($navResult['error'] !== null) {
            throw $navResult['error'];
        }

        return $this->consultarFallbackBuscar1($cui, $year, $navResult['consulta_url']);
    }

    public function consultarFallbackBuscar1(string $cui, int $year, ?string $defaultConsultaUrl = null): array
    {
        $base = rtrim((string) config('proyectos.consulta_amigable_url'), '/');

        try {
            $buscarResult = $this->consultarBuscar1($base, $cui, $year);
            if ($buscarResult['totales'] !== []) {
                return $buscarResult;
            }
        } catch (Throwable $e) {
            report($e);
        }

        return [
            'cui' => $cui,
            'anio_fiscal' => $year,
            'consulta_url' => $defaultConsultaUrl ?? "{$base}/Navegador/Navegar_7.aspx?y={$year}&0=&" . ($year >= 2012 ? '31' : '11') . "={$cui}&8=",
            'metodo' => 'navegar_7',
            'totales' => [],
            'cadenas_funcionales' => $this->emptyChains(),
        ];
    }

    /**
     * Construye las 5 URLs de dimensiones funcionales de Navegar_7.aspx para ejecutarlas en pool paralelo.
     *
     * @return array<string, string>
     */
    public function buildNavegar7Urls(string $cui, int $year): array
    {
        $base = rtrim((string) config('proyectos.consulta_amigable_url'), '/');
        $isModern = $year >= 2012;
        $projKey = $isModern ? '31' : '11';
        $dims = [
            'fun' => '8',
            'niv' => '1',
            'div' => $isModern ? '33' : '9',
            'grp' => $isModern ? '34' : '10',
            'act' => $isModern ? '32' : '12',
        ];

        $urls = [];
        foreach ($dims as $key => $param) {
            $urls[$key] = "{$base}/Navegador/Navegar_7.aspx?y={$year}&0=&{$projKey}={$cui}&{$param}=";
        }

        return $urls;
    }

    /**
     * @param  array<string, string>  $urls
     * @param  array<string, mixed>  $responses
     */
    public function parseNavegar7Responses(string $cui, int $year, array $urls, array $responses): array
    {
        $parsed = ['fun' => [], 'niv' => [], 'div' => [], 'grp' => [], 'act' => []];
        $firstError = null;
        $anySuccess = false;

        foreach (array_keys($urls) as $key) {
            $outcome = $responses[$key] ?? null;
            if ($outcome instanceof Throwable) {
                $firstError ??= new RuntimeException('No se pudo conectar con Consulta Amigable: '.$outcome->getMessage(), 504, $outcome);

                continue;
            }

            try {
                $html = $this->client->html($outcome);
                $anySuccess = true;
                $parsed[$key] = $this->parseNavegar7Table($html);
            } catch (Throwable $e) {
                $firstError ??= $e;
            }
        }

        if (! $anySuccess && $firstError !== null) {
            return [
                'consulta_url' => $urls['fun'],
                'totales' => [],
                'cadenas_funcionales' => $this->emptyChains(),
                'error' => $firstError,
            ];
        }

        $aggregateSource = $parsed['niv'] !== []
            ? $parsed['niv']
            : ($parsed['fun'] !== []
                ? $parsed['fun']
                : ($parsed['div'] !== []
                    ? $parsed['div']
                    : ($parsed['grp'] !== [] ? $parsed['grp'] : $parsed['act'])));

        return [
            'cui' => $cui,
            'anio_fiscal' => $year,
            'consulta_url' => $urls['fun'],
            'metodo' => 'navegar_7',
            'totales' => $this->aggregateRows($aggregateSource),
            'cadenas_funcionales' => [
                'niveles' => $parsed['niv'],
                'funciones' => $parsed['fun'],
                'divisiones' => $parsed['div'],
                'grupos' => $parsed['grp'],
                'actividades' => $parsed['act'],
            ],
            'error' => null,
        ];
    }

    public static function sanitizeAmount(mixed $raw): ?float
    {
        if ($raw === null || is_bool($raw)) {
            return null;
        }
        if (is_int($raw) || is_float($raw)) {
            return is_finite((float) $raw) ? (float) $raw : null;
        }

        $text = str_ireplace('&nbsp;', '', (string) $raw);
        $text = str_replace(["\u{00a0}", ' ', '%', 'S/', 's/'], '', trim($text));
        if ($text === '' || $text === '-' || $text === '--') {
            return null;
        }

        $hasComma = str_contains($text, ',');
        $hasDot = str_contains($text, '.');
        if ($hasComma && $hasDot) {
            if (strrpos($text, ',') > strrpos($text, '.')) {
                $text = str_replace('.', '', $text);
                $text = str_replace(',', '.', $text);
            } else {
                $text = str_replace(',', '', $text);
            }
        } elseif ($hasComma) {
            if (preg_match('/^-?\d+,\d{1,2}$/', $text) === 1) {
                $text = str_replace(',', '.', $text);
            } else {
                $text = str_replace(',', '', $text);
            }
        }

        return is_numeric($text) && is_finite((float) $text) ? (float) $text : null;
    }

    private function consultarNavegar7(string $cui, int $year): array
    {
        $urls = $this->buildNavegar7Urls($cui, $year);
        $caTimeout = (int) config('proyectos.consulta_amigable_timeout', 35);

        $responses = Http::pool(function (Pool $pool) use ($urls, $caTimeout) {
            $requests = [];
            foreach ($urls as $key => $url) {
                $requests[] = $this->client
                    ->configurePoolRequest($pool->as($key), false, [], $caTimeout)
                    ->get($url);
            }

            return $requests;
        });

        return $this->parseNavegar7Responses($cui, $year, $urls, $responses);
    }

    private function consultarBuscar1(string $base, string $cui, int $year): array
    {
        $jar = new CookieJar;
        $buscadorUrl = "{$base}/Buscador/Buscar_1.aspx?y={$year}";
        $initialHtml = $this->client->html(
            $this->client->request(false, ['cookies' => $jar])->get($buscadorUrl)
        );
        $state = $this->extractWebFormFields($initialHtml);
        if (! str_contains($initialHtml, 'ctl00$CPH1$cblCadFun$3') && isset($state['__VIEWSTATE'])) {
            $postbackHtml = $this->client->html(
                $this->client->request(false, ['cookies' => $jar])->asForm()->post($buscadorUrl, array_merge($state, [
                    '__EVENTTARGET' => 'ctl00$CPH1$rblMenu$2',
                    '__EVENTARGUMENT' => '',
                    'ctl00$CPH1$DrpYear' => (string) $year,
                    'ctl00$CPH1$rblMenu' => 'CadFun',
                ]))
            );
            $state = $this->extractWebFormFields($postbackHtml);
        }

        if (! isset($state['__VIEWSTATE'])) {
            return [
                'cui' => $cui,
                'anio_fiscal' => $year,
                'consulta_url' => $buscadorUrl,
                'metodo' => 'buscar_1',
                'totales' => [],
                'cadenas_funcionales' => $this->emptyChains(),
            ];
        }

        $searchHtml = $this->client->html(
            $this->client->request(false, ['cookies' => $jar])->asForm()->post($buscadorUrl, array_merge($state, [
                '__EVENTTARGET' => '',
                '__EVENTARGUMENT' => '',
                'ctl00$CPH1$txtBuscar' => $cui,
                'ctl00$CPH1$DrpYear' => (string) $year,
                'ctl00$CPH1$rblMenu' => 'CadFun',
                'ctl00$CPH1$cblCadFun$3' => 'Actividad/Proyecto',
                'ctl00$CPH1$btnBuscar' => 'Buscar',
            ]))
        );

        preg_match_all('/\b(\d{2})\.(\d{3})\.(\d{4})\b/', $searchHtml, $matches, PREG_SET_ORDER);
        $isModern = $year >= 2012;
        $chainUrls = [];
        foreach ($matches as $m) {
            $chain = "{$m[1]}.{$m[2]}.{$m[3]}";
            if (isset($chainUrls[$chain])) {
                continue;
            }

            $chainUrls[$chain] = $isModern
                ? "{$base}/Navegador/Default.aspx?y={$year}&8={$m[1]}&33={$m[2]}&34={$m[3]}&31={$cui}"
                : "{$base}/Navegador/Default.aspx?y={$year}&8={$m[1]}&9={$m[2]}&10={$m[3]}&11={$cui}";

            if (count($chainUrls) >= 10) {
                break;
            }
        }

        $rows = [];
        if ($chainUrls !== []) {
            $defResponses = Http::pool(function (Pool $pool) use ($chainUrls, $jar) {
                $requests = [];
                foreach ($chainUrls as $chain => $defUrl) {
                    $requests[] = $this->client
                        ->configurePoolRequest($pool->as($chain), false, ['cookies' => $jar])
                        ->get($defUrl);
                }

                return $requests;
            });

            foreach (array_keys($chainUrls) as $chain) {
                $defHtml = $this->client->html($defResponses[$chain] ?? null);
                foreach ($this->parseDefaultTable($defHtml, $chain) as $row) {
                    $rows[] = $row;
                }
            }
        }

        return [
            'cui' => $cui,
            'anio_fiscal' => $year,
            'consulta_url' => $buscadorUrl,
            'metodo' => 'buscar_1',
            'totales' => $this->aggregateRows($rows),
            'cadenas_funcionales' => [
                'niveles' => [],
                'funciones' => [],
                'divisiones' => [],
                'grupos' => [],
                'actividades' => $rows,
            ],
        ];
    }

    private function parseNavegar7Table(string $html): array
    {
        $xpath = $this->domXPath($html);
        $trs = $xpath->query('//table[contains(@class, "Data")]//tr');
        if ($trs === false) {
            return [];
        }

        $rows = [];
        foreach ($trs as $tr) {
            $tds = $xpath->query('./td', $tr);
            if ($tds === false || $tds->length < 9) {
                continue;
            }

            $radios = $xpath->query('.//input[@name="grp1"]', $tr);
            $hasRadio = $radios !== false && $radios->length > 0;
            $labelIdx = ($hasRadio || $tds->length >= 10) ? 1 : 0;
            $numIdx = $labelIdx + 1;

            $rawLabel = $this->cleanText($tds->item($labelIdx)?->textContent ?? '');
            $radioVal = $hasRadio ? trim((string) ($radios->item(0) instanceof DOMElement ? $radios->item(0)->getAttribute('value') : '')) : '';

            $codigo = '';
            if ($radioVal !== '' && str_contains($radioVal, '/')) {
                $codigo = trim(explode('/', $radioVal, 2)[0]);
            } elseif (preg_match('/^([0-9A-Za-z]+)\s*:/', $rawLabel, $cm) === 1) {
                $codigo = $cm[1];
            }

            $descripcion = trim((string) preg_replace('/^[0-9A-Za-z]+\s*:\s*/', '', $rawLabel));

            $vals = [];
            for ($i = 0; $i < 8; $i++) {
                $vals[$i] = self::sanitizeAmount($tds->item($numIdx + $i)?->textContent);
            }

            if ($vals[0] === null && $vals[1] === null && $vals[5] === null) {
                continue;
            }

            $rows[] = [
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'pia' => $vals[0],
                'pim' => $vals[1],
                'certificacion' => $vals[2],
                'compromiso_anual' => $vals[3],
                'compromiso_mensual' => $vals[4],
                'devengado' => $vals[5],
                'girado' => $vals[6],
                'avance_pct' => $vals[7],
            ];
        }

        return $rows;
    }

    private function parseDefaultTable(string $html, string $chain): array
    {
        $xpath = $this->domXPath($html);
        $trs = $xpath->query('//table//tr');
        if ($trs === false) {
            return [];
        }

        $rows = [];
        foreach ($trs as $tr) {
            $rowText = $this->cleanText($tr->textContent ?? '');
            if (stripos($rowText, 'COMPROMISO') !== false && stripos($rowText, 'DEVENGADO') !== false) {
                continue;
            }
            $tds = $xpath->query('./td', $tr);
            if ($tds === false || $tds->length < 8) {
                continue;
            }
            $offset = $tds->length - 7;
            $label = $this->cleanText($tds->item(max(0, $offset - 1))?->textContent ?? '');
            $nums = [];
            $valid = true;
            for ($i = 0; $i < 7; $i++) {
                $num = self::sanitizeAmount($tds->item($offset + $i)?->textContent);
                if ($num === null) {
                    $valid = false;
                    break;
                }
                $nums[] = $num;
            }
            if (! $valid) {
                continue;
            }

            $rows[] = [
                'codigo' => $chain,
                'descripcion' => $label,
                'pia' => $nums[0],
                'pim' => $nums[1],
                'certificacion' => $nums[2],
                'compromiso_anual' => $nums[3],
                'compromiso_mensual' => null,
                'devengado' => $nums[4],
                'girado' => $nums[5],
                'avance_pct' => $nums[6],
            ];
        }

        return $rows;
    }

    private function aggregateRows(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $fields = [
            'pia',
            'pim',
            'certificacion',
            'compromiso_anual',
            'compromiso_mensual',
            'devengado',
            'girado',
        ];
        $totales = [];
        foreach ($fields as $field) {
            $present = array_values(array_filter(array_column($rows, $field), static fn ($v) => $v !== null));
            $totales[$field] = $present === [] ? null : round(array_sum($present), 2);
        }

        $pim = $totales['pim'] ?? null;
        $dev = $totales['devengado'] ?? null;
        if ($pim !== null && $pim > 0 && $dev !== null) {
            $totales['avance_pct'] = round(($dev / $pim) * 100, 1);
        } else {
            $avances = array_values(array_filter(array_column($rows, 'avance_pct'), static fn ($v) => $v !== null));
            $totales['avance_pct'] = $avances[0] ?? 0.0;
        }

        return $totales;
    }

    private function extractWebFormFields(string $html): array
    {
        $xpath = $this->domXPath($html);
        $fields = [];
        foreach (['__VIEWSTATE', '__VIEWSTATEGENERATOR', '__EVENTVALIDATION'] as $name) {
            $node = $xpath->query("//input[@name=\"{$name}\"]")?->item(0);
            if ($node instanceof DOMElement) {
                $fields[$name] = $node->getAttribute('value');
            }
        }

        return $fields;
    }

    private function domXPath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $encoded = mb_encode_numericentity($html, [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">'.$encoded, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return new DOMXPath($dom);
    }

    private function cleanText(string $text): string
    {
        $text = str_replace("\u{00a0}", ' ', $text);

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private function emptyChains(): array
    {
        return [
            'niveles' => [],
            'funciones' => [],
            'divisiones' => [],
            'grupos' => [],
            'actividades' => [],
        ];
    }
}
