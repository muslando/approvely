<?php

use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['ok' => true]);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::middleware(['can:useAi,'.Content::class, 'throttle:ai'])->group(function () {
        Route::post('/ai/draft', [AiController::class, 'draft']);
        Route::post('/contents/{content}/ai/revise', [AiController::class, 'revise']);
    });
});
