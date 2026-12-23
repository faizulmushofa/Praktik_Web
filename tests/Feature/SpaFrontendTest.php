<?php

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

test('spa home shell exposes full seo head and bootstrap payload', function () {
    $response = $this->get('/');
    $response->assertOk();

    $html = (string) $response->getContent();

    expect($html)
        ->toContain('<meta name="description"')
        ->toContain('rel="canonical"')
        ->toContain(route('spa.home'))
        ->toContain('property="og:title"')
        ->toContain('application/ld+json')
        ->toContain('window.__SPA_BOOTSTRAP__')
        ->toContain('id="app"')
        ->toContain('spa-fallback');
});

test('spa batch slug shell returns 404 for unknown slug and distinct title for valid slug', function () {
    $this->get('/batch/anom-04-rbs')
        ->assertOk()
        ->assertSee('ANOM-04-RBS');

    $this->get('/batch/kode-tidak-ada')->assertNotFound();
});

test('spa api endpoints return page payloads', function () {
    $this->getJson('/api/pages/home')
        ->assertOk()
        ->assertJsonStructure(['data' => ['products', 'threeStages', 'grindOptions']]);

    $this->getJson('/api/pages/batches')
        ->assertOk()
        ->assertJsonStructure(['data' => ['batches', 'activeCode', 'initialBatch']]);

    $this->getJson('/api/pages/batches/anom-04-arg')
        ->assertOk()
        ->assertJsonPath('data.activeCode', 'ANOM-04-ARG');

    $this->getJson('/api/pages/batches/nope')->assertNotFound();
});

test('spa sitemap and robots are served from the site root', function () {
    $sitemap = $this->get('/sitemap.xml');
    $sitemap->assertOk();
    expect((string) $sitemap->headers->get('Content-Type'))->toContain('xml');
    expect((string) $sitemap->getContent())
        ->toContain(route('spa.home').'</loc>')
        ->toContain(route('spa.batch.index').'</loc>')
        ->toContain(route('spa.batch.show', ['slug' => 'anom-04-arg']).'</loc>');

    $robots = $this->get('/robots.txt');
    $robots->assertOk();
    expect((string) $robots->getContent())
        ->toContain('Allow: /')
        ->toContain('Disallow: /panel/')
        ->toContain('Sitemap: '.route('spa.sitemap'));
});

test('spa unknown path falls back to the shell (client router renders 404)', function () {
    $this->get('/does-not-exist')
        ->assertOk()
        ->assertSee('id="app"', false);
});

test('spa utility pages declare noindex robots directive', function (string $uri) {
    $this->get($uri)
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with([
    'spa login' => '/login',
    'spa register' => '/register',
]);

test('spa admin-only pages declare noindex robots directive', function (string $uri) {
    $admin = \App\Models\User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get($uri)
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with([
    'spa panel products' => '/panel/products',
    'spa panel api client' => '/panel/api-client',
    'spa swagger' => '/swagger',
]);
