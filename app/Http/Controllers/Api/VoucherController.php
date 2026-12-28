<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voucher;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoucherController extends Controller
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const REQUIRED_STAMPS = 5;

    private const STAMP_REWARD_DISCOUNT = 65000;

    public function __construct(
        private JwtService $jwtService,
    ) {}

    /**
     * Exchange 5 collected stamps for a personal free 200g coffee voucher.
     */
    public function claimVoucher(Request $request): JsonResponse
    {
        /** @var User $authUser */
        $authUser = $request->user();

        $voucher = DB::transaction(function () use ($authUser): Voucher {
            /** @var User $lockedUser */
            $lockedUser = User::whereKey($authUser->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedUser->stamps_count < self::REQUIRED_STAMPS) {
                throw ValidationException::withMessages([
                    'stamps' => ['Stempel Anda belum cukup. Kumpulkan minimal 5 stempel untuk menukar voucher gratis 200g.'],
                ]);
            }

            $lockedUser->stamps_count = 0;
            $lockedUser->save();

            $code = $this->generateUniqueStampCode();

            return Voucher::create([
                'code' => $code,
                'title' => 'Voucher Gratis 200g (5 Stempel)',
                'discount_amount' => self::STAMP_REWARD_DISCOUNT,
                'type' => Voucher::TYPE_STAMP_REWARD,
                'user_id' => $lockedUser->id,
                'is_used' => false,
                'used_at' => null,
                'expires_at' => null,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Selamat! 5 stempel berhasil ditukar menjadi Voucher Gratis 200g.',
            'stamps_count' => 0,
            'voucher' => $voucher,
            'data' => [
                'stamps_count' => 0,
                'voucher' => $voucher,
            ],
        ], 201);
    }

    /**
     * List authenticated user's unused vouchers.
     */
    public function myVouchers(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $vouchers = Voucher::query()
            ->where('user_id', $user->id)
            ->where('is_used', false)
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => $vouchers,
        ]);
    }

    /**
     * Validate a promo or personal stamp reward voucher code against an order subtotal.
     */
    public function validateVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'subtotal' => ['nullable', 'integer', 'min:0'],
        ]);

        $normalizedCode = strtoupper(trim($validated['code']));
        $subtotal = (int) ($validated['subtotal'] ?? 0);
        $voucher = Voucher::where('code', $normalizedCode)->first();

        if (! $voucher) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode voucher tidak ditemukan. Periksa kembali penulisan kode Anda.',
            ], 422);
        }

        if ($voucher->isExpired()) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode voucher ini sudah kedaluwarsa.',
            ], 422);
        }

        if ($voucher->is_used) {
            return response()->json([
                'valid' => false,
                'message' => 'Kode voucher ini sudah pernah digunakan.',
            ], 422);
        }

        if ($voucher->type === Voucher::TYPE_STAMP_REWARD) {
            $user = $this->resolveOptionalJwtUser($request);

            if (! $user) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Silakan login terlebih dahulu untuk menggunakan voucher hadiah stempel.',
                ], 422);
            }

            if ((int) $voucher->user_id !== (int) $user->id) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Voucher hadiah stempel ini hanya berlaku untuk akun pemiliknya.',
                ], 422);
            }
        }

        $effectiveDiscount = $subtotal > 0
            ? min($subtotal, (int) $voucher->discount_amount)
            : (int) $voucher->discount_amount;

        return response()->json([
            'valid' => true,
            'message' => "Voucher {$voucher->code} berhasil diterapkan.",
            'voucher' => $voucher,
            'discount_amount' => $effectiveDiscount,
        ]);
    }

    private function generateUniqueStampCode(): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= self::ALPHABET[random_int(0, $maxIndex)];
            }
            $candidate = 'ANOM-200G-'.$suffix;
        } while (Voucher::where('code', $candidate)->exists());

        return $candidate;
    }

    private function resolveOptionalJwtUser(Request $request): ?User
    {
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
