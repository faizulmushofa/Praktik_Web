<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductCode;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QrVerificationController extends Controller
{
    private const MAX_STAMPS = 5;

    public function __construct(
        private JwtService $jwtService,
    ) {}

    /**
     * Verify a physical pouch's unique QR code and optionally claim a loyalty stamp for an authenticated user.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:500'],
        ]);

        $extractedCode = $this->extractUniqueCode($validated['code']);

        if ($extractedCode === '') {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Kode QR tidak valid atau tidak terdaftar di sistem resmi Kopi Anom.',
                'unique_code' => '',
            ], 200);
        }

        $exists = ProductCode::where('unique_code', $extractedCode)->exists();

        if (! $exists) {
            return response()->json([
                'status' => 'invalid',
                'message' => 'Kode QR tidak terdaftar. Waspada produk tiruan yang bukan keluaran resmi Kopi Anom.',
                'unique_code' => $extractedCode,
            ], 200);
        }

        $authenticatedUser = $this->resolveOptionalJwtUser($request);

        $result = DB::transaction(function () use ($extractedCode, $authenticatedUser): array {
            /** @var ProductCode $productCode */
            $productCode = ProductCode::with('batch')
                ->where('unique_code', $extractedCode)
                ->lockForUpdate()
                ->firstOrFail();

            $productCode->increment('scan_count');
            $productCode->refresh();

            // Unclaimed pouch
            if ($productCode->claimed_by_user_id === null) {
                if ($authenticatedUser instanceof User) {
                    /** @var User $lockedUser */
                    $lockedUser = User::whereKey($authenticatedUser->id)->lockForUpdate()->firstOrFail();

                    $claimedAt = now();
                    $newStamps = min(self::MAX_STAMPS, ((int) $lockedUser->stamps_count) + 1);

                    $productCode->update([
                        'claimed_by_user_id' => $lockedUser->id,
                        'claimed_at' => $claimedAt,
                    ]);

                    $lockedUser->update([
                        'stamps_count' => $newStamps,
                    ]);

                    return [
                        'status' => 'verified_first_time',
                        'message' => 'Keaslian kemasan Kopi Anom terverifikasi! Stempel berhasil diklaim ke akunmu.',
                        'unique_code' => $productCode->unique_code,
                        'scan_count' => (int) $productCode->scan_count,
                        'claimed_at' => $claimedAt->toISOString(),
                        'stamps_count' => $newStamps,
                        'max_stamps' => self::MAX_STAMPS,
                        'batch' => $productCode->batch,
                    ];
                }

                return [
                    'status' => 'verified_guest',
                    'message' => 'Keaslian kemasan Kopi Anom terverifikasi. Masuk ke akunmu untuk mengklaim stempel.',
                    'unique_code' => $productCode->unique_code,
                    'scan_count' => (int) $productCode->scan_count,
                    'claimed_at' => null,
                    'stamps_count' => null,
                    'max_stamps' => self::MAX_STAMPS,
                    'batch' => $productCode->batch,
                ];
            }

            // Already claimed by the same authenticated user
            if ($authenticatedUser instanceof User && (int) $productCode->claimed_by_user_id === (int) $authenticatedUser->id) {
                $freshUser = User::find($authenticatedUser->id);

                return [
                    'status' => 'already_owned',
                    'message' => 'Kemasan asli ini sudah pernah kamu klaim sebelumnya.',
                    'unique_code' => $productCode->unique_code,
                    'scan_count' => (int) $productCode->scan_count,
                    'claimed_at' => $productCode->claimed_at?->toISOString(),
                    'stamps_count' => (int) ($freshUser?->stamps_count ?? $authenticatedUser->stamps_count ?? 0),
                    'max_stamps' => self::MAX_STAMPS,
                    'batch' => $productCode->batch,
                ];
            }

            // Already claimed by a different user -> duplicate / counterfeit warning
            return [
                'status' => 'duplicate_warning',
                'warning' => 'PERINGATAN KEAMANAN: Kode QR ini sudah pernah diklaim oleh pengguna lain. Waspada kemasan bekas atau produk tiruan!',
                'message' => 'Kode QR ini sudah pernah diklaim oleh pengguna lain.',
                'unique_code' => $productCode->unique_code,
                'scan_count' => (int) $productCode->scan_count,
                'claimed_at' => $productCode->claimed_at?->toISOString(),
                'batch' => $productCode->batch,
            ];
        });

        return response()->json($result, 200);
    }

    /**
     * Return the authenticated user's current stamps_count and claimed product_codes history.
     */
    public function myStamps(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $claimedCodes = ProductCode::with('batch')
            ->where('claimed_by_user_id', $user->id)
            ->orderByDesc('claimed_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ProductCode $item): array => [
                'id' => $item->id,
                'unique_code' => $item->unique_code,
                'batch_id' => $item->batch_id,
                'batch_kode' => $item->batch?->kode,
                'batch_name' => $item->batch?->title,
                'short_title' => $item->batch?->short_title,
                'thumbnail_url' => $item->batch?->thumbnail_url,
                'scan_count' => (int) $item->scan_count,
                'claimed_at' => $item->claimed_at?->toISOString(),
            ])
            ->values();

        return response()->json([
            'stamps_count' => (int) ($user->stamps_count ?? 0),
            'max_stamps' => self::MAX_STAMPS,
            'product_codes' => $claimedCodes,
        ], 200);
    }

    /**
     * Extract the trailing unique code segment from either a raw code or a full /verify/{code} URL.
     */
    private function extractUniqueCode(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (str_contains($trimmed, '/')) {
            $path = (string) (parse_url($trimmed, PHP_URL_PATH) ?? $trimmed);
            $segments = array_values(array_filter(explode('/', trim($path, '/')), fn (string $s): bool => $s !== ''));
            $trimmed = $segments !== [] ? (string) end($segments) : '';
        } else {
            // Strip accidental query string if sent without slashes
            $trimmed = explode('?', $trimmed, 2)[0];
        }

        return strtoupper(trim(urldecode($trimmed)));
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
