<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('searches domestic destinations through rajaongkir proxy', function () {
    config()->set('services.rajaongkir.key', 'test-api-key');
    config()->set('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1');

    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/destination/domestic-destination*' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                [
                    'id' => 46748,
                    'label' => 'KLOJEN, KLOJEN, MALANG, JAWA TIMUR, 65111',
                    'zip_code' => '65111',
                    'city_name' => 'MALANG',
                    'province_name' => 'JAWA TIMUR',
                ],
            ],
        ], 200),
    ]);

    $this->getJson('/api/shipping/destinations?search=malang')
        ->assertOk()
        ->assertJsonPath('data.0.id', '46748')
        ->assertJsonPath('data.0.zip_code', '65111');
});

test('calculates domestic shipping cost sorted by cheapest service', function () {
    config()->set('services.rajaongkir.key', 'test-api-key');
    config()->set('services.rajaongkir.base_url', 'https://rajaongkir.komerce.id/api/v1');
    config()->set('services.rajaongkir.origin_id', '46748');

    Http::fake([
        'https://rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
            'meta' => ['code' => 200, 'status' => 'success'],
            'data' => [
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'YES', 'description' => 'Yakin Esok Sampai', 'cost' => 47000, 'etd' => '1 day'],
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 17000, 'etd' => '1-2 day'],
            ],
        ], 200),
    ]);

    $this->postJson('/api/shipping/cost', [
        'destination_id' => '17473',
        'weight' => 400,
    ])
        ->assertOk()
        ->assertJsonPath('data.0.service', 'REG')
        ->assertJsonPath('data.0.cost', 17000)
        ->assertJsonPath('data.1.cost', 47000);
});

test('returns 503 when rajaongkir api key is missing', function () {
    config()->set('services.rajaongkir.key', '');

    $this->getJson('/api/shipping/destinations?search=jakarta')
        ->assertStatus(503);
});

test('order endpoint accepts calculated shipping cost', function () {
    $this->postJson('/api/orders', [
        'customer_name' => 'Budi Santoso',
        'customer_phone' => '081234567890',
        'customer_address' => 'Jakarta Selatan',
        'customer_postal_code' => '12190',
        'shipping_cost' => 17000,
        'source' => 'beranda',
        'items' => [
            ['name' => 'Arabika Gayo', 'grind' => 'Biji Utuh', 'weight' => '200g', 'price' => 58000, 'qty' => 2],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.shipping_cost', 17000)
        ->assertJsonPath('data.grand_total', 133000);
});
