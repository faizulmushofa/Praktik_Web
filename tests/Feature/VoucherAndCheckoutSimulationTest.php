<?php

use App\Models\User;
use App\Models\Voucher;
use App\Services\JwtService;
use Database\Seeders\VoucherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('seeds NGOPIMALANG and ANOMHEMAT promo vouchers and validates promo codes for guests', function () {
    $this->seed(VoucherSeeder::class);

    $this->assertDatabaseHas('vouchers', [
        'code' => 'NGOPIMALANG',
        'discount_amount' => 15000,
        'type' => Voucher::TYPE_PROMO,
        'user_id' => null,
    ]);
    $this->assertDatabaseHas('vouchers', [
        'code' => 'ANOMHEMAT',
        'discount_amount' => 10000,
        'type' => Voucher::TYPE_PROMO,
        'user_id' => null,
    ]);

    // Case-insensitive valid promo code
    $this->postJson('/api/vouchers/validate', [
        'code' => 'ngopimalang',
        'subtotal' => 85000,
    ])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('discount_amount', 15000)
        ->assertJsonPath('voucher.code', 'NGOPIMALANG');

    // Unknown code returns friendly 422
    $this->postJson('/api/vouchers/validate', [
        'code' => 'KODETIDAKADA',
        'subtotal' => 85000,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('valid', false);

    // Expired code returns 422
    Voucher::create([
        'code' => 'EXPIRED10',
        'title' => 'Expired Promo',
        'discount_amount' => 10000,
        'type' => Voucher::TYPE_PROMO,
        'expires_at' => now()->subDay(),
    ]);

    $this->postJson('/api/vouchers/validate', [
        'code' => 'EXPIRED10',
        'subtotal' => 85000,
    ])
        ->assertUnprocessable()
        ->assertJsonPath('valid', false);
});

test('exchanges 5 stamps for a personal stamp reward voucher and enforces ownership on validate', function () {
    $owner = User::factory()->create(['stamps_count' => 4]);
    $otherUser = User::factory()->create(['stamps_count' => 0]);
    $ownerToken = app(JwtService::class)->generateToken($owner);
    $otherToken = app(JwtService::class)->generateToken($otherUser);

    // Fails when stamps_count < 5
    $this->withToken($ownerToken)
        ->postJson('/api/stamps/claim-voucher')
        ->assertUnprocessable();

    // Succeeds when stamps_count >= 5
    $owner->update(['stamps_count' => 5]);

    $claim = $this->withToken($ownerToken)
        ->postJson('/api/stamps/claim-voucher')
        ->assertCreated()
        ->assertJsonPath('stamps_count', 0)
        ->assertJsonPath('voucher.discount_amount', 65000)
        ->assertJsonPath('voucher.type', Voucher::TYPE_STAMP_REWARD);

    $voucherCode = (string) $claim->json('voucher.code');
    expect($voucherCode)->toMatch('/^ANOM-200G-[A-HJ-NP-Z2-9]{4}$/')
        ->and((int) $owner->fresh()->stamps_count)->toBe(0);

    // Lists in GET /api/my-vouchers
    $this->withToken($ownerToken)
        ->getJson('/api/my-vouchers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', $voucherCode);

    // Guest and other user cannot validate owner's stamp_reward voucher
    $this->flushHeaders()
        ->postJson('/api/vouchers/validate', ['code' => $voucherCode, 'subtotal' => 85000])
        ->assertUnprocessable();

    $this->withToken($otherToken)
        ->postJson('/api/vouchers/validate', ['code' => $voucherCode, 'subtotal' => 85000])
        ->assertUnprocessable();

    // Owner validates successfully
    $this->withToken($ownerToken)
        ->postJson('/api/vouchers/validate', ['code' => $voucherCode, 'subtotal' => 85000])
        ->assertOk()
        ->assertJsonPath('valid', true)
        ->assertJsonPath('discount_amount', 65000);
});

test('simulates mobile checkout with stamp reward voucher, generates invoice & JP tracking, and marks voucher used', function () {
    $this->seed(VoucherSeeder::class);

    $user = User::factory()->create([
        'name' => 'Raka Mobile',
        'phone' => '081234567890',
        'stamps_count' => 5,
    ]);
    $token = app(JwtService::class)->generateToken($user);

    $voucherCode = (string) $this->withToken($token)
        ->postJson('/api/stamps/claim-voucher')
        ->assertCreated()
        ->json('voucher.code');

    $orderRes = $this->withToken($token)
        ->postJson('/api/orders', [
            'items' => [
                ['name' => 'Arabica #1', 'grind' => 'Halus', 'weight' => '200g', 'price' => 85000, 'qty' => 1],
            ],
            'payment_method' => 'qris',
            'shipping_address' => 'Jl. Ijen No. 15, Klojen, Malang',
            'voucher_code' => $voucherCode,
            'subtotal' => 85000,
            'shipping_cost' => 15000,
            'discount_amount' => 65000,
            'total' => 35000,
        ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'diproses')
        ->assertJsonPath('data.payment_method', 'qris')
        ->assertJsonPath('data.voucher_code', $voucherCode)
        ->assertJsonPath('data.discount_amount', 65000)
        ->assertJsonPath('data.grand_total', 35000);

    expect((string) $orderRes->json('data.invoice_number'))->toMatch('/^#ANOM-\d{8}-[A-HJ-NP-Z2-9]{4}$/')
        ->and((string) $orderRes->json('data.tracking_number'))->toMatch('/^JP\d{9}$/');

    // Stamp reward voucher is now marked used and removed from /api/my-vouchers
    $voucher = Voucher::where('code', $voucherCode)->firstOrFail();
    expect($voucher->is_used)->toBeTrue()
        ->and($voucher->used_at)->not->toBeNull();

    $this->withToken($token)
        ->getJson('/api/my-vouchers')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    // Reusing the same stamp reward voucher fails with 422
    $this->withToken($token)
        ->postJson('/api/orders', [
            'items' => [
                ['name' => 'Robusta #1', 'price' => 65000, 'qty' => 1],
            ],
            'payment_method' => 'cod',
            'shipping_address' => 'Jl. Ijen No. 15, Malang',
            'voucher_code' => $voucherCode,
            'shipping_cost' => 10000,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['voucher_code']);

    // Public promo voucher NGOPIMALANG remains reusable across orders
    $this->withToken($token)
        ->postJson('/api/orders', [
            'items' => [
                ['name' => 'Robusta #1', 'price' => 65000, 'qty' => 1],
            ],
            'payment_method' => 'va',
            'shipping_address' => 'Jl. Ijen No. 15, Malang',
            'voucher_code' => 'NGOPIMALANG',
            'shipping_cost' => 10000,
        ])
        ->assertCreated()
        ->assertJsonPath('data.discount_amount', 15000)
        ->assertJsonPath('data.grand_total', 60000);

    expect(Voucher::where('code', 'NGOPIMALANG')->value('is_used'))->toBeFalsy();
});
