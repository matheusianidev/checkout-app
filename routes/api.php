<?php

use App\Http\Controllers\ParaguayLocationController;
use App\Http\Controllers\CheckoutSessionController;
use Illuminate\Support\Facades\Route;

Route::post('/checkout/sessions', [CheckoutSessionController::class, 'store'])
    ->middleware('throttle:checkout-api');

Route::middleware('checkout.api.client')->group(function () {
    Route::get('/public/paraguay/departments', [ParaguayLocationController::class, 'departments']);
    Route::get('/public/paraguay/cities', [ParaguayLocationController::class, 'cities']);
});
