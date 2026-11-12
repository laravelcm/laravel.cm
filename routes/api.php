<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Enterprise;
use App\Http\Controllers\Api\PremiumController;
use Illuminate\Support\Facades\Route;

Route::as('api.')->middleware('throttle:api')->group(function (): void {
    Route::get('premium-users', [PremiumController::class, 'users']);

    Route::prefix('enterprises')->group(function (): void {
        Route::get('featured', [Enterprise\PublicController::class, 'featured']);
        Route::get('paginate', [Enterprise\PublicController::class, 'paginate']);
    });
});
