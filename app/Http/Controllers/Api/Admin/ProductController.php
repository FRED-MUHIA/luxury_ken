<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(Product::with(['brand', 'category', 'images'])->latest()->paginate((int) $request->get('per_page', 20)));
    }

    public function store(Request $request)
    {
        $product = Product::create($this->data($request));
        $this->syncNested($product, $request);

        return response()->json($product->load(['brand', 'category', 'images', 'specifications']), 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load(['brand', 'category', 'images', 'specifications']));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->data($request, $product->id));
        $this->syncNested($product, $request);

        return response()->json($product->load(['brand', 'category', 'images', 'specifications']));
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(['message' => 'Product deleted.']);
    }

    private function data(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'brand_id' => ['required', 'exists:brands,id'],
            'sku' => ['required', 'string', 'max:80', 'unique:products,sku,'.$id],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:products,slug,'.$id],
            'short_description' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'product_type' => ['nullable', 'string', 'max:120'],
            'featured' => ['boolean'],
            'status' => ['required', 'in:active,draft,inactive'],
            'images' => ['nullable', 'array'],
            'images.*.image_path' => ['required_with:images', 'string', 'max:2048'],
            'images.*.alt_text' => ['nullable', 'string', 'max:255'],
            'images.*.is_primary' => ['boolean'],
            'specifications' => ['nullable', 'array'],
            'specifications.*.attribute' => ['required_with:specifications', 'string', 'max:255'],
            'specifications.*.value' => ['required_with:specifications', 'string'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['published_at'] = $data['status'] === 'active' ? now() : null;

        return $data;
    }

    private function syncNested(Product $product, Request $request): void
    {
        if ($request->has('images')) {
            $product->images()->delete();
            foreach ($request->input('images', []) as $index => $image) {
                $product->images()->create([
                    'image_path' => $image['image_path'],
                    'alt_text' => $image['alt_text'] ?? $product->name,
                    'is_primary' => $image['is_primary'] ?? $index === 0,
                    'sort_order' => $index,
                ]);
            }
        }

        if ($request->has('specifications')) {
            $product->specifications()->delete();
            foreach ($request->input('specifications', []) as $index => $spec) {
                $product->specifications()->create([
                    'attribute' => $spec['attribute'],
                    'value' => $spec['value'],
                    'sort_order' => $index,
                ]);
            }
        }
    }
}
