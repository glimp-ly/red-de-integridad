<?php

use App\Http\Controllers\Api\ProyectoController;
use Illuminate\Support\Facades\Route;

Route::get('/proyectos/{cui}', [ProyectoController::class, 'show'])
    ->middleware('throttle:30,1');

Route::get('/proyectos/{cui}/presupuesto', [ProyectoController::class, 'presupuesto'])
    ->middleware('throttle:30,1');
