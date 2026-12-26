<?php

use App\Models\Order;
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
        ->assertJsonPath('user.role', 'pelanggan')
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

test('registers new accounts strictly as regular pelanggan role even if admin role is injected', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Sari Pelanggan',
        'email' => 'sari@kopianom.id',
        'phone' => '081355557777',
        'role' => 'admin',
        'password' => 'kopimalang123',
        'password_confirmation' => 'kopimalang123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('token_type', 'bearer')
        ->assertJsonPath('user.email', 'sari@kopianom.id')
        ->assertJsonPath('user.role', 'pelanggan');

    $this->assertDatabaseHas('users', [
        'email' => 'sari@kopianom.id',
        'phone' => '081355557777',
        'role' => 'pelanggan',
    ]);
});

test('allows public read access to products and batches without jwt token', function () {
    $this->seed([
        ProductSeeder::class,
        BatchSeeder::class,
    ]);

    $this->getJson('/api/products')->assertOk();
    $this->getJson('/api/batches')->assertOk();
    $this->getJson('/api/batches/ANOM-04-ARG')->assertOk();
});

test('rejects protected api requests without token', function (string $method, string $uri) {
    $response = $this->json($method, $uri);

    $response->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
})->with([
    'create product' => ['POST', '/api/products'],
    'create batch' => ['POST', '/api/batches'],
    'list orders' => ['GET', '/api/orders'],
    'current user profile' => ['GET', '/api/me'],
]);

test('rejects protected api requests with invalid or tampered token', function (string $headerValue) {
    $response = $this->withHeader('Authorization', $headerValue)
        ->getJson('/api/me');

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
        ->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Token is invalid.');
});

test('forbids regular pelanggan user from admin write endpoints while scoping order history to own user_id', function () {
    $regularUser = User::factory()->create();
    $otherUser = User::factory()->create();
    $token = app(JwtService::class)->generateToken($regularUser);

    Order::create([
        'user_id' => $otherUser->id,
        'invoice_number' => '#ANM-9001',
        'customer_name' => 'Other User',
        'customer_phone' => '081111111111',
        'customer_address' => 'Malang',
        'customer_postal_code' => '65111',
        'items' => [['name' => 'Robusta', 'price' => 65000, 'qty' => 1]],
        'subtotal' => 65000,
        'shipping_cost' => 10000,
        'grand_total' => 75000,
        'status' => 'pending',
        'source' => 'mobile',
    ]);

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('user.role', 'pelanggan');

    $this->withToken($token)
        ->postJson('/api/products', [
            'name' => 'Unauthorized Coffee',
            'price' => 50000,
        ])
        ->assertForbidden()
        ->assertJsonPath('message', 'Forbidden. Akses khusus admin.');

    $this->withToken($token)
        ->postJson('/api/batches', [
            'kode' => 'ANOM-99-BLK',
        ])
        ->assertForbidden();

    $this->withToken($token)
        ->putJson('/api/orders/ANM-9001', [
            'status' => 'shipped',
        ])
        ->assertForbidden();

    $this->withToken($token)
        ->getJson('/api/orders')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('allows full admin login to protected write and order api flow with valid bearer token', function () {
    $this->seed([
        UserSeeder::class,
        ProductSeeder::class,
        BatchSeeder::class,
    ]);

    $loginResponse = $this->postJson('/api/login', [
        'email' => 'admin@kopianom.id',
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('user.role', 'admin');

    $token = (string) $loginResponse->json('access_token');

    $this->withToken($token)
        ->getJson('/api/orders')
        ->assertOk();

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('user.email', 'admin@kopianom.id');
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
                'grind' => 'Halus',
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

test('restricts swagger documentation page to admin users and serves valid openapi specification', function () {
    $this->get('/swagger')->assertRedirect(route('login'));

    $regularUser = User::factory()->create();
    $this->actingAs($regularUser)->get('/swagger')->assertForbidden();
    $this->actingAs($regularUser)->get('/api/documentation')->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)
        ->get('/swagger')
        ->assertOk()
        ->assertSee('id="app"', false)
        ->assertSee('page: "swagger"', false);

    // Swagger UI mounts client-side; the SPA view loads the bundle from the CDN.
    $view = (string) file_get_contents(base_path('frontend/src/views/SwaggerView.vue'));
    expect($view)->toContain('swagger-ui');

    $this->actingAs($admin)
        ->get('/api/documentation')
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
