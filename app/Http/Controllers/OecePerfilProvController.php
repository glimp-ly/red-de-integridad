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
        $result = $this->service->consultarPorCui($cui);

        if (!$result['success']) {
            return response()->json($result, 404);
        }

        return response()->json($result, 200);
    }

    /**
     * Permite consultar por query param: GET /oece/proveedor?cui=...
     */
    /**
     * Muestra la página de consulta manual.
     */
    public function form(Request $request)
    {
        $cui = trim((string) $request->query('cui', ''));
        $data = null;
        $error = null;
        $message = null;

        if ($cui !== '') {
            $result = $this->service->consultarPorCui($cui);
            if ($result['success']) {
                $data = $result['data'];
                $message = $result['message'];
            } else {
                $error = $result['message'];
            }
        }

        return view('oece.proveedor', [
            'cui' => $cui,
            'data' => $data,
            'error' => $error,
            'message' => $message,
        ]);
    }

    public function consultar(Request $request)
    {
        $cui = (string) $request->query('cui', '');
        $result = $this->service->consultarPorCui($cui);

        if (!$result['success']) {
            return response()->json($result, 422);
        }

        return response()->json($result, 200);
    }
}