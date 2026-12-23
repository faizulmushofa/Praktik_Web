<?php

namespace App\Http\Controllers;

use App\Models\BerandaModel;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Serves the SPA shell for non-indexable app pages (auth, panel, docs).
 *
 * These pages are SPA-only: the shell carries a bare SEO head (noindex) plus
 * the Vite bundle. The client router renders the actual view and pulls data
 * from the /api endpoints with a JWT bearer token.
 */
class SpaShellController extends Controller
{
    public function login(): Response
    {
        return $this->shell('login', [
            'title' => 'Masuk — Kopi Anom',
            'description' => 'Masuk ke akun Kopi Anom untuk mengelola produk kopi, memantau batch sangrai, dan mengakses API terproteksi JWT.',
            'canonical' => url('/login'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function register(): Response
    {
        return $this->shell('register', [
            'title' => 'Daftar Akun — Kopi Anom',
            'description' => 'Daftar akun Kopi Anom untuk memesan kopi petik merah lereng Malang dan melacak batch kemasan.',
            'canonical' => url('/register'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function panelProducts(): Response
    {
        return $this->shell('panelProducts', [
            'title' => 'Kelola & Upload Foto Produk — Kopi Anom',
            'description' => 'Panel internal pengelolaan katalog dan unggah foto produk Kopi Anom.',
            'canonical' => url('/panel/products'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function panelBatches(): Response
    {
        return $this->shell('panelBatches', [
            'title' => 'Kelola Batch & Paspor QR — Kopi Anom',
            'description' => 'Panel internal pengelolaan batch sangrai dan paspor transparansi Kopi Anom.',
            'canonical' => url('/panel/batches'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function apiClient(): Response
    {
        return $this->shell('apiClient', [
            'title' => 'API Client — Kopi Anom',
            'description' => 'Klien interaktif Fetch API + JWT + CORS untuk mengelola katalog Kopi Anom.',
            'canonical' => url('/panel/api-client'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function swagger(): Response
    {
        return $this->shell('swagger', [
            'title' => 'Swagger API Docs — Kopi Anom (JWT Week 11)',
            'description' => 'Dokumentasi interaktif OpenAPI / Swagger REST API Kopi Anom untuk pengujian endpoint dan autentikasi JWT.',
            'canonical' => url('/swagger'),
            'robots' => 'noindex, nofollow',
        ]);
    }

    public function legacyProducts(): Response
    {
        return $this->shell('legacyProducts', [
            'title' => 'Kopi Nusantara — Cerita Baik dari Setiap Seduhan',
            'description' => 'Etalase kopi Nusantara pilihan Kopi Anom dengan cerita panen dan seduhan.',
            'canonical' => url('/legacy-products'),
            'robots' => 'noindex, follow',
        ]);
    }

    /**
     * Catch-all for unknown SPA paths: serve the shell (client router renders NotFoundView).
     */
    public function notFound(): Response
    {
        $beranda = app(BerandaModel::class);

        return $this->shell('notFound', [
            'title' => 'Halaman tidak ditemukan — Kopi Anom',
            'description' => 'Halaman yang Anda cari tidak tersedia.',
            'canonical' => url('/'),
            'robots' => 'noindex, nofollow',
        ], [
            'navLinks' => $beranda->getNavLinks(),
            'adminWhatsapp' => $beranda->getAdminWhatsapp(),
        ]);
    }

    /**
     * Build a minimal SPA shell (head + mount node + bundle).
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $data
     */
    private function shell(string $page, array $meta, array $data = []): Response
    {
        $html = view('spa.shell', [
            'page' => $page,
            'meta' => $meta,
            'data' => $data,
            'manifest' => $this->readManifest(),
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readManifest(): ?array
    {
        $path = public_path('build/.vite/manifest.json');

        if (! File::exists($path)) {
            return null;
        }

        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }
}
