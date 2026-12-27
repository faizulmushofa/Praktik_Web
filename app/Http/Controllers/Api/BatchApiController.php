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
    public function index(Request $request): JsonResponse
    {
        $query = Batch::query()->withCount('productCodes')->latest('id');

        if (! $request->boolean('include_archived')) {
            $query->where('is_active', true);
        }

        return response()->json([
            'data' => $query->get(),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('kode'))) {
            $request->merge([
                'kode' => strtoupper(trim($request->input('kode'))),
            ]);
        }

        $this->normalizeComplexPayload($request);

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
            'flavor_notes.*' => ['string', 'max:60'],
            'roaster_note' => ['nullable', 'string'],
            'roaster_verifier' => ['nullable', 'string', 'max:100'],
            'scores' => ['nullable', 'array'],
            'scores.*' => ['numeric', 'min:0', 'max:5'],
            'timeline' => ['nullable', 'array'],
            'timeline.*.step' => ['nullable', 'string', 'max:10'],
            'timeline.*.date' => ['nullable', 'string', 'max:100'],
            'timeline.*.title' => ['nullable', 'string', 'max:150'],
            'timeline.*.desc' => ['nullable', 'string'],
            'timeline.*.stats' => ['nullable', 'array'],
            'timeline.*.image' => ['nullable', 'string', 'max:255'],
            'timeline.*.image_alt' => ['nullable', 'string', 'max:150'],
            'timeline_images' => ['nullable', 'array'],
            'timeline_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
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

        $timeline = $this->hydrateTimeline(
            $validated['timeline'] ?? null,
            $this->defaultTimeline($roastDate, $thumbnailUrl),
            $request,
        );

        $scores = $this->normalizeScores($validated['scores'] ?? null);
        $flavorNotes = ! empty($validated['flavor_notes'])
            ? array_values($validated['flavor_notes'])
            : ['Petik Merah', 'Clean Finish', 'Fresh Roast'];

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
            'flavor_notes' => $flavorNotes,
            'roaster_note' => ($validated['roaster_note'] ?? null) ?: 'Disangrai segar dalam micro-batch untuk menonjolkan karakter alami kopi lereng Malang.',
            'roaster_verifier' => ($validated['roaster_verifier'] ?? null) ?: 'Head Roaster Kopi Anom',
            'scores' => $scores,
            'timeline' => $timeline,
        ]);

        return response()->json([
            'message' => 'Batch berhasil dibuat.',
            'data' => $batch,
        ], 201);
    }

    public function show(string $kode): JsonResponse
    {
        $trimmed = trim($kode);
        $batch = ctype_digit($trimmed)
            ? Batch::find((int) $trimmed)
            : Batch::whereRaw('UPPER(kode) = ?', [strtoupper($trimmed)])->first();

        if (! $batch) {
            return response()->json([
                'message' => 'Batch tidak ditemukan.',
            ], 404);
        }

        $timeline = collect($batch->timeline ?? [])
            ->map(function (array $item) use ($batch): array {
                $img = trim((string) ($item['image'] ?? ''));
                if ($img !== '' && ! str_starts_with($img, 'http://') && ! str_starts_with($img, 'https://')) {
                    $img = asset(ltrim($img, '/'));
                }

                return [
                    'step' => (string) ($item['step'] ?? ''),
                    'date' => (string) ($item['date'] ?? ''),
                    'title' => (string) ($item['title'] ?? ''),
                    'desc' => (string) ($item['desc'] ?? ''),
                    'stats' => $item['stats'] ?? [],
                    'image' => $img !== '' ? $img : $batch->thumbnail_url,
                ];
            })
            ->values()
            ->all();

        if (count($timeline) < 5) {
            $timeline[] = [
                'step' => '05',
                'date' => $batch->puncak_rasa ?: 'Siap Seduh',
                'title' => '05. Tiba di Tangan Pelanggan',
                'desc' => $batch->tahap_5_desc ?: 'Kemasan tiba dalam kondisi segar dan siap diseduh sesuai takaran roaster.',
                'stats' => [
                    'Tubruk: '.($batch->takaran_tubruk ?: '15g : 200ml'),
                    'V60: '.($batch->takaran_barista ?: '1:15 (15g : 225ml)'),
                ],
                'image' => $batch->thumbnail_url,
            ];
        }

        $payload = $batch->toArray();
        $payload['timeline'] = $timeline;
        $payload['flavor_notes'] = $batch->flavor_notes ?: ['Petik Merah', 'Clean Finish'];
        $payload['scores'] = $this->normalizeScores($batch->scores);

        return response()->json([
            'data' => $payload,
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

        $this->normalizeComplexPayload($request);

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
            'short_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'subtitle' => ['sometimes', 'nullable', 'string'],
            'lokasi' => ['sometimes', 'nullable', 'string', 'max:120'],
            'varietas' => ['sometimes', 'nullable', 'string', 'max:100'],
            'asal_kebun' => ['sometimes', 'nullable', 'string', 'max:80'],
            'kadar_air' => ['sometimes', 'nullable', 'string', 'max:50'],
            'tanggal_roasting' => ['sometimes', 'nullable', 'string', 'max:60'],
            'puncak_rasa' => ['sometimes', 'nullable', 'string', 'max:60'],
            'status_tahap_5' => ['sometimes', 'nullable', 'string', 'max:150'],
            'tahap_5_desc' => ['sometimes', 'nullable', 'string'],
            'takaran_tubruk' => ['sometimes', 'nullable', 'string', 'max:100'],
            'takaran_barista' => ['sometimes', 'nullable', 'string', 'max:100'],
            'flavor_title' => ['sometimes', 'nullable', 'string', 'max:120'],
            'flavor_notes' => ['sometimes', 'nullable', 'array'],
            'flavor_notes.*' => ['string', 'max:60'],
            'roaster_note' => ['sometimes', 'nullable', 'string'],
            'roaster_verifier' => ['sometimes', 'nullable', 'string', 'max:100'],
            'scores' => ['sometimes', 'nullable', 'array'],
            'scores.*' => ['numeric', 'min:0', 'max:5'],
            'timeline' => ['sometimes', 'nullable', 'array'],
            'timeline.*.step' => ['nullable', 'string', 'max:10'],
            'timeline.*.date' => ['nullable', 'string', 'max:100'],
            'timeline.*.title' => ['nullable', 'string', 'max:150'],
            'timeline.*.desc' => ['nullable', 'string'],
            'timeline.*.stats' => ['nullable', 'array'],
            'timeline.*.image' => ['nullable', 'string', 'max:255'],
            'timeline.*.image_alt' => ['nullable', 'string', 'max:150'],
            'thumbnail_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'timeline_images' => ['nullable', 'array'],
            'timeline_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], Product::imageValidationMessages());

        unset($validated['thumbnail_file'], $validated['timeline_images']);

        if ($request->hasFile('thumbnail_file')) {
            $this->deleteStoredFile($batch->thumbnail);
            $storedPath = (string) $request->file('thumbnail_file')->store('batches', 'public');
            $validated['thumbnail'] = '/storage/'.$storedPath;
        }

        if (array_key_exists('scores', $validated)) {
            $validated['scores'] = $this->normalizeScores($validated['scores'], is_array($batch->scores) ? $batch->scores : []);
        }

        if (array_key_exists('timeline', $validated) || $request->hasFile('timeline_images')) {
            $fallbackTimeline = is_array($batch->timeline) && $batch->timeline !== []
                ? $batch->timeline
                : $this->defaultTimeline($batch->tanggal_roasting ?? '', $batch->thumbnail ?? '/images/arabica.jpeg');

            $validated['timeline'] = $this->hydrateTimeline(
                $validated['timeline'] ?? $fallbackTimeline,
                $fallbackTimeline,
                $request,
            );
        }

        if (array_key_exists('short_title', $validated)) {
            $shortTitle = ($validated['short_title'] ?: null) ?? ($validated['title'] ?? $batch->title);
            $validated['short_title'] = $shortTitle;
            if (! isset($validated['tab_label'])) {
                $validated['tab_label'] = "{$batch->kode}: {$shortTitle}";
            }
        }

        foreach (['subtitle', 'lokasi', 'varietas', 'asal_kebun', 'kadar_air', 'tanggal_roasting', 'puncak_rasa', 'status_tahap_5', 'tahap_5_desc', 'takaran_tubruk', 'takaran_barista', 'flavor_title', 'roaster_note', 'roaster_verifier'] as $nonNullColumn) {
            if (array_key_exists($nonNullColumn, $validated) && ($validated[$nonNullColumn] === null || $validated[$nonNullColumn] === '')) {
                unset($validated[$nonNullColumn]);
            }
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

        $this->deleteStoredFile($batch->thumbnail);
        foreach ((array) $batch->timeline as $stage) {
            if (is_array($stage) && isset($stage['image'])) {
                $this->deleteStoredFile((string) $stage['image']);
            }
        }
        $batch->delete();

        return response()->json([
            'message' => 'Batch berhasil dihapus.',
        ], 200);
    }

    private function normalizeComplexPayload(Request $request): void
    {
        $merges = [];

        $rawNotes = $request->input('flavor_notes');
        if (is_string($rawNotes)) {
            $trimmed = trim($rawNotes);
            if ($trimmed === '') {
                $merges['flavor_notes'] = [];
            } elseif (str_starts_with($trimmed, '[')) {
                $decoded = json_decode($trimmed, true);
                $merges['flavor_notes'] = is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
            } else {
                $merges['flavor_notes'] = array_values(array_filter(array_map('trim', explode(',', $trimmed))));
            }
        }

        $rawScores = $request->input('scores');
        if (is_string($rawScores) && trim($rawScores) !== '') {
            $decoded = json_decode($rawScores, true);
            if (is_array($decoded)) {
                $merges['scores'] = $decoded;
            }
        }

        $rawTimeline = $request->input('timeline');
        if (is_string($rawTimeline) && trim($rawTimeline) !== '') {
            $decoded = json_decode($rawTimeline, true);
            if (is_array($decoded)) {
                $rawTimeline = $decoded;
            }
        }

        if (is_array($rawTimeline)) {
            foreach ($rawTimeline as $idx => $stage) {
                if (is_array($stage) && isset($stage['stats']) && is_string($stage['stats'])) {
                    $rawTimeline[$idx]['stats'] = array_values(array_filter(array_map('trim', explode(',', $stage['stats']))));
                }
            }
            $merges['timeline'] = $rawTimeline;
        }

        if ($merges !== []) {
            $request->merge($merges);
        }
    }

    /**
     * @param  array<string, mixed>|null  $scores
     * @param  array<string, float>  $fallback
     * @return array<string, float>
     */
    private function normalizeScores(?array $scores, array $fallback = []): array
    {
        $defaults = $fallback !== [] ? $fallback : [
            'Aroma' => 4.5,
            'Acidity' => 4.0,
            'Sweetness' => 4.4,
            'Body' => 4.2,
            'Clean Finish' => 4.5,
        ];

        if (! is_array($scores) || $scores === []) {
            return $defaults;
        }

        $normalized = [];
        foreach ($defaults as $label => $defaultVal) {
            $val = $scores[$label] ?? $defaultVal;
            $normalized[$label] = round(max(0.0, min(5.0, (float) $val)), 1);
        }

        foreach ($scores as $label => $val) {
            if (! array_key_exists((string) $label, $normalized) && is_numeric($val)) {
                $normalized[(string) $label] = round(max(0.0, min(5.0, (float) $val)), 1);
            }
        }

        return $normalized;
    }

    /**
     * @param  array<int, mixed>|null  $incoming
     * @param  list<array<string, mixed>>  $fallback
     * @return list<array<string, mixed>>
     */
    private function hydrateTimeline(?array $incoming, array $fallback, Request $request): array
    {
        if (! is_array($incoming)) {
            $incoming = $fallback;
        }

        if ($incoming === []) {
            return [];
        }

        $uploadedFiles = $request->file('timeline_images', []);
        $result = [];

        foreach (array_values($incoming) as $idx => $stage) {
            if (! is_array($stage)) {
                continue;
            }

            $base = $fallback[$idx] ?? [
                'step' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'date' => '-',
                'title' => 'Tahap '.($idx + 1),
                'desc' => '',
                'stats' => [],
                'image' => '/images/sangrai.jpeg',
                'image_alt' => 'Tahap batch Kopi Anom',
            ];

            $image = (string) (($stage['image'] ?? '') ?: $base['image']);
            if (is_array($uploadedFiles) && isset($uploadedFiles[$idx]) && $uploadedFiles[$idx]->isValid()) {
                $this->deleteStoredFile($base['image'] ?? null);
                $stored = (string) $uploadedFiles[$idx]->store('batches', 'public');
                $image = '/storage/'.$stored;
            }

            $stats = $stage['stats'] ?? $base['stats'];
            if (is_string($stats)) {
                $stats = array_values(array_filter(array_map('trim', explode(',', $stats))));
            }

            $title = trim((string) (($stage['title'] ?? '') ?: $base['title']));

            $result[] = [
                'step' => trim((string) (($stage['step'] ?? '') ?: $base['step'])),
                'date' => trim((string) (($stage['date'] ?? '') ?: $base['date'])),
                'title' => $title,
                'desc' => trim((string) (($stage['desc'] ?? '') ?: $base['desc'])),
                'stats' => is_array($stats) ? array_values($stats) : [],
                'image' => $image,
                'image_alt' => trim((string) (($stage['image_alt'] ?? '') ?: $title)),
            ];
        }

        return $result;
    }

    private function deleteStoredFile(?string $urlPath): void
    {
        $path = (string) $urlPath;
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
