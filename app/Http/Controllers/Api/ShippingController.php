<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class ShippingController extends Controller
{
    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $apiKey = (string) config('services.rajaongkir.key');
        $baseUrl = rtrim((string) config('services.rajaongkir.base_url'), '/');

        if ($apiKey === '') {
            return response()->json([
                'message' => 'Layanan cek ongkir belum dikonfigurasi.',
            ], 503);
        }

        try {
            $response = Http::connectTimeout(3)
                ->timeout(8)
                ->withHeaders([
                    'key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get("{$baseUrl}/destination/domestic-destination", [
                    'search' => $validated['search'],
                    'limit' => 10,
                ]);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Gagal menghubungi layanan lokasi pengiriman.',
            ], 502);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Layanan lokasi pengiriman sedang tidak tersedia.',
            ], 502);
        }

        $items = collect($response->json('data', []))
            ->filter(fn (mixed $item): bool => is_array($item) && isset($item['id'], $item['label']))
            ->map(fn (array $item): array => [
                'id' => (string) $item['id'],
                'label' => (string) $item['label'],
                'zip_code' => (string) ($item['zip_code'] ?? ''),
                'city_name' => (string) ($item['city_name'] ?? ''),
                'province_name' => (string) ($item['province_name'] ?? ''),
            ])
            ->values();

        return response()->json([
            'data' => $items,
        ], 200);
    }

    public function cost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => ['required', 'string', 'max:20'],
            'weight' => ['required', 'integer', 'min:1', 'max:30000'],
            'courier' => ['nullable', 'string', 'max:60'],
        ]);

        $apiKey = (string) config('services.rajaongkir.key');
        $baseUrl = rtrim((string) config('services.rajaongkir.base_url'), '/');
        $originId = (string) config('services.rajaongkir.origin_id', '46748');

        if ($apiKey === '') {
            return response()->json([
                'message' => 'Layanan cek ongkir belum dikonfigurasi.',
            ], 503);
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(10)
                ->withHeaders([
                    'key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/calculate/domestic-cost", [
                    'origin' => $originId,
                    'destination' => $validated['destination_id'],
                    'weight' => (int) $validated['weight'],
                    'courier' => $validated['courier'] ?? 'jne:jnt:sicepat:pos',
                ]);
        } catch (Throwable) {
            return response()->json([
                'message' => 'Gagal menghubungi layanan hitung ongkir.',
            ], 502);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Gagal menghitung ongkir untuk tujuan tersebut.',
            ], 502);
        }

        $services = collect($response->json('data', []))
            ->filter(fn (mixed $item): bool => is_array($item) && isset($item['cost'], $item['service']))
            ->map(fn (array $item): array => [
                'name' => (string) ($item['name'] ?? ''),
                'code' => (string) ($item['code'] ?? ''),
                'service' => (string) $item['service'],
                'description' => (string) ($item['description'] ?? ''),
                'cost' => (int) $item['cost'],
                'etd' => (string) ($item['etd'] ?? ''),
            ])
            ->sortBy('cost')
            ->values();

        return response()->json([
            'data' => $services,
        ], 200);
    }
}
