<?php

use App\Models\User;
use App\Services\JwtService;
use Database\Seeders\BatchSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('can login with valid credentials and receive bearer jwt token', function () {
    $this->seed(UserSeeder::class);

    $response = $this->postJson('/api/login', [
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'bearer')
        ->assertJsonPath('user.email', 'user@example.com')
        ->assertJsonStructure([
            'access_token',
            'token_type',
            'expires_in',
            'user' => ['id', 'name', 'email', 'phone', 'role'],
        ]);

    $token = $response->json('access_token');
    expect(explode('.', $token))->toHaveCount(3);
});

test('rejects login when password is wrong', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => 'password',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Email atau kata sandi tidak valid.');
});

test('rejects login when user is not found', function () {
    $response = $this->postJson('/api/login', [
        'email' => 'missing@example.com',
        'password' => 'password',
    ]);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Email atau kata sandi tidak valid.');
});

test('validates required fields on login', function () {
    $response = $this->postJson('/api/login', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

test('can register a new account and receive jwt token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Sari Petani',
        'email' => 'sari@kopianom.id',
        'phone' => '081355557777',
        'role' => 'petani',
        'password' => 'kopimalang123',
        'password_confirmation' => 'kopimalang123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'bearer')
        ->assertJsonPath('user.email', 'sari@kopianom.id')
        ->assertJsonPath('user.role', 'petani');

    $this->assertDatabaseHas('users', [
        'email' => 'sari@kopianom.id',
        'phone' => '081355557777',
        'role' => 'petani',
    ]);
});

test('rejects protected api requests without token', function (string $method, string $uri) {
    $response = $this->json($method, $uri);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
})->with([
    'list products' => ['GET', '/api/products'],
    'create product' => ['POST', '/api/products'],
    'list batches' => ['GET', '/api/batches'],
    'list orders' => ['GET', '/api/orders'],
    'current user profile' => ['GET', '/api/me'],
]);

test('rejects protected api requests with invalid or tampered token', function (string $headerValue) {
    $response = $this->withHeader('Authorization', $headerValue)
        ->getJson('/api/products');

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Token is invalid.');
})->with([
    'malformed bearer token' => ['Bearer invalidtoken'],
    'non-bearer scheme' => ['Basic dXNlcjpwYXNz'],
    'tampered jwt signature' => ['Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOjEsImV4cCI6OTk5OTk5OTk5OX0.tampered'],
]);

test('rejects protected api requests when jwt token has expired', function () {
    config()->set('auth.jwt.ttl', 60);

    $user = User::factory()->create();
    $token = app(JwtService::class)->generateToken($user);

    $this->travel(2)->minutes();

    $this->withToken($token)
        ->getJson('/api/products')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Token is invalid.');
});

test('allows full login to protected api flow with valid bearer token', function () {
    $this->seed([
        UserSeeder::class,
        ProductSeeder::class,
        BatchSeeder::class,
    ]);

    $loginResponse = $this->postJson('/api/login', [
        'email' => 'user@example.com',
        'password' => 'password',
    ])->assertOk();

    $token = $loginResponse->json('access_token');

    $this->withToken($token)
        ->getJson('/api/products')
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/batches')
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('user.email', 'user@example.com');
});

test('keeps storefront post orders open without jwt while protecting order listing', function () {
    $this->seed(BatchSeeder::class);

    $this->postJson('/api/orders', [
        'customer_name' => 'Rina Malang',
        'customer_phone' => '081234560000',
        'customer_address' => 'Jl. Ijen No. 8, Malang',
        'customer_postal_code' => '65112',
        'source' => 'beranda',
        'items' => [
            [
                'name' => 'Arabica Malang #04',
                'grind' => 'Halus - Tubruk',
                'weight' => '200g',
                'price' => 85000,
                'qty' => 1,
                'batch_code' => 'ANOM-04-ARG',
            ],
        ],
    ])->assertCreated();

    $this->getJson('/api/orders')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

test('serves swagger documentation page and valid openapi specification', function () {
    $this->get('/swagger')
        ->assertOk()
        ->assertSee('swagger-ui', false);

    $this->get('/api/documentation')
        ->assertOk();

    $spec = json_decode((string) file_get_contents(public_path('openapi.json')), true);

    expect($spec)->toBeArray()
        ->and($spec['openapi'] ?? null)->toBe('3.0.3')
        ->and($spec['paths'] ?? [])->toHaveKeys(['/api/login', '/api/products', '/api/batches', '/api/orders/{order}']);
});

test('normalizes uppercase and whitespace email on register and login', function () {
    $this->seed(UserSeeder::class);

    $this->postJson('/api/register', [
        'name' => 'Dup',
        'email' => 'USER@Example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);

    $this->postJson('/api/login', [
        'email' => '  USER@Example.com  ',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.email', 'user@example.com');
});
