<?php

use App\Http\Controllers\Api\AuthController as ApiAuthController;
use App\Http\Controllers\Api\OcorrenciaController;
use App\Http\Controllers\Api\MapaController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [ApiAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [ApiAuthController::class, 'logout']);
        Route::get('/me', [ApiAuthController::class, 'me']);

        Route::get('/ocorrencias', [OcorrenciaController::class, 'index']);
        Route::post('/ocorrencias', [OcorrenciaController::class, 'store']);
        Route::get('/ocorrencias/{id}', [OcorrenciaController::class, 'show']);
        Route::post('/ocorrencias/{id}/confirmacoes', [OcorrenciaController::class, 'confirmar']);
        Route::get('/ocorrencias/{id}/historico', [OcorrenciaController::class, 'historico']);
        Route::post('/ocorrencias/{id}/anexos', [OcorrenciaController::class, 'anexar']);

        Route::get('/mapa/ocorrencias', [MapaController::class, 'ocorrencias']);
        Route::get('/mapa/entidades', [MapaController::class, 'entidades']);

        Route::get('/categorias', [OcorrenciaController::class, 'categorias']);
        Route::get('/bairros', [OcorrenciaController::class, 'bairros']);
    });
});

Route::get('/', function () {
    return response()->json([
        'app' => 'KONDA API',
        'versao' => '1.0',
        'docs' => 'Consulte o README para documentação',
    ]);
});
