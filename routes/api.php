<?php

use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\MovementController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Middleware\ForceJsonApi;
use App\Http\Middleware\ThrottleTokenIssue;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(ForceJsonApi::class)->group(function (): void {
    Route::post('auth/tokens', [TokenController::class, 'store'])
        ->middleware(ThrottleTokenIssue::class);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('me', [TokenController::class, 'me']);
        Route::delete('auth/tokens/current', [TokenController::class, 'destroyCurrent']);
        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('products', [ProductController::class, 'index']);
        Route::post('products', [ProductController::class, 'store']);
        Route::get('products/{product}', [ProductController::class, 'show'])->name('api.v1.products.show');
        Route::match(['put', 'patch'], 'products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
        Route::get('products/{product}/movements', [MovementController::class, 'index']);
        Route::post('products/{product}/movements', [MovementController::class, 'store']);
    });

    Route::any('{path}', fn () => response()->json([
        'message' => 'Recurso não encontrado.',
        'code' => 'not_found',
    ], 404))->where('path', '.*');
});
