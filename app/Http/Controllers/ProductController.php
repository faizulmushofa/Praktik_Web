<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    /**
     * Display a listing of products.
     */
    public function index(): JsonResponse
    {
        return response()->json(Product::all());
    }

    /**
     * Store a newly created product in storage (supports multipart image upload or JSON URL).
     */
    public function store(Request $request): JsonResponse
    {
        $hasUploadedInput = $request->hasFile('image') || $request->files->has('image');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'detail' => ['nullable', 'string', 'max:255'],
            'image' => $hasUploadedInput
                ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['nullable', 'string', 'url:http,https', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'bg' => ['nullable', 'string', 'max:50'],
            'origin' => ['nullable', 'string', 'max:255'],
        ], Product::imageValidationMessages());

        if ($request->hasFile('image')) {
            $validated['image'] = Product::storeUploadedImage($request->file('image'));
        }

        $product = Product::create($validated);

        return response()->json($product, 201);
    }

    /**
     * Display the specified product.
     */
    public function show(Product $product): JsonResponse
    {
        return response()->json($product);
    }

    /**
     * Update the specified product in storage.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $hasUploadedInput = $request->hasFile('image') || $request->files->has('image');

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'detail' => ['nullable', 'string', 'max:255'],
            'image' => $hasUploadedInput
                ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['nullable', 'string', 'url:http,https', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'bg' => ['nullable', 'string', 'max:50'],
            'origin' => ['nullable', 'string', 'max:255'],
        ], Product::imageValidationMessages());

        if ($request->hasFile('image')) {
            $product->deleteStoredImage();
            $validated['image'] = Product::storeUploadedImage($request->file('image'));
        } elseif (array_key_exists('image', $validated) && $validated['image'] !== $product->image) {
            $product->deleteStoredImage();
        }

        $product->update($validated);

        return response()->json($product);
    }

    /**
     * Remove the specified product from storage.
     */
    public function destroy(Product $product): Response
    {
        $product->deleteStoredImage();
        $product->delete();

        return response()->noContent();
    }
}
