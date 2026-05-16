<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('monitors')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\MonitorController::class, 'index']);
    Route::get('/{id}/history', [\App\Http\Controllers\Api\MonitorController::class, 'history']);
    Route::post('/', [\App\Http\Controllers\Api\MonitorController::class, 'store']);
});