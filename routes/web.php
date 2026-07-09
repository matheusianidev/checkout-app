<?php

use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CheckoutController::class, 'show'])->name('checkout.demo');
Route::get('/checkout/{token}', [CheckoutController::class, 'show'])->name('checkout.show');

Route::post('/processar-pagamento', [CheckoutController::class, 'processar'])
    ->middleware('throttle:checkout');
