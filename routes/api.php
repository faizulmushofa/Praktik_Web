<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BatchApiController;
use App\Http\Controllers\Api\PageApiController;
use App\Http\Controllers\Api\QrVerificationController;
use App\Http\Controllers\Api\ShippingController;
use App\Http\Controllers\Api\VoucherController;
use App\Http\Controllers\BatchQrController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('api.login');
    Route::post('register', [AuthController::class, 'register'])->name('api.register');
});

// Frontend page payloads (consumed by the Vue SPA).
Route::get('pages/home', [PageApiController::class, 'home'])->name('api.pages.home');
Route::get('pages/batches', [PageApiController::class, 'batches'])->name('api.pages.batches');
Route::get('pages/batches/{slug}', [PageApiController::class, 'batch'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('api.pages.batches.show');

Route::apiResource('products', ProductController::class)->only(['index', 'show']);
Route::apiResource('batches', BatchApiController::class)->parameters(['batches' => 'kode'])->only(['index', 'show']);
Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
Route::post('qr/verify', [QrVerificationController::class, 'verify'])->name('api.qr.verify');
Route::post('vouchers/validate', [VoucherController::class, 'validateVoucher'])->name('api.vouchers.validate');
Route::get('shipping/destinations', [ShippingController::class, 'destinations'])->name('api.shipping.destinations');
Route::post('shipping/cost', [ShippingController::class, 'cost'])->name('api.shipping.cost');

Route::middleware('jwt.auth')->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('api.me');
    Route::get('my-stamps', [QrVerificationController::class, 'myStamps'])->name('api.qr.my-stamps');
    Route::post('stamps/claim-voucher', [VoucherController::class, 'claimVoucher'])->name('api.stamps.claim-voucher');
    Route::get('my-vouchers', [VoucherController::class, 'myVouchers'])->name('api.vouchers.my-vouchers');
    Route::apiResource('orders', OrderController::class)->only(['index', 'show']);
});

Route::middleware(['jwt.auth', 'jwt.admin'])->group(function (): void {
    Route::apiResource('products', ProductController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('batches', BatchApiController::class)->parameters(['batches' => 'kode'])->only(['store', 'update', 'destroy']);
    Route::post('batches/{batch}/qr/generate', [BatchQrController::class, 'generate'])->name('api.batches.qr.generate');
    Route::apiResource('orders', OrderController::class)->only(['update']);
});
