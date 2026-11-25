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
        if (! in_array($result['estado'] ?? null, ['ok', 'sin_resultados', 'por_verificar'], true)) {
            return;
        }

        DB::table('proyecto_respaldos')->updateOrInsert(
            ['cui' => $cui, 'fuente' => $fuente],
            [
                'contenido' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'obtenido_en' => now()->toDateTimeString(),
            ],
        );
    }
}
