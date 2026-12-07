<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CoaCategoryController;
use App\Http\Controllers\Api\CoaController;
use App\Http\Controllers\Api\ProfitLossReportController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('coa-categories', CoaCategoryController::class);
    Route::apiResource('coas', CoaController::class);
    Route::apiResource('transactions', TransactionController::class);

    Route::get('/reports/profit-loss', [ProfitLossReportController::class, 'index']);
    Route::get('/reports/profit-loss/export', [ProfitLossReportController::class, 'export']);
});
