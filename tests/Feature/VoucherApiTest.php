<?php

use App\Models\User;
use App\Models\Voucher;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can claim 5 stamps into a voucher, list my-vouchers, and validate redeem codes', function (): void {
    $user = User::factory()->create(['stamps_count' => 5]);
    $token = app(JwtService::class)->generateToken($user);

    Voucher::create([
        'code' => 'NGOPIMALANG',
        'title' => 'Promo Ngopi Malang',
        'discount_amount' => 15000,
        'type' => 'public_redeem',
        'is_used' => false,
    ]);

    $claimRes = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/stamps/claim-voucher')
        ->assertCreated()
        ->assertJsonPath('stamps_count', 0)
        ->assertJsonPath('voucher.discount_amount', 65000);

    $voucherCode = $claimRes->json('voucher.code');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/my-vouchers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.code', $voucherCode);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson('/api/vouchers/validate', ['code' => 'NGOPIMALANG', 'subtotal' => 85000])
        ->assertOk()
        ->assertJsonPath('voucher.discount_amount', 15000);
});
