<?php

use App\Http\Controllers\Api\DeclaracionJuradaController;
use Illuminate\Support\Facades\Route;

Route::get('/declaraciones', [DeclaracionJuradaController::class, 'index'])
    ->name('api.declaraciones')
    ->middleware('throttle:60,1');
