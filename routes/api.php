<?php

use App\Http\Controllers\Api\V1\VerifyController;
use App\Http\Controllers\Api\V1\StatementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:api', 'throttle:api', 'audit.log'])->group(function () {
    
    // Core Verification Endpoint
    Route::post('/v1/verify', [VerifyController::class, 'verify']);
    
    // Statement Analysis Endpoints
    Route::post('/v1/statement/upload', [StatementController::class, 'upload']);
    Route::get('/v1/statement/{jobId}', [StatementController::class, 'status'])->name('statement.status');
    
    // Placeholder for future endpoints
    Route::get('/v1/verify/{id}', [VerifyController::class, 'getStatus']);
    Route::get('/v1/graph/score/{applicantId}', [VerifyController::class, 'getGraphScore']);
    
});

// Webhook for Statement Engine (Public, but should be secured in production)
Route::post('/webhooks/statement-complete', [StatementController::class, 'handleWebhook'])->name('webhooks.statement-complete');