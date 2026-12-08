<?php

namespace App\Services\Proyectos;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DatosLocales
{
    public function respaldo(string $cui, string $fuente): ?array
    {
        $saved = DB::table('proyecto_respaldos')
            ->where('cui', $cui)
            ->where('fuente', $fuente)
            ->first();

        if ($saved === null) {
            return null;
        }

        $result = json_decode($saved->contenido, true, flags: JSON_THROW_ON_ERROR);
        $result['modo_origen'] = 'respaldo_local';
        $result['obtenido_en'] = Carbon::parse($saved->obtenido_en)->toIso8601String();
        $result['mensaje'] = trim(($result['mensaje'] ?? '').' Respuesta guardada de la fecha indicada.');

        return $result;
    }

    public function guardar(string $cui, string $fuente, array $result): void
    {
        $this->guardarLote($cui, [$fuente => $result]);
    }

    /**
     * Persiste en una única operación SQL todas las fuentes válidas de la consulta.
     *
     * @param array<string,array> $fuentesPorKey
     */
    public function guardarLote(string $cui, array $fuentesPorKey): void
    {
        $ahora = now()->toDateTimeString();
        $rows = [];

        foreach ($fuentesPorKey as $fuente => $result) {
            if (! is_array($result) || ! in_array($result['estado'] ?? null, ['ok', 'sin_resultados', 'por_verificar'], true)) {
                continue;
            }

            $rows[] = [
                'cui' => $cui,
                'fuente' => (string) $fuente,
                'contenido' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'obtenido_en' => $ahora,
            ];
        }

        if ($rows === []) {
            return;
        }

        DB::table('proyecto_respaldos')->upsert(
            $rows,
            ['cui', 'fuente'],
            ['contenido', 'obtenido_en'],
        );
    }
}
