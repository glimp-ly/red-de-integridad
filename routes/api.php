<?php

declare(strict_types=1);

use App\Http\Controllers\Api\InfobrasApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - INFOBRAS y Servicios de Datos
|--------------------------------------------------------------------------
|
| Rutas consumidas por la aplicación web (Observatorio, buscador público,
| panel administrativo o integraciones externas).
|
*/

Route::prefix('infobras')->name('api.infobras.')->group(function () {
    // Consulta individual por CUI vía GET: /api/infobras/cui/{cui}
    Route::get('/cui/{cui}', [InfobrasApiController::class, 'consultar'])->name('cui');

    // Consulta individual vía POST: /api/infobras/consultar {"cui": "2314930"}
    Route::post('/consultar', [InfobrasApiController::class, 'consultar'])->name('consultar');

    // Consulta por lote de CUIs vía POST: /api/infobras/consultar-lote {"cuis": [...]}
    Route::post('/consultar-lote', [InfobrasApiController::class, 'consultarLote'])->name('consultar-lote');

    // Diagnóstico de salud y latencia del servicio de Contraloría: /api/infobras/estado
    Route::get('/estado', [InfobrasApiController::class, 'estadoServicio'])->name('estado');
});
