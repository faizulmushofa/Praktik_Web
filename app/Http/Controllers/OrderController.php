<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Order;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const ALLOWED_STATUSES = [
        'pending',
        'paid',
        'processing',
        'shipped',
        'delivered',
        'cancelled',
    ];

    public function __construct(
        private JwtService $jwtService,
    ) {}

    /**
     * List orders for the authenticated user (or all orders when an admin passes ?all=1).
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Order::query()->latest();

        if (! ($user->isAdmin() && $request->boolean('all'))) {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'data' => $query->get(),
        ], 200);
    }

    /**
     * Store a new order (supports guest checkout and automatically attaches user_id when a valid Bearer JWT is sent).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_address' => ['required', 'string', 'max:500'],
            'customer_postal_code' => ['required', 'string', 'max:10'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'courier' => ['nullable', 'string', 'max:60'],
            'estimated_arrival' => ['nullable', 'string', 'max:60'],
            'source' => ['nullable', 'string', 'in:beranda,batch,web,mobile'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.name' => ['required', 'string', 'max:150'],
            'items.*.grind' => ['nullable', 'string', 'max:60'],
            'items.*.weight' => ['nullable', 'string', 'max:30'],
            'items.*.price' => ['required', 'integer', 'min:0'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.batch_code' => ['nullable', 'string', 'max:30'],
        ]);

        $authenticatedUser = $this->resolveOptionalJwtUser($request);

        $subtotal = 0;
        $batchQuantities = [];

        foreach ($validated['items'] as $item) {
            $subtotal += $item['price'] * $item['qty'];

            if (! empty($item['batch_code'])) {
                $batchCode = strtoupper(trim($item['batch_code']));
                $batchQuantities[$batchCode] = ($batchQuantities[$batchCode] ?? 0) + (int) $item['qty'];
            }
        }

        $order = DB::transaction(function () use ($validated, $subtotal, $batchQuantities, $authenticatedUser): Order {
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
                'user_id' => $authenticatedUser?->id,
                'invoice_number' => $invoiceNumber,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'customer_postal_code' => $validated['customer_postal_code'],
                'items' => $validated['items'],
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'courier' => $validated['courier'] ?? null,
                'tracking_number' => null,
                'estimated_arrival' => $validated['estimated_arrival'] ?? null,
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

    /**
     * Show a single order by ID or invoice number (accessible by its owner or an admin).
     */
    public function show(Request $request, string $invoice): JsonResponse
    {
        $order = $this->findOrderByIdentifier($invoice);

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        /** @var User $user */
        $user = $request->user();

        if (! $user->isAdmin() && ((int) $order->user_id !== (int) $user->id || $order->user_id === null)) {
            return response()->json([
                'message' => 'Forbidden. Anda tidak memiliki akses ke pesanan ini.',
            ], 403);
        }

        return response()->json([
            'data' => $order,
        ], 200);
    }

    /**
     * Admin endpoint to update order fulfillment status, courier, tracking number (resi), and estimated arrival.
     */
    public function update(Request $request, string $invoice): JsonResponse
    {
        $order = $this->findOrderByIdentifier($invoice);

        if (! $order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'required', 'string', 'in:'.implode(',', self::ALLOWED_STATUSES)],
            'courier' => ['sometimes', 'nullable', 'string', 'max:60'],
            'tracking_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'estimated_arrival' => ['sometimes', 'nullable', 'string', 'max:60'],
        ]);

        $order->update($validated);

        return response()->json([
            'message' => 'Pesanan berhasil diperbarui.',
            'data' => $order->fresh(),
        ], 200);
    }

    private function findOrderByIdentifier(string $identifier): ?Order
    {
        $trimmed = trim($identifier);

        if (ctype_digit($trimmed)) {
            $byId = Order::find((int) $trimmed);
            if ($byId) {
                return $byId;
            }
        }

        $normalized = ltrim($trimmed, '#');

        return Order::whereIn('invoice_number', [$trimmed, $normalized, '#'.$normalized])->first();
    }

    private function resolveOptionalJwtUser(Request $request): ?User
    {
        if ($request->user() instanceof User) {
            return $request->user();
        }

        $token = $request->bearerToken();
        if (! is_string($token) || trim($token) === '') {
            return null;
        }

        $payload = $this->jwtService->verifyToken($token);
        if ($payload === null || ! isset($payload['sub'])) {
            return null;
        }

        return User::find($payload['sub']);
    }
}
