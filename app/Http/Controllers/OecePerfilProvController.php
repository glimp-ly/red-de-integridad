<?php

namespace App\Http\Controllers;

use App\Services\OecePerfilProvService;
use Illuminate\Http\Request;

class OecePerfilProvController extends Controller
{
    protected OecePerfilProvService $service;

    public function __construct(OecePerfilProvService $service)
    {
        $this->service = $service;
    }

    /**
     * Consulta un proveedor de OECE por CUI/identificador.
     * GET /oece/proveedor/{cui}
     */
    public function show(Request $request, string $cui)
    {
        $cui = trim($cui);
        if (! $this->isValidIdentifier($cui)) {
            return response()->json([
                'success' => false,
                'message' => 'Identificador inválido. Use entre 3 y 30 caracteres alfanuméricos o guiones.',
            ], 422);
        }

        $result = $this->service->consultarPorCui($cui, $request->boolean('refresh'));

        if (!$result['success']) {
            return response()->json($result, 404);
        }

        return response()->json($result, 200);
    }

    /**
     * Muestra la página de consulta manual.
     */
    public function form(Request $request)
    {
        $raw = $request->query('cui', '');
        $cui = is_string($raw) ? trim($raw) : '';
        $data = null;
        $error = null;
        $message = null;

        if ($cui !== '') {
            if (! $this->isValidIdentifier($cui)) {
                $error = 'Identificador inválido. Use entre 3 y 30 caracteres alfanuméricos o guiones.';
            } else {
                $result = $this->service->consultarPorCui($cui, $request->boolean('refresh'));
                if ($result['success']) {
                    $data = $result['data'];
                    $message = $result['message'];
                } else {
                    $error = $result['message'];
                }
            }
        }

        return view('oece.proveedor', [
            'cui' => $cui,
            'data' => $data,
            'error' => $error,
            'message' => $message,
        ]);
    }

    /**
     * Permite consultar por query param: GET /oece/proveedor?cui=...
     */
    public function consultar(Request $request)
    {
        $raw = $request->query('cui', '');
        $cui = is_string($raw) ? trim($raw) : '';
        if (! $this->isValidIdentifier($cui)) {
            return response()->json([
                'success' => false,
                'message' => 'Identificador inválido. Use entre 3 y 30 caracteres alfanuméricos o guiones.',
            ], 422);
        }

        $result = $this->service->consultarPorCui($cui, $request->boolean('refresh'));

        if (!$result['success']) {
            return response()->json($result, 404);
        }

        return response()->json($result, 200);
    }

    private function isValidIdentifier(string $value): bool
    {
        return preg_match('/^[A-Za-z0-9\-]{3,30}$/', $value) === 1;
    }
}