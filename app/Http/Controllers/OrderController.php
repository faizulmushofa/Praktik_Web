<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::latest()->get();

        return response()->json([
            'data' => $orders,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_address' => ['required', 'string', 'max:500'],
            'customer_postal_code' => ['required', 'string', 'max:10'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'source' => ['nullable', 'string', 'in:beranda,batch,web'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.grind' => ['nullable', 'string', 'max:60'],
            'items.*.weight' => ['nullable', 'string', 'max:30'],
            'items.*.price' => ['required', 'integer', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.batch_code' => ['nullable', 'string', 'max:30'],
        ]);

        $subtotal = 0;
        $batchQuantities = [];

        foreach ($validated['items'] as $item) {
            $subtotal += $item['price'] * $item['qty'];

            if (! empty($item['batch_code'])) {
                $batchCode = strtoupper(trim($item['batch_code']));
                $batchQuantities[$batchCode] = ($batchQuantities[$batchCode] ?? 0) + (int) $item['qty'];
            }
        }

        $order = DB::transaction(function () use ($validated, $subtotal, $batchQuantities): Order {
            foreach ($batchQuantities as $batchCode => $totalQty) {
                $batch = Batch::where('kode', $batchCode)->lockForUpdate()->first();

                if (! $batch) {
                    throw ValidationException::withMessages([
                        'items' => ["Kode batch {$batchCode} tidak ditemukan."],
                    ]);
                }

                if ($batch->stock_remaining < $totalQty) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok batch {$batchCode} tidak mencukupi (tersisa {$batch->stock_remaining} kemasan)."],
                    ]);
                }

                $batch->decrement('stock_remaining', $totalQty);
            }

            $shippingCost = (int) ($validated['shipping_cost'] ?? 10000);
            $grandTotal = $subtotal + $shippingCost;
            $prefix = ($validated['source'] ?? 'web') === 'batch' ? '#ANM-B' : '#ANM-';

            do {
                $invoiceNumber = $prefix.random_int(1000, 9999);
            } while (Order::where('invoice_number', $invoiceNumber)->exists());

            return Order::create([
                'invoice_number' => $invoiceNumber,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'customer_postal_code' => $validated['customer_postal_code'],
                'items' => $validated['items'],
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'status' => 'pending',
                'source' => $validated['source'] ?? 'web',
            ]);
        });

        return response()->json([
            'message' => 'Pesanan berhasil dibuat.',
            'data' => $order,
        ], 201);
    }

    public function show(string $invoice): JsonResponse
    {
        $normalized = ltrim(trim($invoice), '#');
        $order = Order::whereIn('invoice_number', [$invoice, $normalized, '#'.$normalized])->first();

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $order,
        ], 200);
    }
}
