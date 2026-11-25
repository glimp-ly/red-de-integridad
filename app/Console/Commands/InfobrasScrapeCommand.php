<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\InfobrasScraperService;
use Illuminate\Console\Command;

/**
 * Comando Artisan para ejecutar el scraper de INFOBRAS por CLI.
 * Soporta CUI individual, lista separada por comas o lectura desde archivo masivo.
 */
class InfobrasScrapeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'infobras:scrape
                            {cui? : Código Único de Inversión (CUI) o lista separada por comas}
                            {--file= : Ruta a un archivo de texto con un CUI por línea}
                            {--output= : Ruta para guardar los resultados en JSON}
                            {--delay= : Segundos de espera entre peticiones (ej: 2.5)}
                            {--method= : Método HTTP (POST o GET)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Extrae información de obras públicas desde INFOBRAS buscando por CUI';

    /**
     * Execute the console command.
     */
    public function handle(InfobrasScraperService $scraper): int
    {
        $cuiArg = $this->argument('cui');
        $archivo = $this->option('file');
        $outputFile = $this->option('output');
        $delay = $this->option('delay');
        $method = $this->option('method');

        $opciones = [];
        if ($delay !== null) {
            $delayFloat = (float) $delay;
            $opciones['delay_min'] = $delayFloat;
            $opciones['delay_max'] = $delayFloat + 1.0;
        }
        if ($method !== null) {
            $opciones['method'] = strtoupper((string) $method);
        }

        $cuis = [];

        if ($archivo) {
            if (!file_exists($archivo) || !is_readable($archivo)) {
                $this->error("El archivo especificado no existe o no se puede leer: {$archivo}");
                return self::FAILURE;
            }
            $lineas = file($archivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lineas !== false) {
                foreach ($lineas as $l) {
                    $limpio = trim($l);
                    if ($limpio !== '' && ctype_digit($limpio)) {
                        $cuis[] = $limpio;
                    }
                }
            }
        } elseif ($cuiArg) {
            $partes = explode(',', (string) $cuiArg);
            foreach ($partes as $p) {
                $limpio = trim($p);
                if ($limpio !== '') {
                    $cuis[] = $limpio;
                }
            }
        } else {
            $cuiPrompt = $this->ask('Ingrese el CUI a consultar');
            if ($cuiPrompt) {
                $cuis[] = trim($cuiPrompt);
            }
        }

        if (empty($cuis)) {
            $this->warn('No se especificaron CUIs válidos para consultar.');
            return self::FAILURE;
        }

        $totalCuis = count($cuis);
        $this->info("Iniciando scraper de INFOBRAS para {$totalCuis} CUI(s)...");

        $resultados = [];
        $bar = $this->output->createProgressBar($totalCuis);
        $bar->start();

        // Si son más de 500 CUIs usamos el generador con recolección de memoria
        if ($totalCuis > 500) {
            foreach ($scraper->streamConsultar($cuis, $opciones) as $res) {
                $resultados[] = $res;
                $bar->advance();
            }
        } else {
            foreach ($cuis as $index => $cui) {
                $res = $scraper->consultarPorCui($cui, $opciones);
                $resultados[] = $res;
                $bar->advance();

                if ($index < $totalCuis - 1) {
                    $minPausa = (int) (($opciones['delay_min'] ?? 2.0) * 1_000_000);
                    usleep($minPausa);
                }
            }
        }

        $bar->finish();
        $this->newLine(2);

        // Resumen
        $exitosos = count(array_filter($resultados, fn($r) => $r['status'] === 'success'));
        $noEncontrados = count(array_filter($resultados, fn($r) => $r['status'] === 'not_found'));
        $errores = count(array_filter($resultados, fn($r) => in_array($r['status'], ['error', 'blocked', 'timeout'], true)));

        $this->table(
            ['Métrica', 'Total'],
            [
                ['CUIs Procesados', $totalCuis],
                ['Con Obras Encontradas', $exitosos],
                ['Sin Obras (No Encontrado)', $noEncontrados],
                ['Fallidos / Bloqueados / Timeouts', $errores],
            ]
        );

        // Si es 1 solo CUI, mostrar detalle en consola
        if ($totalCuis === 1 && !empty($resultados[0]['data'])) {
            $this->info("--- Detalle de Obras para CUI {$resultados[0]['cui']} ---");
            foreach ($resultados[0]['data'] as $obra) {
                $this->line("<comment>• Código Infobras:</comment> {$obra['codigo_infobras']}");
                $this->line("  <info>Nombre:</info> {$obra['nombre_obra']}");
                $this->line("  <info>Estado:</info> {$obra['estado']}");
                $this->line("  <info>Ubicación:</info> {$obra['ubicacion']}");
                $this->line("  <info>Ficha:</info> {$obra['url_ficha_sumario']}");
                $this->line('');
            }
        }

        // Guardar archivo si se solicitó
        if ($outputFile) {
            file_put_contents($outputFile, json_encode($resultados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->info("Resultados exportados exitosamente a: {$outputFile}");
        }

        return self::SUCCESS;
    }
}
