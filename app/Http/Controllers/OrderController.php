<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Order;
use App\Models\User;
use App\Models\Voucher;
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
        'diproses',
        'dikirim',
        'selesai',
    ];

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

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
     * Store a new order (supports web checkout, voucher redemption, and mobile checkout simulation).
     */
    public function store(Request $request): JsonResponse
    {
        $authenticatedUser = $this->resolveOptionalJwtUser($request);

        $this->normalizeMobileCheckoutInput($request, $authenticatedUser);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20'],
            'customer_address' => ['required', 'string', 'max:500'],
            'customer_postal_code' => ['required', 'string', 'max:10'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'courier' => ['nullable', 'string', 'max:60'],
            'estimated_arrival' => ['nullable', 'string', 'max:60'],
            'payment_method' => ['nullable', 'string', 'in:qris,va,cod'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
            'discount_amount' => ['nullable', 'integer', 'min:0'],
            'total' => ['nullable', 'integer', 'min:0'],
            'source' => ['nullable', 'string', 'in:beranda,batch,web,mobile'],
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

            $appliedVoucher = null;
            $discountAmount = 0;

            if (! empty($validated['voucher_code'])) {
                $normalizedCode = strtoupper(trim((string) $validated['voucher_code']));
                $appliedVoucher = Voucher::where('code', $normalizedCode)->lockForUpdate()->first();

                if (! $appliedVoucher) {
                    throw ValidationException::withMessages([
                        'voucher_code' => ['Kode voucher tidak ditemukan.'],
                    ]);
                }

                if ($appliedVoucher->isExpired()) {
                    throw ValidationException::withMessages([
                        'voucher_code' => ['Kode voucher ini sudah kedaluwarsa.'],
                    ]);
                }

                if ($appliedVoucher->is_used) {
                    throw ValidationException::withMessages([
                        'voucher_code' => ['Kode voucher ini sudah pernah digunakan.'],
                    ]);
                }

                if ($appliedVoucher->type === Voucher::TYPE_STAMP_REWARD) {
                    if (! $authenticatedUser || (int) $appliedVoucher->user_id !== (int) $authenticatedUser->id) {
                        throw ValidationException::withMessages([
                            'voucher_code' => ['Voucher hadiah stempel ini hanya berlaku untuk akun pemiliknya.'],
                        ]);
                    }
                }

                $discountAmount = min($subtotal, (int) $appliedVoucher->discount_amount);
            }

            $shippingCost = (int) ($validated['shipping_cost'] ?? 10000);
            $grandTotal = max(0, $subtotal + $shippingCost - $discountAmount);
            $isSimulatedCheckout = ! empty($validated['payment_method']);

            $invoiceNumber = $this->generateUniqueInvoiceNumber();
            $trackingNumber = $isSimulatedCheckout ? $this->generateSimulatedTrackingNumber() : null;
            $status = $isSimulatedCheckout ? 'diproses' : 'pending';
            $courier = $validated['courier'] ?? ($isSimulatedCheckout ? 'J&T Express' : null);

            $order = Order::create([
                'user_id' => $authenticatedUser?->id,
                'invoice_number' => $invoiceNumber,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'],
                'customer_address' => $validated['customer_address'],
                'customer_postal_code' => $validated['customer_postal_code'],
                'items' => $validated['items'],
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'discount_amount' => $discountAmount,
                'courier' => $courier,
                'payment_method' => $validated['payment_method'] ?? null,
                'voucher_code' => $appliedVoucher?->code,
                'tracking_number' => $trackingNumber,
                'estimated_arrival' => $validated['estimated_arrival'] ?? ($isSimulatedCheckout ? '2-3 hari kerja' : null),
                'grand_total' => $grandTotal,
                'status' => $status,
                'source' => $validated['source'] ?? ($isSimulatedCheckout ? 'mobile' : 'web'),
            ]);

            if ($appliedVoucher && $appliedVoucher->type === Voucher::TYPE_STAMP_REWARD) {
                $appliedVoucher->update([
                    'is_used' => true,
                    'used_at' => now(),
                ]);
            }

            return $order;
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

    private function normalizeMobileCheckoutInput(Request $request, ?User $authenticatedUser): void
    {
        $merge = [];

        if ($request->filled('shipping_address') && ! $request->filled('customer_address')) {
            $merge['customer_address'] = trim((string) $request->input('shipping_address'));

            if ($authenticatedUser) {
                if (! $request->filled('customer_name')) {
                    $merge['customer_name'] = $authenticatedUser->name;
                }
                if (! $request->filled('customer_phone')) {
                    $merge['customer_phone'] = $authenticatedUser->phone ?: '-';
                }
                if (! $request->filled('customer_postal_code')) {
                    $merge['customer_postal_code'] = '-';
                }
            }
        }

        if (is_array($request->input('items'))) {
            $normalizedItems = array_map(static function ($item) {
                if (is_array($item) && ! array_key_exists('qty', $item) && array_key_exists('quantity', $item)) {
                    $item['qty'] = $item['quantity'];
                }

                return $item;
            }, $request->input('items'));

            $merge['items'] = $normalizedItems;
        }

        if ($merge !== []) {
            $request->merge($merge);
        }
    }

    private function generateUniqueInvoiceNumber(): string
    {
        $datePart = now()->format('Ymd');
        $maxIndex = strlen(self::CODE_ALPHABET) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= self::CODE_ALPHABET[random_int(0, $maxIndex)];
            }
            $invoiceNumber = '#ANOM-'.$datePart.'-'.$suffix;
        } while (Order::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }

    private function generateSimulatedTrackingNumber(): string
    {
        return 'JP'.str_pad((string) random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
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
