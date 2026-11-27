<?php

namespace App\Console\Commands;

use DateTimeImmutable;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ImportarDeclaraciones extends Command
{
    protected $signature = 'declaraciones:importar {archivo? : CSV oficial descargado del catálogo}';

    protected $description = 'Importa las declaraciones de las entidades de Lambayeque verificadas en el CSV de Contraloría';

    private const COLUMNAS = [
        'CODIGO_DDJJ', 'TIPO_DOCUMENTO_FUNCIONARIO', 'APELLIDO_PATERNO',
        'APELLIDO_MATERNO', 'NOMBRES', 'ENTIDAD', 'CARGO',
        'FECHA_ELABORACION_DDJJ', 'FECHA_PRESENTACION_DDJJ',
        'FECHA_INICIO_CARGO', 'FECHA_CESE_CARGO',
    ];

    public function handle(): int
    {
        $archivo = $this->argument('archivo');
        $temporal = null;

        try {
            if ($archivo === null) {
                $temporal = tempnam(sys_get_temp_dir(), 'ddjj_');
                if ($temporal === false) {
                    throw new RuntimeException('No se pudo crear el archivo temporal.');
                }

                $this->info('Descargando el CSV oficial (aproximadamente 285 MB)...');
                $respuesta = Http::timeout(600)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; RedIntegridadLambayeque/1.0)'])
                    ->withOptions(['sink' => $temporal])
                    ->get(config('declaraciones.csv'));
                if (! $respuesta->successful()) {
                    throw new RuntimeException('La descarga oficial respondió HTTP '.$respuesta->status().'.');
                }
                $archivo = $temporal;
            }

            if (! is_file($archivo) || ! is_readable($archivo)) {
                throw new RuntimeException('No se puede leer el archivo CSV indicado.');
            }

            [$declaraciones, $leidas, $invalidas] = $this->leerCsv($archivo);
            if ($declaraciones === []) {
                throw new RuntimeException('El CSV no contiene declaraciones válidas de las entidades configuradas. Se conservan los datos anteriores.');
            }

            DB::transaction(function () use ($declaraciones): void {
                DB::table('declaraciones_juradas')->delete();
                foreach (array_chunk(array_values($declaraciones), 50) as $lote) {
                    DB::table('declaraciones_juradas')->insert($lote);
                }
            });

            $this->info(sprintf('Importadas %d declaraciones. Filas leídas: %d. Filas inválidas: %d.', count($declaraciones), $leidas, $invalidas));

            return self::SUCCESS;
        } catch (ConnectionException $e) {
            $this->error('No se pudo descargar el CSV oficial. Descárgalo desde el catálogo y vuelve a ejecutar el comando indicando la ruta del archivo.');

            return self::FAILURE;
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            if ($temporal !== null && is_file($temporal)) {
                unlink($temporal);
            }
        }
    }

    private function leerCsv(string $archivo): array
    {
        $csv = fopen($archivo, 'rb');
        if ($csv === false) {
            throw new RuntimeException('No se pudo abrir el CSV.');
        }

        try {
            $cabecera = fgetcsv($csv, 0, ',', '"', '');
            if (! is_array($cabecera)) {
                throw new RuntimeException('El CSV está vacío.');
            }
            $cabecera[0] = ltrim($cabecera[0], "\xEF\xBB\xBF");
            if ($cabecera !== self::COLUMNAS) {
                throw new RuntimeException('Las columnas del CSV no coinciden con el archivo oficial verificado. Se conservan los datos anteriores.');
            }

            $permitidas = array_fill_keys(config('declaraciones.entidades'), true);
            $datos = [];
            $leidas = 0;
            $invalidas = 0;

            while (($fila = fgetcsv($csv, 0, ',', '"', '')) !== false) {
                $leidas++;
                if (count($fila) !== count(self::COLUMNAS)) {
                    $invalidas++;

                    continue;
                }

                $fila = array_map('trim', $fila);
                if (! isset($permitidas[$fila[5]])) {
                    continue;
                }

                try {
                    if (! preg_match('/^\d+$/D', $fila[0]) || $fila[2] === '' || $fila[4] === '' || $fila[6] === '') {
                        throw new RuntimeException('Datos obligatorios inválidos.');
                    }

                    $datos[$fila[0]] = [
                        'codigo_ddjj' => $fila[0],
                        'apellido_paterno' => $fila[2],
                        'apellido_materno' => $fila[3] ?: null,
                        'nombres' => $fila[4],
                        'entidad' => $fila[5],
                        'cargo' => $fila[6],
                        'fecha_elaboracion' => $this->fecha($fila[7]),
                        'fecha_presentacion' => $this->fecha($fila[8], true),
                        'fecha_inicio_cargo' => $this->fecha($fila[9]),
                        'fecha_cese_cargo' => $this->fecha($fila[10]),
                        'fuente_actualizada_al' => config('declaraciones.actualizado_al'),
                    ];
                } catch (RuntimeException $e) {
                    $invalidas++;
                }
            }

            if (! feof($csv)) {
                throw new RuntimeException('La lectura del CSV se interrumpió. Se conservan los datos anteriores.');
            }

            return [$datos, $leidas, $invalidas];
        } finally {
            fclose($csv);
        }
    }

    private function fecha(string $valor, bool $obligatoria = false): ?string
    {
        if ($valor === '') {
            if ($obligatoria) {
                throw new RuntimeException('Falta la fecha de presentación.');
            }

            return null;
        }

        $fecha = DateTimeImmutable::createFromFormat('!d/m/y', $valor);
        if ($fecha === false || $fecha->format('d/m/y') !== $valor) {
            throw new RuntimeException('Fecha inválida.');
        }

        return $fecha->format('Y-m-d');
    }
}
