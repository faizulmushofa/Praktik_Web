<?php

namespace App\Http\Controllers;

use App\Models\BatchModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BatchController extends Controller
{
    public function __construct(
        private BatchModel $batchModel
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('kode')) {
            $slug = strtolower(trim((string) $request->query('kode')));

            return redirect()->route('batch.show', ['slug' => $slug], 301);
        }

        $data = $this->batchModel->getPageData(null);

        return view('batch', [
            ...$data,
            'isSlugPage' => false,
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $trimmed = trim($slug);
        $lower = strtolower($trimmed);

        if ($trimmed !== $lower) {
            return redirect()->route('batch.show', ['slug' => $lower], 301);
        }

        if ($this->batchModel->getBatchByCode($lower) === null) {
            abort(404);
        }

        $data = $this->batchModel->getPageData($lower);

        return view('batch', [
            ...$data,
            'isSlugPage' => true,
        ]);
    }
}
