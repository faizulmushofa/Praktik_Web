<?php

namespace Database\Seeders;

use App\Models\BerandaModel;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $jsonPath = base_path('_legacy/apps/data/products.json');
        $items = file_exists($jsonPath)
            ? (json_decode((string) file_get_contents($jsonPath), true) ?? [])
            : (new BerandaModel)->getDefaultProducts();

        foreach ($items as $item) {
            $image = isset($item['image']) ? str_replace('../', '', (string) $item['image']) : null;
            if (is_string($image) && (str_starts_with($image, 'http://') || str_starts_with($image, 'https://'))) {
                $path = ltrim((string) parse_url($image, PHP_URL_PATH), '/');
                if (str_starts_with($path, 'images/')) {
                    $image = $path;
                }
            }

            Product::updateOrCreate(
                ['name' => $item['name']],
                [
                    'price' => (float) ($item['price'] ?? 0),
                    'description' => $item['description'] ?? null,
                    'detail' => $item['detail'] ?? (isset($item['notes']) ? implode(', ', (array) $item['notes']) : null),
                    'image' => $image,
                    'category' => $item['class'] ?? $item['category'] ?? $item['badge'] ?? 'Nusantara',
                    'bg' => $item['bg'] ?? 'bg-[#f7f5ed]',
                    'origin' => $item['origin'] ?? 'Malang, Indonesia',
                ]
            );
        }
    }
}
