<?php

use App\Models\User;
use Database\Seeders\BatchSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([
        ProductSeeder::class,
        BatchSeeder::class,
    ]);
});

test('beranda has seo metadata, canonical link, semantic landmarks, and optimized image attributes', function () {
    $response = $this->get('/');
    $response->assertOk();

    $html = (string) $response->getContent();

    expect($html)
        ->toContain('<meta name="description"')
        ->toContain('<link rel="canonical" href="http://localhost:8000">')
        ->toContain('property="og:title"')
        ->toContain('application/ld+json')
        ->toContain('fetchpriority="high"')
        ->toContain('loading="lazy"')
        ->toContain('width="1200"')
        ->toContain('/batch/anom-04-arg')
        ->not->toContain('/batch?kode=ANOM-04-ARG')
        ->not->toContain('Upload Produk')
        ->not->toContain('API Client')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->not->toContain('<h4');
});

test('batch landing and slug pages render distinct titles, descriptions, and canonical urls and return 404 for unknown slug', function () {
    $this->get('/batch')
        ->assertOk()
        ->assertSee('<link rel="canonical" id="canonical-link" href="http://localhost:8000/batch">', false)
        ->assertSee('<title>Sistem Lacak Batch &amp; Paspor Kopi — Kopi Anom</title>', false);

    $slugResponse = $this->get('/batch/anom-04-rbs');
    $slugResponse->assertOk()
        ->assertSee('ANOM-04-RBS')
        ->assertSee('<link rel="canonical" id="canonical-link" href="http://localhost:8000/batch/anom-04-rbs">', false);

    $this->get('/batch/kode-tidak-ada')
        ->assertNotFound();
});

test('redirects legacy query parameter and uppercase batch urls with 301 to lowercase slug', function () {
    $this->get('/batch?kode=ANOM-04-ARG')
        ->assertStatus(301)
        ->assertRedirect('/batch/anom-04-arg');

    $this->get('/batch/ANOM-04-ARG')
        ->assertStatus(301)
        ->assertRedirect('/batch/anom-04-arg');
});

test('serves valid xml sitemap with beranda, batch index, and lowercase batch slugs', function () {
    $response = $this->get('/sitemap.xml');
    $response->assertOk();

    expect((string) $response->headers->get('Content-Type'))->toContain('xml');

    $xml = (string) $response->getContent();
    expect($xml)
        ->toContain('<urlset')
        ->toContain('http://localhost:8000</loc>')
        ->toContain('http://localhost:8000/batch</loc>')
        ->toContain('http://localhost:8000/batch/anom-04-arg</loc>')
        ->and(simplexml_load_string($xml))->not->toBeFalse();
});

test('robots txt configures crawler rules and references sitemap xml', function () {
    $robots = (string) file_get_contents(public_path('robots.txt'));

    expect($robots)
        ->toContain('Allow: /')
        ->toContain('Disallow: /api/')
        ->toContain('Disallow: /panel/')
        ->toContain('Sitemap:');
});

test('utility and auth pages declare noindex nofollow robots directive', function (string $uri) {
    $this->actingAs(User::factory()->admin()->create())
        ->get($uri)
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with([
    'login page' => '/login',
    'register page' => '/register',
    'panel products' => '/panel/products',
    'panel api client' => '/panel/api-client',
    'swagger docs' => '/swagger',
]);
