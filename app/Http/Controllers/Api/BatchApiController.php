<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BatchApiController extends Controller
{
    public function index(): JsonResponse
    {
        $batches = Batch::latest('id')->get();

        return response()->json([
            'data' => $batches,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('kode'))) {
            $request->merge([
                'kode' => strtoupper(trim($request->input('kode'))),
            ]);
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:batches,kode'],
            'tab_label' => ['nullable', 'string', 'max:100'],
            'quick_pick' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'is_archived' => ['nullable', 'boolean'],
            'status_type' => ['required', 'string', 'in:available,limited,fermenting,archived'],
            'badge_text' => ['nullable', 'string', 'max:120'],
            'stock_badge' => ['nullable', 'string', 'max:120'],
            'stock_remaining' => ['required', 'integer', 'min:0'],
            'stock_total' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'integer', 'min:0'],
            'price_label' => ['nullable', 'string', 'max:60'],
            'preorder_notice' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:150'],
            'short_title' => ['nullable', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'varietas' => ['nullable', 'string', 'max:100'],
            'asal_kebun' => ['nullable', 'string', 'max:80'],
            'kadar_air' => ['nullable', 'string', 'max:50'],
            'tanggal_roasting' => ['nullable', 'string', 'max:60'],
            'puncak_rasa' => ['nullable', 'string', 'max:60'],
            'thumbnail' => ['nullable', 'string', 'max:255'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status_tahap_5' => ['nullable', 'string', 'max:150'],
            'tahap_5_desc' => ['nullable', 'string'],
            'takaran_tubruk' => ['nullable', 'string', 'max:100'],
            'takaran_barista' => ['nullable', 'string', 'max:100'],
            'flavor_title' => ['nullable', 'string', 'max:120'],
            'flavor_notes' => ['nullable', 'array'],
            'roaster_note' => ['nullable', 'string'],
            'roaster_verifier' => ['nullable', 'string', 'max:100'],
            'scores' => ['nullable', 'array'],
            'timeline' => ['nullable', 'array'],
        ], Product::imageValidationMessages());

        $kode = strtoupper(trim($validated['kode']));
        $statusType = $validated['status_type'];
        $isArchived = array_key_exists('is_archived', $validated) && $validated['is_archived'] !== null
            ? (bool) $validated['is_archived']
            : ($statusType === 'archived');
        $isActive = array_key_exists('is_active', $validated) && $validated['is_active'] !== null
            ? (bool) $validated['is_active']
            : (! $isArchived);
        $quickPick = array_key_exists('quick_pick', $validated) && $validated['quick_pick'] !== null
            ? (bool) $validated['quick_pick']
            : (! $isArchived);

        $shortTitle = ($validated['short_title'] ?? null) ?: $validated['title'];
        $roastDate = ($validated['tanggal_roasting'] ?? null) ?: now()->translatedFormat('d M Y');
        $stockRemaining = (int) $validated['stock_remaining'];
        $stockTotal = (int) $validated['stock_total'];
        $price = (int) $validated['price'];

        $thumbnailUrl = ($validated['thumbnail'] ?? null) ?: '/images/arabica.jpeg';
        if ($request->hasFile('thumbnail_file')) {
            $storedPath = (string) $request->file('thumbnail_file')->store('batches', 'public');
            $thumbnailUrl = '/storage/'.$storedPath;
        }

        $batch = Batch::create([
            'kode' => $kode,
            'tab_label' => ($validated['tab_label'] ?? null) ?: "{$kode}: {$shortTitle}",
            'quick_pick' => $quickPick,
            'is_active' => $isActive,
            'is_archived' => $isArchived,
            'status_type' => $statusType,
            'badge_text' => ($validated['badge_text'] ?? null) ?: $this->resolveBadgeText($statusType, $kode),
            'stock_badge' => ($validated['stock_badge'] ?? null) ?: $this->resolveStockBadge($statusType, $stockRemaining, $stockTotal),
            'stock_remaining' => $stockRemaining,
            'stock_total' => $stockTotal,
            'price' => $price,
            'price_label' => ($validated['price_label'] ?? null) ?: ('Rp '.number_format($price, 0, ',', '.').' / 200g'),
            'preorder_notice' => $validated['preorder_notice'] ?? null,
            'title' => $validated['title'],
            'short_title' => $shortTitle,
            'subtitle' => ($validated['subtitle'] ?? null) ?: 'Kopi satu desa dari lereng Malang. Lima tahap kendali mutu, satu perjalanan yang bisa kamu telusuri.',
            'lokasi' => ($validated['lokasi'] ?? null) ?: 'Kab. Malang, Jawa Timur',
            'varietas' => ($validated['varietas'] ?? null) ?: 'Single Origin Malang',
            'asal_kebun' => ($validated['asal_kebun'] ?? null) ?: '900–1.200 mdpl',
            'kadar_air' => ($validated['kadar_air'] ?? null) ?: '11,5% Optimal',
            'tanggal_roasting' => $roastDate,
            'puncak_rasa' => ($validated['puncak_rasa'] ?? null) ?: ($isArchived ? 'Selesai (Habis)' : '60 Hari dari Tanggal Sangrai'),
            'thumbnail' => $thumbnailUrl,
            'status_tahap_5' => ($validated['status_tahap_5'] ?? null) ?: ($isArchived ? 'ARSIP BATCH: TELAH HABIS TERJUAL' : 'STATUS SAAT INI: MASA PUNCAK AROMA'),
            'tahap_5_desc' => ($validated['tahap_5_desc'] ?? null) ?: ($isArchived
                ? 'Seluruh stok batch ini telah habis terjual.'
                : 'Kopimu sedang berada di usia emas penyeduhan. Simpan rapat kemasan one-way valve di suhu ruang sejuk.'),
            'takaran_tubruk' => ($validated['takaran_tubruk'] ?? null) ?: '1,5 Sdm + 200ml Air 92°C',
            'takaran_barista' => ($validated['takaran_barista'] ?? null) ?: 'Rasio 1:15 (15g : 225ml)',
            'flavor_title' => ($validated['flavor_title'] ?? null) ?: "Karakter Seduh {$shortTitle}",
            'flavor_notes' => $validated['flavor_notes'] ?? ['Petik Merah', 'Clean Finish', 'Fresh Roast'],
            'roaster_note' => ($validated['roaster_note'] ?? null) ?: 'Disangrai segar dalam micro-batch untuk menonjolkan karakter alami kopi lereng Malang.',
            'roaster_verifier' => ($validated['roaster_verifier'] ?? null) ?: 'Head Roaster Kopi Anom',
            'scores' => $validated['scores'] ?? [
                'Aroma' => 4.5,
                'Acidity' => 4.0,
                'Sweetness' => 4.4,
                'Body' => 4.2,
                'Clean Finish' => 4.5,
            ],
            'timeline' => array_key_exists('timeline', $validated) && is_array($validated['timeline'])
                ? $validated['timeline']
                : $this->defaultTimeline($roastDate, $thumbnailUrl),
        ]);

        return response()->json([
            'message' => 'Batch berhasil dibuat.',
            'data' => $batch,
        ], 201);
    }

    public function show(string $kode): JsonResponse
    {
        $batch = Batch::where('kode', strtoupper(trim($kode)))->first();

        if (! $batch) {
            return response()->json([
                'message' => 'Batch tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $batch,
        ], 200);
    }

    public function update(Request $request, string $kode): JsonResponse
    {
        $batch = Batch::where('kode', strtoupper(trim($kode)))->first();

        if (! $batch) {
            return response()->json([
                'message' => 'Batch tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'tab_label' => ['sometimes', 'required', 'string', 'max:100'],
            'quick_pick' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'is_archived' => ['sometimes', 'boolean'],
            'status_type' => ['sometimes', 'required', 'string', 'in:available,limited,fermenting,archived'],
            'badge_text' => ['sometimes', 'required', 'string', 'max:120'],
            'stock_badge' => ['sometimes', 'required', 'string', 'max:120'],
            'stock_remaining' => ['sometimes', 'required', 'integer', 'min:0'],
            'stock_total' => ['sometimes', 'required', 'integer', 'min:1'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'price_label' => ['nullable', 'string', 'max:60'],
            'preorder_notice' => ['nullable', 'string', 'max:255'],
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'short_title' => ['sometimes', 'required', 'string', 'max:100'],
            'subtitle' => ['sometimes', 'required', 'string'],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:120'],
            'varietas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'tanggal_roasting' => ['sometimes', 'nullable', 'string', 'max:60'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], Product::imageValidationMessages());

        unset($validated['thumbnail_file']);

        if ($request->hasFile('thumbnail_file')) {
            $this->deleteStoredThumbnail($batch->thumbnail);
            $storedPath = (string) $request->file('thumbnail_file')->store('batches', 'public');
            $validated['thumbnail'] = '/storage/'.$storedPath;
        }

        $statusType = $validated['status_type'] ?? $batch->status_type;
        $stockTotal = (int) ($validated['stock_total'] ?? $batch->stock_total);
        $stockRemaining = (int) ($validated['stock_remaining'] ?? $batch->stock_remaining);

        if (isset($validated['status_type'])) {
            $isArchived = $statusType === 'archived';
            $validated['is_archived'] ??= $isArchived;
            $validated['is_active'] ??= ! $isArchived;
            $validated['quick_pick'] ??= ! $isArchived;
            if ($isArchived && ! isset($validated['stock_remaining'])) {
                $stockRemaining = 0;
                $validated['stock_remaining'] = 0;
            }
            $validated['badge_text'] ??= $this->resolveBadgeText($statusType, $batch->kode);
        }

        if (isset($validated['status_type']) || isset($validated['stock_remaining']) || isset($validated['stock_total'])) {
            $validated['stock_badge'] ??= $this->resolveStockBadge($statusType, $stockRemaining, $stockTotal);
        }

        if (isset($validated['price']) && ! isset($validated['price_label'])) {
            $validated['price_label'] = 'Rp '.number_format((int) $validated['price'], 0, ',', '.').' / 200g';
        }

        $batch->update($validated);

        return response()->json([
            'message' => 'Batch berhasil diperbarui.',
            'data' => $batch,
        ], 200);
    }

    public function destroy(string $kode): JsonResponse
    {
        $batch = Batch::where('kode', strtoupper(trim($kode)))->first();

        if (! $batch) {
            return response()->json([
                'message' => 'Batch tidak ditemukan.',
            ], 404);
        }

        $this->deleteStoredThumbnail($batch->thumbnail);
        $batch->delete();

        return response()->json([
            'message' => 'Batch berhasil dihapus.',
        ], 200);
    }

    private function deleteStoredThumbnail(?string $thumbnail): void
    {
        $path = (string) $thumbnail;
        if (str_starts_with($path, '/storage/batches/')) {
            Storage::disk('public')->delete(Str::after($path, '/storage/'));
        }
    }

    private function resolveBadgeText(string $statusType, string $kode): string
    {
        return match ($statusType) {
            'archived' => "ARSIP BATCH HABIS TERJUAL • {$kode}",
            'fermenting' => "✓ QR PRA-REGISTRASI • SEDANG FERMENTASI ({$kode})",
            default => "✓ QR KEMASAN TERVERIFIKASI • {$kode}",
        };
    }

    private function resolveStockBadge(string $statusType, int $remaining, int $total): string
    {
        return match ($statusType) {
            'archived' => 'HABIS TERJUAL',
            'fermenting' => "SEDANG FERMENTASI • PRE-ORDER {$remaining}/{$total}",
            'limited' => "TERBATAS • SISA {$remaining}/{$total} POUCH",
            default => "TERSEDIA • SISA {$remaining}/{$total} POUCH",
        };
    }

    /**
     * @return list<array{step: string, date: string, title: string, desc: string, stats: list<string>, image: string, image_alt: string}>
     */
    private function defaultTimeline(string $roastDate, string $thumbnailUrl): array
    {
        return [
            [
                'step' => '01',
                'date' => 'Panen Petik Merah',
                'title' => '01. Panen 100% Petik Merah',
                'desc' => 'Dipetik selektif hanya ceri merah matang sempurna oleh mitra petani Kopi Anom.',
                'stats' => ['Kemanisan Ceri: 22° Brix', 'Sortir Rambang: 98,5% Lolos', 'PIC: Mitra Kebun Malang'],
                'image' => '/images/petikmerah.jpeg',
                'image_alt' => 'Panen ceri kopi merah',
            ],
            [
                'step' => '02',
                'date' => 'Penjemuran 14–18 Hari',
                'title' => '02. Penjemuran Para-Para Bersih',
                'desc' => 'Dijemur di atas rak para-para bersih beratap UV untuk menjaga kadar air stabil.',
                'stats' => ['Durasi Jemur: 16 Hari', 'Suhu Rata-rata: 30°C', 'Kadar Air Akhir: 11,5%'],
                'image' => '/images/sangrai.jpeg',
                'image_alt' => 'Penjemuran para-para bersih',
            ],
            [
                'step' => '03',
                'date' => $roastDate,
                'title' => '03. Sangrai Micro-Batch & Uji Rasa',
                'desc' => 'Disangrai dalam micro-batch terkontrol untuk menjaga manis alami dan kebersihan rasa.',
                'stats' => ['Profil: Medium Roast', 'Uji Rasa: Lolos QC', 'Roastery: Kopi Anom Malang'],
                'image' => '/images/sangrai.jpeg',
                'image_alt' => 'Sangrai micro-batch Kopi Anom',
            ],
            [
                'step' => '04',
                'date' => $roastDate,
                'title' => '04. Pengemasan Kedap & Distribusi',
                'desc' => 'Dikemas kedap udara dengan one-way valve dan segel QR identitas batch resmi.',
                'stats' => ['Degassing: 24 Jam', 'Proteksi: One-Way Valve', 'PIC: Tim Hub Malang'],
                'image' => $thumbnailUrl,
                'image_alt' => 'Kemasan batch Kopi Anom',
            ],
        ];
    }
}
