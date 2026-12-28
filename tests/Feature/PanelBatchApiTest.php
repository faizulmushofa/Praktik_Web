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

test('admin can create and update full batch passport including mdpl, moisture, notes, scores, and 4-stage timeline', function () {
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
    $fakeThumb = UploadedFile::fake()->createWithContent('gayo.png', str_pad($minimalPng, 4096, "\0"));
    $fakeStageImg = UploadedFile::fake()->createWithContent('panen.png', str_pad($minimalPng, 4096, "\0"));

    $timelinePayload = [
        [
            'step' => '01',
            'date' => '01 Des 2026',
            'title' => '01. Panen Lereng Gayo',
            'desc' => 'Petik merah selektif 100% di kebun ketinggian tinggi.',
            'stats' => 'Brix: 23°, Sortir: 99% Lolos, PIC: Pak Arman',
            'image' => '/images/petikmerah.jpeg',
        ],
        [
            'step' => '02',
            'date' => '02–18 Des 2026',
            'title' => '02. Penjemuran Rumah Kaca',
            'desc' => 'Penjemuran lambat di para-para UV.',
            'stats' => 'Durasi: 16 Hari, Suhu: 29°C, Air: 11.4%',
            'image' => '/images/sangrai.jpeg',
        ],
        [
            'step' => '03',
            'date' => '20 Des 2026',
            'title' => '03. Sangrai Light-Medium',
            'desc' => 'Profil sangrai menjaga floral dan manis gula tebu.',
            'stats' => 'Profil: Light-Medium, Crack: 08m 30s, Drop: 204°C',
            'image' => '/images/sangrai.jpeg',
        ],
        [
            'step' => '04',
            'date' => '21 Des 2026',
            'title' => '04. Pengemasan Valve QR',
            'desc' => 'Resting 24 jam dan segel QR paspor.',
            'stats' => 'Degassing: 24 Jam, Valve: One-Way, Hub: Malang',
            'image' => '/images/arabica.jpeg',
        ],
    ];

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/batches', [
            'kode' => 'ANOM-01-GAY',
            'title' => 'Arabica Gayo — Batch #1',
            'short_title' => 'Gayo #1',
            'subtitle' => 'Paspor transparansi penuh kopi Gayo.',
            'price' => 95000,
            'stock_remaining' => 15,
            'stock_total' => 25,
            'status_type' => 'available',
            'lokasi' => 'Takengon, Aceh Tengah',
            'varietas' => 'Abyssinia / Ateng Super',
            'asal_kebun' => '1.400–1.600 mdpl',
            'kadar_air' => '11,4% Optimal',
            'tanggal_roasting' => '20 Des 2026',
            'puncak_rasa' => 's/d 20 Feb 2027',
            'takaran_tubruk' => '1,5 Sdm + 200ml Air 91°C',
            'takaran_barista' => 'Rasio 1:15 (V60 91°C)',
            'flavor_notes' => 'Floral Jasmine, Cane Sugar, Mandarin',
            'roaster_note' => 'Aroma melati lembut diikuti manis tebu bersih.',
            'roaster_verifier' => 'Head Roaster Kopi Anom',
            'scores' => json_encode([
                'Aroma' => 4.8,
                'Acidity' => 4.4,
                'Sweetness' => 4.6,
                'Body' => 3.9,
                'Clean Finish' => 4.7,
            ]),
            'timeline' => json_encode($timelinePayload),
            'thumbnail_file' => $fakeThumb,
            'timeline_images' => [0 => $fakeStageImg],
        ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonPath('data.kode', 'ANOM-01-GAY')
        ->assertJsonPath('data.asal_kebun', '1.400–1.600 mdpl')
        ->assertJsonPath('data.kadar_air', '11,4% Optimal');

    $batch = Batch::where('kode', 'ANOM-01-GAY')->firstOrFail();
    expect($batch->flavor_notes)->toBe(['Floral Jasmine', 'Cane Sugar', 'Mandarin'])
        ->and($batch->scores['Aroma'])->toBe(4.8)
        ->and($batch->timeline)->toHaveCount(4)
        ->and($batch->timeline[0]['title'])->toBe('01. Panen Lereng Gayo')
        ->and($batch->timeline[0]['stats'])->toBe(['Brix: 23°', 'Sortir: 99% Lolos', 'PIC: Pak Arman'])
        ->and($batch->timeline[0]['image'])->toStartWith('/storage/batches/')
        ->and($batch->thumbnail)->toStartWith('/storage/batches/');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/batches/ANOM-01-GAY', [
            '_method' => 'PUT',
            'kadar_air' => '11,2% Optimal',
            'roaster_note' => 'Catatan cupping diperbarui setelah resting 7 hari.',
            'flavor_notes' => 'Sweet Bergamot, Honey',
            'scores' => json_encode([
                'Aroma' => 4.9,
                'Acidity' => 4.5,
                'Sweetness' => 4.7,
                'Body' => 4.0,
                'Clean Finish' => 4.8,
            ]),
            'status_type' => 'archived',
        ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.is_archived', true)
        ->assertJsonPath('data.kadar_air', '11,2% Optimal')
        ->assertJsonPath('data.flavor_notes.0', 'Sweet Bergamot');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson('/api/batches/ANOM-01-GAY')
        ->assertOk();

    $this->assertDatabaseMissing('batches', ['kode' => 'ANOM-01-GAY']);
});
