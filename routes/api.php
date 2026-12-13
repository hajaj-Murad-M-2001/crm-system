<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DealActivityController;
use App\Http\Controllers\Api\DealController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ReportController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('companies', CompanyController::class);
    Route::apiResource('contacts', ContactController::class);
    Route::apiResource('deals', DealController::class);
    Route::patch('/deals/{deal}/stage', [DealController::class, 'updateStage']);
    Route::post('/deals/{deal}/activities', [DealActivityController::class, 'store']);
    Route::get('/reports/pipeline', [ReportController::class, 'pipeline']);
    Route::get('/reports/conversion', [ReportController::class, 'conversion']);


});