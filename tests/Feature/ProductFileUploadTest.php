<?php

use App\Models\Product;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/**
 * Build a valid PNG UploadedFile without requiring PHP ext-gd.
 */
function makeFakePngUpload(string $filename = 'kopi.png', int $sizeInKb = 10): UploadedFile
{
    $minimalPng = (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        true,
    );

    $targetBytes = max(strlen($minimalPng), $sizeInKb * 1024);
    $content = str_pad($minimalPng, $targetBytes, "\0");

    return UploadedFile::fake()->createWithContent($filename, $content);
}

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->admin()->create());
});

test('renders product file upload management page', function () {
    $this->get('/panel/products')
        ->assertOk()
        ->assertSee('id="app"', false)
        ->assertSee('window.__SPA_BOOTSTRAP__', false);
});

test('uploads valid image, stores path in database, and displays image on beranda and panel', function () {
    $file = makeFakePngUpload('arabica-arjuno.png', 1200);

    $response = $this->post('/panel/products', [
        'name' => 'Arabica Arjuno Natural',
        'price' => 92000,
        'category' => '100% MURNI',
        'detail' => 'Strawberry, Brown Sugar',
        'description' => 'Panen ceri merah lereng Arjuno.',
        'image' => $file,
    ]);

    $response->assertRedirect(route('spa.panel.products'));

    $product = Product::where('name', 'Arabica Arjuno Natural')->firstOrFail();

    expect($product->image)->toStartWith('products/');
    Storage::disk('public')->assertExists($product->image);

    $expectedUrl = asset('storage/'.$product->image);

    $this->get('/panel/products')
        ->assertOk()
        ->assertSee('id="app"', false);

    // The SPA renders the catalog from the API payload; the uploaded image URL
    // must be exposed there (image_url accessor) so the panel + beranda can show it.
    $this->getJson('/api/products')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Arabica Arjuno Natural', 'image' => $product->image]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Arabica Arjuno Natural');

    expect($product->getImageUrl())->toBe($expectedUrl);
});

test('rejects product upload when image file is missing', function () {
    $response = $this->from('/panel/products')->post('/panel/products', [
        'name' => 'Kopi Tanpa Foto',
        'price' => 75000,
    ]);

    $response->assertRedirect('/panel/products')
        ->assertSessionHasErrors([
            'image' => 'File gambar produk wajib diunggah.',
        ]);

    expect(Product::count())->toBe(0);
});

test('rejects product upload when uploaded file is a pdf instead of an image', function () {
    $pdf = UploadedFile::fake()->create('katalog.pdf', 500, 'application/pdf');

    $response = $this->from('/panel/products')->post('/panel/products', [
        'name' => 'Kopi File PDF',
        'price' => 75000,
        'image' => $pdf,
    ]);

    $response->assertRedirect('/panel/products')
        ->assertSessionHasErrors([
            'image' => 'File yang diunggah harus berupa gambar yang valid.',
        ]);

    expect(Product::count())->toBe(0);
});

test('rejects product upload when image size exceeds 2048 kb', function () {
    $largeImage = makeFakePngUpload('oversized.png', 3072);

    $response = $this->from('/panel/products')->post('/panel/products', [
        'name' => 'Kopi Gambar Besar',
        'price' => 75000,
        'image' => $largeImage,
    ]);

    $response->assertRedirect('/panel/products')
        ->assertSessionHasErrors([
            'image' => 'Ukuran gambar tidak boleh lebih dari 2 MB (2048 KB).',
        ]);

    expect(Product::count())->toBe(0);
});

test('replaces old file on update and deletes stored file when product is deleted', function () {
    $initialFile = makeFakePngUpload('awal.png', 100);

    $this->post('/panel/products', [
        'name' => 'Robusta Dampit',
        'price' => 68000,
        'image' => $initialFile,
    ])->assertRedirect(route('spa.panel.products'));

    $product = Product::firstOrFail();
    $oldPath = (string) $product->image;
    Storage::disk('public')->assertExists($oldPath);

    $replacementFile = makeFakePngUpload('baru.png', 120);

    $this->put("/panel/products/{$product->id}", [
        'image' => $replacementFile,
    ])->assertRedirect(route('spa.panel.products'));

    $product->refresh();
    $newPath = (string) $product->image;

    expect($newPath)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($newPath);

    $this->delete("/panel/products/{$product->id}")
        ->assertRedirect(route('spa.panel.products'));

    Storage::disk('public')->assertMissing($newPath);
    $this->assertDatabaseMissing('products', ['id' => $product->id]);
});

test('supports multipart image upload via jwt-protected api products endpoint', function () {
    $admin = User::factory()->admin()->create();
    $token = app(JwtService::class)->generateToken($admin);
    $image = makeFakePngUpload('semeru-api.png', 200);

    $response = $this->withToken($token)->post('/api/products', [
        'name' => 'Arabica Semeru API',
        'price' => 89000,
        'description' => 'Upload via REST API / Swagger',
        'image' => $image,
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('name', 'Arabica Semeru API');

    $storedPath = (string) $response->json('image');
    expect($storedPath)->toStartWith('products/');
    Storage::disk('public')->assertExists($storedPath);
});

test('redirects unauthenticated guest to login and forbids regular pelanggan user on panel routes', function () {
    Auth::forgetGuards();

    $product = Product::create([
        'name' => 'Arabica Terproteksi',
        'price' => 85000,
    ]);

    $this->get('/panel/products')->assertRedirect(route('login'));

    $this->post('/panel/products', [
        'name' => 'Percobaan Tanpa Login',
        'price' => 70000,
        'image' => makeFakePngUpload('guest.png', 20),
    ])->assertRedirect(route('login'));

    $this->put("/panel/products/{$product->id}", [
        'name' => 'Ubah Tanpa Login',
    ])->assertRedirect(route('login'));

    $this->delete("/panel/products/{$product->id}")
        ->assertRedirect(route('login'));

    $regularUser = User::factory()->create();
    $this->actingAs($regularUser)->get('/panel/products')->assertForbidden();
    $this->actingAs($regularUser)->post('/panel/products', [
        'name' => 'Percobaan User Biasa',
        'price' => 70000,
        'image' => makeFakePngUpload('user.png', 20),
    ])->assertForbidden();

    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Arabica Terproteksi']);
    $this->assertDatabaseMissing('products', ['name' => 'Percobaan Tanpa Login']);
});

test('allows panel product upload using valid admin jwt_token without web session', function () {
    Auth::forgetGuards();

    $admin = User::factory()->admin()->create();
    $token = app(JwtService::class)->generateToken($admin);

    $response = $this->post('/panel/products', [
        'jwt_token' => $token,
        'name' => 'Arabica Via JWT Form',
        'price' => 94000,
        'image' => makeFakePngUpload('jwt-form.png', 50),
    ]);

    $response->assertRedirect(route('spa.panel.products'));

    $product = Product::where('name', 'Arabica Via JWT Form')->firstOrFail();
    expect($product->image)->toStartWith('products/');
    Storage::disk('public')->assertExists($product->image);
});
