<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeclaracionJuradaController;
use App\Http\Controllers\Api\InfobrasApiController;
use App\Http\Controllers\Api\ProyectoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ContraloriaController;

Route::get('/proyectos/{cui}', [ProyectoController::class, 'show'])
    ->middleware('throttle:30,1');

Route::get('/proyectos/{cui}/presupuesto', [ProyectoController::class, 'presupuesto'])
    ->middleware('throttle:30,1');

Route::prefix('infobras')->name('api.infobras.')->group(function () {
    // Consulta individual por CUI vía GET: /api/infobras/cui/{cui}
    Route::get('/cui/{cui}', [InfobrasApiController::class, 'consultar'])
        ->where('cui', '[1-9][0-9]{4,10}')
        ->middleware('throttle:30,1')
        ->name('cui');

    // Consulta individual vía POST: /api/infobras/consultar {"cui": "2314930"}
    Route::post('/consultar', [InfobrasApiController::class, 'consultar'])
        ->middleware('throttle:30,1')
        ->name('consultar');

    // Consulta por lote de CUIs vía POST: /api/infobras/consultar-lote {"cuis": [...]}
    Route::post('/consultar-lote', [InfobrasApiController::class, 'consultarLote'])
        ->middleware('throttle:5,1')
        ->name('consultar-lote');

    // Diagnóstico de salud y latencia del servicio de Contraloría: /api/infobras/estado
    Route::get('/estado', [InfobrasApiController::class, 'estadoServicio'])
        ->middleware('throttle:10,1')
        ->name('estado');
});

Route::get('/declaraciones', [DeclaracionJuradaController::class, 'index'])
    ->name('api.declaraciones')
    ->middleware('throttle:60,1');

// Informes de control de la Contraloría (BuscadorCGR) por CUI, solo con coincidencia exacta.
Route::get('/contraloria/obras/{cui}/informes', [ContraloriaController::class, 'informes'])
    ->middleware('throttle:30,1')
    ->name('api.contraloria.informes');
