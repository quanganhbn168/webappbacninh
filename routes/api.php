<?php

use App\Http\Controllers\Api\PortfolioFeedController;
use App\Http\Controllers\Api\SeoBridgeController;
use App\Http\Controllers\Api\SiteContentController;
use App\Http\Middleware\EnsureSeoBridgeToken;
use Illuminate\Support\Facades\Route;

// Public read-only feed (featured projects and articles) that the personal portfolio pulls from.
Route::prefix('portfolio/v1')
    ->middleware('throttle:60,1')
    ->group(function (): void {
        Route::get('/projects', [PortfolioFeedController::class, 'projects']);
        Route::get('/posts', [PortfolioFeedController::class, 'posts']);
        Route::get('/services', [PortfolioFeedController::class, 'services']);
        Route::get('/pricing', [PortfolioFeedController::class, 'pricing']);
    });

Route::prefix('seo-bridge/v1')
    ->middleware([EnsureSeoBridgeToken::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/inventory', [SeoBridgeController::class, 'inventory']);
        Route::get('/analytics/snapshot', [SeoBridgeController::class, 'analyticsSnapshot']);
        Route::post('/media', [SeoBridgeController::class, 'uploadMedia']);
        Route::post('/posts', [SeoBridgeController::class, 'storePost']);
        Route::patch('/posts/{slug}', [SeoBridgeController::class, 'updatePost']);
        Route::post('/content/preview', [SiteContentController::class, 'preview']);
        Route::post('/content/apply', [SiteContentController::class, 'apply']);
        Route::get('/content/{type?}/{key?}', [SiteContentController::class, 'show']);
    });
