<?php

use App\Http\Controllers\AuthPageController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\LegacyProductController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SwaggerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/batch', [BatchController::class, 'index'])->name('batch.lacak');
Route::get('/batch/{slug}', [BatchController::class, 'show'])->where('slug', '[A-Za-z0-9\-]+')->name('batch.show');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/legacy-products', [LegacyProductController::class, 'index'])->name('products.legacy');

Route::get('/login', [AuthPageController::class, 'login'])->name('login');
Route::get('/register', [AuthPageController::class, 'register'])->name('register');

Route::middleware('panel.auth')->group(function (): void {
    Route::get('/panel/products', [PanelController::class, 'index'])->name('panel.products.index');
    Route::post('/panel/products', [PanelController::class, 'store'])->name('panel.products.store');
    Route::put('/panel/products/{product}', [PanelController::class, 'update'])->name('panel.products.update');
    Route::delete('/panel/products/{product}', [PanelController::class, 'destroy'])->name('panel.products.destroy');
    Route::get('/panel/api-client', [PanelController::class, 'apiClient'])->name('panel.api-client');

    Route::get('/swagger', [SwaggerController::class, 'index'])->name('swagger');
    Route::get('/api/documentation', [SwaggerController::class, 'index'])->name('swagger.docs');
});
