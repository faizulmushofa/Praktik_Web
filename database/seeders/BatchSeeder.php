<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\BatchModel;
use Illuminate\Database\Seeder;

class BatchSeeder extends Seeder
{
    public function run(): void
    {
        $batches = (new BatchModel)->getDefaultBatches();

        Batch::where('is_archived', true)
            ->whereNotIn('kode', array_keys($batches))
            ->delete();

        foreach ($batches as $batchData) {
            if (! empty($batchData['thumbnail']) && str_starts_with((string) $batchData['thumbnail'], 'http')) {
                $path = parse_url((string) $batchData['thumbnail'], PHP_URL_PATH);
                if (is_string($path) && str_starts_with($path, '/images/')) {
                    $batchData['thumbnail'] = $path;
                }
            }

            Batch::updateOrCreate(
                ['kode' => $batchData['kode']],
                $batchData
            );
        }
    }
}
