<?php

use App\Http\Controllers\BatchQrController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SeoShellController;
use App\Http\Controllers\SpaShellController;
use App\Http\Controllers\SwaggerController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Vue 3 SPA frontend (served by Laravel as an SEO shell + hydration)
|--------------------------------------------------------------------------
| Every public page is a Vue SPA view. Laravel renders a complete <head>
| (title, description, canonical, Open Graph, JSON-LD) plus a server-rendered
| fallback inside #app, then the Vite bundle hydrates and pulls live data from
| the /api endpoints.
*/

Route::get('/', [SeoShellController::class, 'home'])->name('spa.home');

Route::get('/batch', function (Request $request) {
    // Legacy query parameter (?kode=ANOM-04-ARG) → permanent redirect to the slug URL.
    if ($request->filled('kode')) {
        $slug = strtolower(trim((string) $request->query('kode')));

        return redirect()->route('spa.batch.show', ['slug' => $slug], 301);
    }

    return app(SeoShellController::class)->batchIndex();
})->name('spa.batch.index');

Route::get('/batch/{slug}', function (string $slug) {
    $trimmed = trim($slug);

    // Uppercase slugs are canonicalised to lowercase with a permanent redirect.
    if ($trimmed !== strtolower($trimmed)) {
        return redirect()->route('spa.batch.show', ['slug' => strtolower($trimmed)], 301);
    }

    return app(SeoShellController::class)->batchShow($slug);
})->where('slug', '[A-Za-z0-9\-]+')->name('spa.batch.show');

Route::get('/verify/{unique_code}', [BatchQrController::class, 'redirectVerify'])
    ->where('unique_code', '[A-Za-z0-9\-]+')
    ->name('qr.verify.redirect');

// Public utility pages (noindex) served by the SPA shell.
Route::get('/login', [SpaShellController::class, 'login'])->name('login');
Route::get('/register', [SpaShellController::class, 'register'])->name('register');
Route::get('/legacy-products', [SpaShellController::class, 'legacyProducts'])->name('products.legacy');

// Admin-only SPA pages keep the server-side guard (redirect to login / 403).
Route::middleware('panel.auth')->group(function (): void {
    Route::get('/panel/products', [SpaShellController::class, 'panelProducts'])->name('spa.panel.products');
    Route::get('/panel/batches', [SpaShellController::class, 'panelBatches'])->name('spa.panel.batches');
    Route::get('/panel/api-client', [SpaShellController::class, 'apiClient'])->name('spa.panel.api-client');
    Route::get('/swagger', [SpaShellController::class, 'swagger'])->name('spa.swagger');
    Route::get('/api/documentation', [SwaggerController::class, 'index'])->name('swagger.docs');
    Route::post('/admin/batches/{batch}/qr/generate', [BatchQrController::class, 'generate'])->name('admin.batches.qr.generate');
    Route::get('/admin/batches/{batch}/qr/print', [BatchQrController::class, 'print'])->name('admin.batches.qr.print');
});

/*
|--------------------------------------------------------------------------
| Product upload / edit endpoints (multipart FormData from the SPA panel)
|--------------------------------------------------------------------------
| These stay as classic Laravel endpoints: the panel form posts multipart
| bodies (and uses `_method=PUT` for image replacement).
*/
Route::middleware('panel.auth')->group(function (): void {
    Route::post('/panel/products', [PanelController::class, 'store'])->name('panel.products.store');
    Route::put('/panel/products/{product}', [PanelController::class, 'update'])->name('panel.products.update');
    Route::delete('/panel/products/{product}', [PanelController::class, 'destroy'])->name('panel.products.destroy');
});

/*
|--------------------------------------------------------------------------
| SEO assets
|--------------------------------------------------------------------------
*/
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('spa.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('spa.robots');

/*
|--------------------------------------------------------------------------
| SPA catch-all
|--------------------------------------------------------------------------
| Unknown paths still serve the shell so the client router can render its
| NotFoundView (the shell declares a noindex robots directive).
*/
Route::get('/{any}', [SpaShellController::class, 'notFound'])
    ->where('any', '.*')
    ->name('spa.catchall');
