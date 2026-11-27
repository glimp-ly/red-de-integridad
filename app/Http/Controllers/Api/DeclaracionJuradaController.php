<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeclaracionJuradaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'entidad' => ['sometimes', 'string', Rule::in(config('declaraciones.entidades'))],
            'anio' => ['sometimes', 'integer', 'between:2018,2100'],
            'pagina' => ['sometimes', 'integer', 'min:1', 'max:5000'],
            'q' => ['sometimes', 'string', 'max:120'],
        ]);

        $entidad = $validated['entidad'] ?? config('declaraciones.entidades')[0];
        $anio = isset($validated['anio']) ? (int) $validated['anio'] : null;

        $query = DB::table('declaraciones_juradas')->where('entidad', $entidad);

        if ($anio !== null) {
            $query->where('fecha_presentacion', '>=', sprintf('%04d-01-01', $anio))
                ->where('fecha_presentacion', '<', sprintf('%04d-01-01', $anio + 1));
        }

        $terminos = array_slice(
            preg_split('/\s+/u', $validated['q'] ?? '', -1, PREG_SPLIT_NO_EMPTY) ?: [],
            0,
            8
        );
        foreach ($terminos as $termino) {
            $patron = '%'.strtr($termino, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(function ($busqueda) use ($patron) {
                foreach (['nombres', 'apellido_paterno', 'apellido_materno', 'cargo', 'codigo_ddjj'] as $columna) {
                    $busqueda->orWhereRaw("{$columna} LIKE ? ESCAPE '!'", [$patron]);
                }
            });
        }

        $resultados = $query->orderByDesc('fecha_presentacion')
            ->orderBy('codigo_ddjj')
            ->paginate(20, [
                'codigo_ddjj', 'apellido_paterno', 'apellido_materno', 'nombres',
                'entidad', 'cargo', 'fecha_presentacion', 'fecha_inicio_cargo',
                'fecha_cese_cargo', 'fuente_actualizada_al',
            ], 'pagina', $validated['pagina'] ?? 1);

        return response()->json([
            'entidad' => $entidad,
            'anio_presentacion' => $anio,
            'fuente' => [
                'organismo' => 'Contraloría General de la República del Perú',
                'catalogo' => config('declaraciones.catalogo'),
                'csv' => config('declaraciones.csv'),
                'actualizado_al' => DB::table('declaraciones_juradas')->max('fuente_actualizada_al'),
            ],
            'datos' => $resultados->items(),
            'paginacion' => [
                'pagina' => $resultados->currentPage(),
                'por_pagina' => $resultados->perPage(),
                'total' => $resultados->total(),
                'ultima_pagina' => $resultados->lastPage(),
            ],
        ]);
    }
}
