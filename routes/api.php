<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Comentamos la ruta de afiliados porque la usaremos en web.php
// Route::middleware('auth:sanctum')->group(function () {
//     Route::post('/afiliados/importar', [App\Http\Controllers\AfiliadoController::class, 'importar']);
// });

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});