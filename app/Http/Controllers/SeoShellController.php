<?php

namespace App\Http\Controllers;

use App\Models\BatchModel;
use App\Models\BerandaModel;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

/**
 * Serves the SEO shell for public SPA routes.
 *
 * The shell contains:
 *  - a complete <head> (title, description, canonical, Open Graph, JSON-LD)
 *  - server-rendered fallback content inside #app so crawlers without JS see real content
 *  - the Vite-built SPA bundle that hydrates #app on the client
 *
 * When the SPA build is missing (development), the shell degrades to a bare mount node.
 */
class SeoShellController extends Controller
{
    public function __construct(
        private BerandaModel $berandaModel,
        private BatchModel $batchModel,
    ) {}

    /**
     * Homepage shell.
     */
    public function home(): Response
    {
        $data = $this->berandaModel->getAllData();

        $meta = [
            'title' => 'Kopi Anom — Kopi Petik Merah Lereng Malang & Lacak Batch QR',
            'description' => 'Kopi Anom menghadirkan kopi petik ceri merah 100% dari lereng Malang dengan sangrai micro-batch segar, racikan custom blend, dan pelacakan QR tiap kemasan.',
            'canonical' => url('/'),
            'robots' => 'index, follow',
            'og_image' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1200&q=85',
            'json_ld' => [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'Kopi Anom',
                'url' => url('/'),
                'description' => 'Kopi petik ceri merah 100% lereng Malang dengan sangrai micro-batch dan pelacakan QR.',
            ],
        ];

        $page = 'home';

        return $this->renderShell($page, $meta, $data);
    }

    /**
     * Batch tracking index shell.
     */
    public function batchIndex(): Response
    {
        $data = $this->batchModel->getPageData(null);

        $meta = [
            'title' => 'Sistem Lacak Batch & Paspor Kopi — Kopi Anom',
            'description' => 'Lacak asal kebun, kadar air, tanggal sangrai micro-batch, dan profil rasa setiap kemasan Kopi Anom melalui kode QR paspor batch.',
            'canonical' => url('/batch'),
            'robots' => 'index, follow',
            'og_image' => (string) ($data['initialBatch']['thumbnail'] ?? ''),
        ];

        return $this->renderShell('batch', $meta, $data);
    }

    /**
     * Batch detail shell (per slug / batch code).
     */
    public function batchShow(string $slug): Response
    {
        $code = strtoupper(trim($slug));
        $batch = $this->batchModel->getBatchByCode($code);

        if ($batch === null) {
            abort(404);
        }

        $data = $this->batchModel->getPageData($code);

        $meta = [
            'title' => $batch['title'].' ('.$code.') — Paspor Batch | Kopi Anom',
            'description' => \Illuminate\Support\Str::limit(
                ($batch['subtitle'] ?? '').' Lokasi: '.($batch['lokasi'] ?? '').', Varietas: '.($batch['varietas'] ?? '').'.',
                155
            ),
            'canonical' => url('/batch/'.strtolower($code)),
            'robots' => 'index, follow',
            'og_image' => (string) ($batch['thumbnail'] ?? ''),
        ];

        return $this->renderShell('batch', $meta, $data);
    }

    /**
     * Build the HTML shell response.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $data
     */
    private function renderShell(string $page, array $meta, array $data): Response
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
     * Read the Vite build manifest (public/build/manifest.json) if present.
     *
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
