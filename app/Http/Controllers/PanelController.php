<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    /**
     * Validate and store a new product along with its uploaded image on the public disk.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'detail' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], Product::imageValidationMessages());

        $path = Product::storeUploadedImage($request->file('image'));

        $product = Product::create([
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'] ?? null,
            'detail' => ($validated['detail'] ?? null) ?: 'Petik Merah, Fresh Roast',
            'category' => ($validated['category'] ?? null) ?: '100% MURNI',
            'origin' => ($validated['origin'] ?? null) ?: 'Malang, Jawa Timur',
            'image' => $path,
        ]);

        return redirect()
            ->route('spa.panel.products')
            ->with('status', "Produk \"{$product->name}\" berhasil diunggah! Path database: {$path}");
    }

    /**
     * Update product metadata and optionally replace its stored image file.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'detail' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'origin' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], Product::imageValidationMessages());

        if ($request->hasFile('image')) {
            $product->deleteStoredImage();
            $validated['image'] = Product::storeUploadedImage($request->file('image'));
        } else {
            unset($validated['image']);
        }

        $product->update($validated);

        return redirect()
            ->route('spa.panel.products')
            ->with('status', "Produk \"{$product->name}\" berhasil diperbarui.");
    }

    /**
     * Delete a product record and clean up its uploaded file from public storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;

        $product->deleteStoredImage();
        $product->delete();

        return redirect()
            ->route('spa.panel.products')
            ->with('status', "Produk \"{$name}\" berhasil dihapus.");
    }
}
