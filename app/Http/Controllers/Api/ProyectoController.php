<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Proyectos\ProyectoConsulta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProyectoController extends Controller
{
    public function show(string $cui, Request $request, ProyectoConsulta $consulta): JsonResponse
    {
        $opciones = $this->validarEntrada($cui, $request);

        return response()->json($consulta->consultar($cui, $opciones));
    }

    public function presupuesto(string $cui, Request $request, ProyectoConsulta $consulta): JsonResponse
    {
        $opciones = $this->validarEntrada($cui, $request);

        return response()->json($consulta->consultarPresupuesto($cui, $opciones));
    }

    private function validarEntrada(string $cui, Request $request): array
    {
        $maxYear = (int) now()->format('Y') + 1;

        $rawRefresh = $request->query('refresh');

        $validated = Validator::make(
            [
                'cui' => $cui,
                'year' => $request->query('year'),
                'source' => $request->query('source', 'auto'),
                'refresh' => ($rawRefresh === null || $rawRefresh === '') ? '0' : strtolower((string) $rawRefresh),
            ],
            [
                'cui' => ['required', 'regex:/^[1-9][0-9]{6}$/D'],
                'year' => ['nullable', 'integer', 'min:1999', "max:{$maxYear}"],
                'source' => ['required', 'in:auto,consulta_amigable,mef'],
                'refresh' => ['in:0,1,true,false'],
            ],
            [
                'cui.regex' => 'Ingresa un CUI de 7 dígitos, sin espacios ni letras.',
            ]
        )->validate();

        return [
            'year' => isset($validated['year']) ? (int) $validated['year'] : null,
            'source' => (string) $validated['source'],
            'refresh' => $request->boolean('refresh'),
        ];
    }
}
