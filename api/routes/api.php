<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\ContentImageController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\TransitionController;
use App\Http\Controllers\Api\UserController;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => ['ok' => true]);

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::patch('/me', [AuthController::class, 'updateProfile']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/dashboard', DashboardController::class);
    Route::get('/activity', ActivityController::class);

    Route::apiResource('contents', ContentController::class);
    Route::post('/contents/{content}/transitions', [TransitionController::class, 'store']);
    Route::get('/contents/{content}/images/{image}', [ContentImageController::class, 'show'])->whereNumber('image');
    Route::delete('/contents/{content}/image', [ContentImageController::class, 'destroy']);
    Route::get('/media', MediaController::class);

    Route::get('/account-managers', [CustomerController::class, 'accountManagers']);
    Route::apiResource('customers', CustomerController::class)->except('show');
    Route::apiResource('users', UserController::class)->only(['index', 'store', 'update']);

    Route::middleware(['can:useAi,'.Content::class, 'throttle:ai'])->group(function () {
        Route::post('/ai/draft', [AiController::class, 'draft']);
        Route::post('/ai/image', [AiController::class, 'image']);
        Route::post('/contents/{content}/ai/image', [AiController::class, 'contentImage']);
        Route::post('/contents/{content}/ai/revise', [AiController::class, 'revise']);
    });
});
