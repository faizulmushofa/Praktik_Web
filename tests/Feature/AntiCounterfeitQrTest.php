<?php

use App\Models\Batch;
use App\Models\ProductCode;
use App\Models\User;
use App\Services\JwtService;
use Database\Seeders\BatchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can generate unique anti-counterfeit qr codes without ambiguous chars and render print sticker sheet', function () {
    $this->seed(BatchSeeder::class);
    $admin = User::factory()->admin()->create();
    $token = app(JwtService::class)->generateToken($admin);
    $batch = Batch::where('kode', 'ANOM-04-ARG')->firstOrFail();

    $genResponse = $this->withToken($token)
        ->postJson("/api/batches/{$batch->id}/qr/generate", [
            'quantity' => 12,
        ])
        ->assertCreated()
        ->assertJsonPath('generated_count', 12)
        ->assertJsonPath('total_codes_count', 12);

    $codes = $genResponse->json('codes');
    expect($codes)->toHaveCount(12);

    foreach ($codes as $code) {
        expect($code)->toMatch('/^ANOM-04-ARG-[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{5}$/');
    }

    $printPage = $this->actingAs($admin)
        ->get("/admin/batches/{$batch->id}/qr/print")
        ->assertOk()
        ->assertSee('KOPI ANOM')
        ->assertSee('qrcode.min.js', false)
        ->assertSee('window.print()', false)
        ->assertSee('/verify/'.$codes[0], false);

    expect((string) $printPage->getContent())->toContain($codes[0]);
});

test('public /verify/{unique_code} increments scan count and redirects phone camera to batch passport', function () {
    $this->seed(BatchSeeder::class);
    $batch = Batch::where('kode', 'ANOM-04-ARG')->firstOrFail();

    $productCode = ProductCode::create([
        'batch_id' => $batch->id,
        'unique_code' => 'ANOM-04-ARG-7K9P2',
    ]);

    $this->get('/verify/ANOM-04-ARG-7K9P2')
        ->assertRedirect(url('/batch?kode=ANOM-04-ARG'));

    expect($productCode->fresh()->scan_count)->toBe(1);

    $this->get('/verify/ANOM-04-ARG-ZZZZZ')->assertNotFound();
});

test('mobile qr verify endpoint handles invalid, guest, first-time claim, already_owned, duplicate_warning, and max 5 stamps', function () {
    $this->seed(BatchSeeder::class);
    $batch = Batch::where('kode', 'ANOM-04-ARG')->firstOrFail();

    $userA = User::factory()->create(['stamps_count' => 0]);
    $userB = User::factory()->create(['stamps_count' => 0]);
    $tokenA = app(JwtService::class)->generateToken($userA);
    $tokenB = app(JwtService::class)->generateToken($userB);

    $codeRecord = ProductCode::create([
        'batch_id' => $batch->id,
        'unique_code' => 'ANOM-04-ARG-7K9P2',
    ]);

    // 1) Invalid code
    $this->postJson('/api/qr/verify', [
        'code' => 'https://kopianom.my.id/verify/NOT-EXIST-99999',
    ])
        ->assertOk()
        ->assertJsonPath('status', 'invalid');

    // 2) Guest scan (valid full URL) -> verified_guest, increments scan_count without claiming
    $this->postJson('/api/qr/verify', [
        'code' => 'https://kopianom.my.id/verify/ANOM-04-ARG-7K9P2',
    ])
        ->assertOk()
        ->assertJsonPath('status', 'verified_guest')
        ->assertJsonPath('scan_count', 1)
        ->assertJsonPath('batch.kode', 'ANOM-04-ARG');

    expect($codeRecord->fresh()->claimed_by_user_id)->toBeNull();

    // 3) First-time authenticated claim by User A (full URL) -> verified_first_time & +1 stamp
    $this->withToken($tokenA)
        ->postJson('/api/qr/verify', [
            'code' => 'https://kopianom.my.id/verify/ANOM-04-ARG-7K9P2',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'verified_first_time')
        ->assertJsonPath('stamps_count', 1)
        ->assertJsonPath('scan_count', 2)
        ->assertJsonPath('batch.kode', 'ANOM-04-ARG');

    expect($userA->fresh()->stamps_count)->toBe(1)
        ->and($codeRecord->fresh()->claimed_by_user_id)->toBe($userA->id)
        ->and($codeRecord->fresh()->claimed_at)->not->toBeNull();

    // 4) Re-scan by same User A -> already_owned, no extra stamp
    $this->withToken($tokenA)
        ->postJson('/api/qr/verify', [
            'code' => 'ANOM-04-ARG-7K9P2',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'already_owned')
        ->assertJsonPath('stamps_count', 1)
        ->assertJsonPath('scan_count', 3);

    expect($userA->fresh()->stamps_count)->toBe(1);

    // 5) Scan by ANOTHER User B -> duplicate_warning
    $this->withToken($tokenB)
        ->postJson('/api/qr/verify', [
            'code' => 'https://kopianom.my.id/verify/ANOM-04-ARG-7K9P2',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'duplicate_warning')
        ->assertJsonPath('scan_count', 4);

    expect($userB->fresh()->stamps_count)->toBe(0);

    // 6) Verify stamps_count caps at 5 maximum
    $userA->update(['stamps_count' => 5]);
    ProductCode::create([
        'batch_id' => $batch->id,
        'unique_code' => 'ANOM-04-ARG-MAX55',
    ]);

    $this->withToken($tokenA)
        ->postJson('/api/qr/verify', ['code' => 'ANOM-04-ARG-MAX55'])
        ->assertOk()
        ->assertJsonPath('status', 'verified_first_time')
        ->assertJsonPath('stamps_count', 5);

    // 7) GET /api/my-stamps returns stamps_count and claimed product_codes list
    $this->withToken($tokenA)
        ->getJson('/api/my-stamps')
        ->assertOk()
        ->assertJsonPath('stamps_count', 5)
        ->assertJsonCount(2, 'product_codes')
        ->assertJsonPath('product_codes.0.batch_name', $batch->title);
});
