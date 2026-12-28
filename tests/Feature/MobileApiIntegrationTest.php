<?php

use App\Models\Order;
use App\Models\User;
use App\Services\JwtService;
use Database\Seeders\BatchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('attaches user_id automatically when logged in user creates order and returns newest-first user order history', function () {
    $this->seed(BatchSeeder::class);

    $userA = User::factory()->create(['name' => 'Andi Mobile', 'phone' => '081299998888']);
    $userB = User::factory()->create(['name' => 'Bela Mobile']);
    $tokenA = app(JwtService::class)->generateToken($userA);
    $tokenB = app(JwtService::class)->generateToken($userB);

    // Older order by user A
    $older = $this->withToken($tokenA)->postJson('/api/orders', [
        'customer_name' => 'Andi Mobile',
        'customer_phone' => '081299998888',
        'customer_address' => 'Jl. Veteran No. 10, Malang',
        'customer_postal_code' => '65145',
        'shipping_cost' => 17000,
        'courier' => 'JNE REG',
        'estimated_arrival' => '1-2 day',
        'source' => 'mobile',
        'items' => [
            ['name' => 'Arabica #1', 'grind' => 'Biji Utuh', 'weight' => '200g', 'price' => 85000, 'qty' => 1, 'batch_code' => 'ANOM-04-ARG'],
        ],
    ])->assertCreated();

    $olderOrder = Order::findOrFail($older->json('data.id'));
    $olderOrder->forceFill(['created_at' => now()->subHour()])->save();

    // Newer order by user A
    $newer = $this->withToken($tokenA)->postJson('/api/orders', [
        'customer_name' => 'Andi Mobile',
        'customer_phone' => '081299998888',
        'customer_address' => 'Jl. Veteran No. 10, Malang',
        'customer_postal_code' => '65145',
        'shipping_cost' => 16000,
        'courier' => 'SICEPAT HALU',
        'estimated_arrival' => '2-4 day',
        'source' => 'mobile',
        'items' => [
            ['name' => 'Robusta #1', 'grind' => 'Halus', 'weight' => '200g', 'price' => 65000, 'qty' => 2, 'batch_code' => 'ANOM-04-RBS'],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.user_id', $userA->id)
        ->assertJsonPath('data.courier', 'SICEPAT HALU')
        ->assertJsonPath('data.estimated_arrival', '2-4 day');

    // Order by user B (must not appear in user A history)
    $this->withToken($tokenB)->postJson('/api/orders', [
        'customer_name' => 'Bela Mobile',
        'customer_phone' => '081277776666',
        'customer_address' => 'Surabaya',
        'customer_postal_code' => '60241',
        'source' => 'mobile',
        'items' => [
            ['name' => 'Robusta #1', 'price' => 65000, 'qty' => 1],
        ],
    ])->assertCreated();

    // User A fetches GET /api/orders -> sees only own 2 orders, newest first
    $history = $this->withToken($tokenA)
        ->getJson('/api/orders')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    expect($history->json('data.0.invoice_number'))->toBe($newer->json('data.invoice_number'))
        ->and($history->json('data.1.invoice_number'))->toBe($older->json('data.invoice_number'));
});

test('admin can update order status, courier, tracking_number, and estimated_arrival', function () {
    $user = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $userToken = app(JwtService::class)->generateToken($user);
    $adminToken = app(JwtService::class)->generateToken($admin);

    $created = $this->withToken($userToken)->postJson('/api/orders', [
        'customer_name' => 'Pelanggan Jejak Kopi',
        'customer_phone' => '081234567890',
        'customer_address' => 'Jl. Soekarno Hatta No. 9, Malang',
        'customer_postal_code' => '65141',
        'shipping_cost' => 17000,
        'courier' => 'JNE REG',
        'source' => 'mobile',
        'items' => [
            ['name' => 'Arabica #1', 'grind' => 'Halus', 'weight' => '200g', 'price' => 85000, 'qty' => 1],
        ],
    ])->assertCreated();

    $invoice = ltrim((string) $created->json('data.invoice_number'), '#');

    $this->withToken($adminToken)
        ->putJson("/api/orders/{$invoice}", [
            'status' => 'shipped',
            'courier' => 'JNE REG',
            'tracking_number' => 'JNE1234567890ID',
            'estimated_arrival' => '27 Des 2026',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'shipped')
        ->assertJsonPath('data.tracking_number', 'JNE1234567890ID')
        ->assertJsonPath('data.estimated_arrival', '27 Des 2026');

    // User immediately sees updated status & tracking_number in their order history
    $this->withToken($userToken)
        ->getJson('/api/orders')
        ->assertOk()
        ->assertJsonPath('data.0.status', 'shipped')
        ->assertJsonPath('data.0.tracking_number', 'JNE1234567890ID');

    // Admin can list all orders via ?all=1
    $this->withToken($adminToken)
        ->getJson('/api/orders?all=1')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

test('batches index returns only active batches by default and show verifies barcode kode', function () {
    $this->seed(BatchSeeder::class);

    $list = $this->getJson('/api/batches')->assertOk();
    $batches = $list->json('data');

    expect($batches)->not->toBeEmpty()
        ->and(collect($batches)->every(fn (array $b): bool => $b['is_active'] === true && $b['is_archived'] === false))->toBeTrue();

    // Admin can still request archived batches via ?include_archived=1
    $all = $this->getJson('/api/batches?include_archived=1')->assertOk();
    expect(count($all->json('data')))->toBeGreaterThan(count($batches));

    // Barcode scan lookup by kode (case-insensitive)
    $this->getJson('/api/batches/anom-04-arg')
        ->assertOk()
        ->assertJsonPath('data.kode', 'ANOM-04-ARG')
        ->assertJsonStructure(['data' => ['kode', 'title', 'lokasi', 'varietas', 'asal_kebun', 'kadar_air', 'tanggal_roasting', 'thumbnail_url', 'timeline', 'scores']]);
});

test('allows cors preflight options request from expo web localhost 8081', function () {
    $response = $this->withHeaders([
        'Origin' => 'http://localhost:8081',
        'Access-Control-Request-Method' => 'GET',
        'Access-Control-Request-Headers' => 'Authorization, Content-Type',
    ])->options('/api/orders');

    expect($response->getStatusCode())->toBeIn([200, 204]);
    $response->assertHeader('Access-Control-Allow-Origin', 'http://localhost:8081');
});

