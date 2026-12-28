<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    private const DEFAULT_PLACEHOLDER_IMAGE = 'https://images.unsplash.com/photo-1559056199-641a0ac8b55e?auto=format&fit=crop&w=500&q=80';

    // ponytail: explicit table name matches migration; drop when using default naming conventions
    protected $table = 'products';

    protected $fillable = [
        'name',
        'price',
        'description',
        'detail',
        'image',
        'category',
        'bg',
        'origin',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    /**
     * Resolve a browser-accessible image URL for either uploaded storage paths or external URLs.
     */
    public function getImageUrl(): string
    {
        $image = trim((string) $this->image);

        if ($image === '') {
            return self::DEFAULT_PLACEHOLDER_IMAGE;
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }

        $normalized = ltrim($image, '/');

        if (str_starts_with($normalized, 'images/')) {
            return asset($normalized);
        }

        // Seed data already carries the public storage prefix (e.g. /storage/kopi-anom/products/...).
        if (str_starts_with($normalized, 'storage/')) {
            return asset($normalized);
        }

        return asset('storage/'.$normalized);
    }

    /**
     * Determine whether the product references a local file on the public storage disk.
     */
    public function hasStoredImage(): bool
    {
        $image = ltrim(trim((string) $this->image), '/');

        if (str_contains($image, '..')) {
            return false;
        }

        if (str_starts_with($image, 'products/')) {
            return true;
        }

        return str_starts_with($image, 'storage/');
    }

    /**
     * Store an uploaded product image on the public disk and return its relative path.
     */
    public static function storeUploadedImage(UploadedFile $file): string
    {
        return (string) $file->store('products', 'public');
    }

    /**
     * Delete the product's local image file from the public disk when present.
     */
    public function deleteStoredImage(): void
    {
        if ($this->hasStoredImage()) {
            Storage::disk('public')->delete(ltrim(trim((string) $this->image), '/'));
        }
    }

    /**
     * Indonesian validation messages shared across panel and API product image endpoints.
     *
     * @return array<string, string>
     */
    public static function imageValidationMessages(): array
    {
        return [
            'image.required' => 'File gambar produk wajib diunggah.',
            'image.image' => 'File yang diunggah harus berupa gambar yang valid.',
            'image.mimes' => 'Format gambar harus berupa JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar tidak boleh lebih dari 2 MB (2048 KB).',
            'image.uploaded' => 'Gagal mengunggah gambar. Pastikan ukuran file tidak melebihi batas 2 MB (2048 KB).',
            'image.url' => 'Kolom image harus berupa file unggahan atau URL http/https yang valid.',
        ];
    }

    /**
     * Parse comma-separated flavor notes for catalog display.
     *
     * @return list<string>
     */
    public function getFlavorNotes(): array
    {
        $raw = trim((string) $this->detail);

        if ($raw === '') {
            return ['Petik Merah', 'Fresh Roast'];
        }

        $notes = array_values(array_filter(array_map('trim', explode(',', $raw))));

        return $notes !== [] ? $notes : ['Petik Merah', 'Fresh Roast'];
    }

    /**
     * @return Attribute<string, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->getImageUrl());
    }

    public function getFormattedPrice(): string
    {
        return 'Rp '.number_format((float) $this->price, 0, ',', '.');
    }

    public function getDetailId(): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $this->name), '-'));

        return 'detail-'.$slug;
    }
}
