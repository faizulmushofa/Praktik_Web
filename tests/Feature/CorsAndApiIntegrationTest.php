<?php

use App\Models\Product;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeValidPngForCorsTest(string $filename = 'kawi.png', int $sizeInKb = 30): UploadedFile
{
    $minimalPng = (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        true,
    );

    return UploadedFile::fake()->createWithContent(
        $filename,
        str_pad($minimalPng, max(strlen($minimalPng), $sizeInKb * 1024), "\0"),
    );
}

test('renders interactive week 13 fetch api client page for admin only', function () {
    $this->get('/panel/api-client')->assertRedirect(route('login'));

    $regularUser = User::factory()->create();
    $this->actingAs($regularUser)->get('/panel/api-client')->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)
        ->get('/panel/api-client')
        ->assertOk()
        ->assertSee('id="app"', false)
        ->assertSee('page: "apiClient"', false);

    // The interactive client itself is rendered client-side by the SPA view.
    $view = (string) file_get_contents(base_path('frontend/src/views/ApiClientView.vue'));
    expect($view)
        ->toContain('Frontend REST API Integration')
        ->toContain('FormData')
        ->toContain('/api/products');
});

test('allows cors preflight options request from configured frontend origin localhost 3000', function () {
    $response = $this->withHeaders([
        'Origin' => 'http://localhost:3000',
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'Authorization, Content-Type',
    ])->options('/api/products');

    expect($response->getStatusCode())->toBeIn([200, 204]);
    $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');
});

test('blocks unconfigured external origin from receiving cors allow-origin header', function () {
    $response = $this->withHeaders([
        'Origin' => 'https://untrusted-site.example.com',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/products');

    expect($response->headers->get('Access-Control-Allow-Origin'))
        ->not->toBe('https://untrusted-site.example.com')
        ->not->toBe('*');
});

test('completes full cross-origin jwt login, get, create, update, and delete integration flow', function () {
    Storage::fake('public');
    $this->seed(UserSeeder::class);

    $originHeaders = [
        'Origin' => 'http://localhost:3000',
        'Accept' => 'application/json',
    ];

    $loginResponse = $this->withHeaders($originHeaders)->postJson('/api/login', [
        'email' => 'admin@kopianom.id',
        'password' => 'password',
    ]);

    $loginResponse->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

    $token = (string) $loginResponse->json('access_token');
    expect($token)->not->toBe('');

    $authHeaders = [
        ...$originHeaders,
        'Authorization' => "Bearer {$token}",
    ];

    $createResponse = $this->withHeaders($authHeaders)->post('/api/products', [
        'name' => 'Arabica Kawi Honey',
        'price' => 91000,
        'category' => '100% MURNI',
        'detail' => 'Honey, Floral',
        'description' => 'Integrasi FormData dari frontend',
        'image' => makeValidPngForCorsTest('kawi-1.png', 80),
    ]);

    $createResponse->assertCreated()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
        ->assertJsonPath('name', 'Arabica Kawi Honey');

    $productId = (int) $createResponse->json('id');
    $firstImagePath = (string) $createResponse->json('image');
    Storage::disk('public')->assertExists($firstImagePath);

    $listResponse = $this->withHeaders($authHeaders)->getJson('/api/products');
    $listResponse->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
        ->assertJsonFragment(['name' => 'Arabica Kawi Honey']);

    $updateResponse = $this->withHeaders($authHeaders)->post("/api/products/{$productId}", [
        '_method' => 'PUT',
        'name' => 'Arabica Kawi Honey Reserve',
        'price' => 99000,
        'image' => makeValidPngForCorsTest('kawi-2.png', 90),
    ]);

    $updateResponse->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
        ->assertJsonPath('name', 'Arabica Kawi Honey Reserve');

    $secondImagePath = (string) $updateResponse->json('image');
    Storage::disk('public')->assertMissing($firstImagePath);
    Storage::disk('public')->assertExists($secondImagePath);

    $deleteResponse = $this->withHeaders($authHeaders)->deleteJson("/api/products/{$productId}");
    $deleteResponse->assertNoContent()
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

    Storage::disk('public')->assertMissing($secondImagePath);
    expect(Product::find($productId))->toBeNull();
});
