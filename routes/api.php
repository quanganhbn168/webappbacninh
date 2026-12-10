<?php

use App\Http\Controllers\Api\SeoBridgeController;
use App\Http\Middleware\EnsureSeoBridgeToken;
use Illuminate\Support\Facades\Route;

Route::prefix('seo-bridge/v1')
    ->middleware([EnsureSeoBridgeToken::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/inventory', [SeoBridgeController::class, 'inventory']);
        Route::get('/analytics/snapshot', [SeoBridgeController::class, 'analyticsSnapshot']);
        Route::post('/media', [SeoBridgeController::class, 'uploadMedia']);
        Route::post('/posts', [SeoBridgeController::class, 'storePost']);
        Route::patch('/posts/{slug}', [SeoBridgeController::class, 'updatePost']);
    });
