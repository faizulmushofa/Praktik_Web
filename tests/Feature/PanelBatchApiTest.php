<?php

use App\Models\Batch;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('guest cannot access panel batches spa shell', function () {
    $this->get('/panel/batches')
        ->assertRedirect('/login');
});

test('admin can access panel batches spa shell and manage batches with image upload via api', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $token = app(JwtService::class)->generateToken($admin);

    $this->actingAs($admin)
        ->get('/panel/batches')
        ->assertOk()
        ->assertSee('Kelola Batch');

    $minimalPng = (string) base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
        true,
    );
    $fakeImage = UploadedFile::fake()->createWithContent('gayo.png', str_pad($minimalPng, 4096, "\0"));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/batches', [
            'kode' => 'ANOM-01-GAY',
            'title' => 'Arabica Gayo — Batch #1',
            'short_title' => 'Gayo #1',
            'price' => 95000,
            'stock_remaining' => 15,
            'stock_total' => 25,
            'status_type' => 'available',
            'lokasi' => 'Takengon, Aceh Tengah',
            'thumbnail_file' => $fakeImage,
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.kode', 'ANOM-01-GAY');

    $batch = Batch::where('kode', 'ANOM-01-GAY')->firstOrFail();
    expect($batch->is_active)->toBeTrue()
        ->and($batch->thumbnail)->toStartWith('/storage/batches/');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->putJson('/api/batches/ANOM-01-GAY', [
            'title' => 'Arabica Gayo — Batch #1 (Arsip)',
            'status_type' => 'archived',
        ])
        ->assertOk()
        ->assertJsonPath('data.is_archived', true)
        ->assertJsonPath('data.stock_remaining', 0);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson('/api/batches/ANOM-01-GAY')
        ->assertOk();

    $this->assertDatabaseMissing('batches', ['kode' => 'ANOM-01-GAY']);
});
