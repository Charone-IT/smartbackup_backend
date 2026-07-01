<?php

use App\Http\Controllers\Api\V1\SystemController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', [SystemController::class, 'health'])->name('api.v1.health');
    Route::get('/capabilities', [SystemController::class, 'capabilities'])
        ->name('api.v1.capabilities');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth-check', [SystemController::class, 'authCheck'])
            ->name('api.v1.auth-check');
    });
});
