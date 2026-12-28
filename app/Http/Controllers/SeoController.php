<?php

namespace App\Http\Controllers;

use App\Models\BatchModel;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function __construct(
        private BatchModel $batchModel,
    ) {}

    /**
     * Serve an XML sitemap containing the main public pages and lowercase batch slugs.
     */
    public function sitemap(): Response
    {
        $urls = [
            [
                'loc' => route('spa.home'),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('spa.batch.index'),
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
        ];

        foreach ($this->batchModel->getBatches() as $batch) {
            $kode = (string) ($batch['kode'] ?? '');
            if ($kode === '') {
                continue;
            }

            $urls[] = [
                'loc' => route('spa.batch.show', ['slug' => strtolower($kode)]),
                'changefreq' => 'weekly',
                'priority' => ! empty($batch['is_active']) ? '0.8' : '0.5',
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($urls as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $lines[] = '    <url>';
            $lines[] = "        <loc>{$loc}</loc>";
            $lines[] = "        <changefreq>{$entry['changefreq']}</changefreq>";
            $lines[] = "        <priority>{$entry['priority']}</priority>";
            $lines[] = '    </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve robots.txt tailored for the SPA frontend.
     */
    public function robots(): Response
    {
        $sitemap = route('spa.sitemap');

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /api/',
            'Disallow: /panel/',
            'Disallow: /swagger',
            'Disallow: /login',
            'Disallow: /register',
            '',
            "Sitemap: {$sitemap}",
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
