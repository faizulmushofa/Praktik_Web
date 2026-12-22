<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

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

        return asset('storage/'.ltrim($image, '/'));
    }

    /**
     * Determine whether the product references a local file on the public storage disk.
     */
    public function hasStoredImage(): bool
    {
        $image = trim((string) $this->image);

        return $image !== ''
            && ! str_starts_with($image, 'http://')
            && ! str_starts_with($image, 'https://');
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
