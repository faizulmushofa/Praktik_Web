<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\ProductCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchQrController extends Controller
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const SUFFIX_LENGTH = 5;

    /**
     * Generate unique per-pouch QR codes for the specified batch.
     */
    public function generate(Request $request, int|string $batchId): JsonResponse|RedirectResponse
    {
        $batch = $this->resolveBatch($batchId);

        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $defaultQuantity = (int) ($batch->stock_total ?: $batch->stock_remaining ?: 20);
        $quantity = isset($validated['quantity'])
            ? (int) $validated['quantity']
            : max(1, $defaultQuantity);

        $createdCodes = DB::transaction(function () use ($batch, $quantity): array {
            $existing = ProductCode::where('batch_id', $batch->id)
                ->pluck('unique_code')
                ->flip()
                ->all();

            $generated = [];
            $now = now();
            $alphabetMax = strlen(self::CODE_ALPHABET) - 1;

            while (count($generated) < $quantity) {
                $suffix = '';
                for ($i = 0; $i < self::SUFFIX_LENGTH; $i++) {
                    $suffix .= self::CODE_ALPHABET[random_int(0, $alphabetMax)];
                }

                $candidate = "{$batch->kode}-{$suffix}";

                if (isset($existing[$candidate]) || ProductCode::where('unique_code', $candidate)->exists()) {
                    continue;
                }

                $existing[$candidate] = true;
                $generated[] = [
                    'batch_id' => $batch->id,
                    'unique_code' => $candidate,
                    'claimed_by_user_id' => null,
                    'claimed_at' => null,
                    'scan_count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            ProductCode::insert($generated);

            return array_column($generated, 'unique_code');
        });

        $totalCodes = ProductCode::where('batch_id', $batch->id)->count();
        $printUrl = route('admin.batches.qr.print', ['batch' => $batch->id]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Berhasil membuat {$quantity} kode QR unik untuk batch {$batch->kode}.",
                'batch_id' => $batch->id,
                'batch_kode' => $batch->kode,
                'generated_count' => count($createdCodes),
                'total_codes_count' => $totalCodes,
                'print_url' => $printUrl,
                'codes' => $createdCodes,
            ], 201);
        }

        return redirect()
            ->to($printUrl)
            ->with('status', "Berhasil membuat {$quantity} stiker QR unik baru untuk {$batch->kode}.");
    }

    /**
     * Render the 4-column A4/A3 printable QR sticker sheet for a batch.
     */
    public function print(int|string $batchId): View
    {
        $batch = $this->resolveBatch($batchId);
        $codes = $batch->productCodes()
            ->with('claimer:id,name,email')
            ->oldest('id')
            ->get();

        return view('admin.print-qr', [
            'batch' => $batch,
            'codes' => $codes,
            'defaultQuantity' => max(1, (int) ($batch->stock_total ?: $batch->stock_remaining ?: 20)),
        ]);
    }

    /**
     * Public fallback when a user scans the physical sticker with a regular phone camera.
     */
    public function redirectVerify(string $uniqueCode): RedirectResponse
    {
        $normalized = strtoupper(trim($uniqueCode));
        $productCode = ProductCode::with('batch')->where('unique_code', $normalized)->first();

        if (! $productCode || ! $productCode->batch) {
            abort(404, 'Kode QR kemasan tidak ditemukan.');
        }

        $productCode->increment('scan_count');

        return redirect()->to(url('/batch?kode='.urlencode($productCode->batch->kode)));
    }

    private function resolveBatch(int|string $identifier): Batch
    {
        $trimmed = trim((string) $identifier);

        if (ctype_digit($trimmed)) {
            $byId = Batch::find((int) $trimmed);
            if ($byId) {
                return $byId;
            }
        }

        return Batch::where('kode', strtoupper($trimmed))->firstOrFail();
    }
}
