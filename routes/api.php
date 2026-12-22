<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BatchApiController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('api.login');
    Route::post('register', [AuthController::class, 'register'])->name('api.register');
});

Route::post('orders', [OrderController::class, 'store'])->name('orders.store');

Route::middleware('jwt.auth')->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('api.me');
    Route::apiResource('products', ProductController::class);
    Route::apiResource('batches', BatchApiController::class)->parameters(['batches' => 'kode']);
    Route::apiResource('orders', OrderController::class)->only(['index', 'show']);
});
