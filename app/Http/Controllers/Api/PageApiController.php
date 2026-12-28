<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BatchModel;
use App\Models\BerandaModel;
use Illuminate\Http\JsonResponse;

class PageApiController extends Controller
{
    public function __construct(
        private BerandaModel $berandaModel,
        private BatchModel $batchModel,
    ) {}

    /**
     * Provide the homepage payload (catalog, blend options, brewing rituals, trust items).
     */
    public function home(): JsonResponse
    {
        return response()->json([
            'data' => $this->berandaModel->getAllData(),
        ]);
    }

    /**
     * Provide the batch tracking page payload (batch list, active/archive grouping).
     */
    public function batches(): JsonResponse
    {
        return response()->json([
            'data' => $this->batchModel->getPageData(null),
        ]);
    }

    /**
     * Provide a single batch page payload by code (case-insensitive).
     */
    public function batch(string $slug): JsonResponse
    {
        $code = strtoupper(trim($slug));
        $batch = $this->batchModel->getBatchByCode($code);

        if ($batch === null) {
            return response()->json([
                'message' => 'Batch tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'data' => $this->batchModel->getPageData($code),
        ]);
    }
}
