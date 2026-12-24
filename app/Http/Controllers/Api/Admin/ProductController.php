<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'all' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Product::with($this->productRelations())->latest();

        if ($search = trim($data['q'] ?? '')) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('product_type', 'like', "%{$search}%")
                    ->orWhereHas('brand', fn ($brand) => $brand->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%"));
            });
        }

        if ($data['all'] ?? false) {
            $products = $query->get();

            return response()->json([
                'data' => $products,
                'total' => $products->count(),
                'current_page' => 1,
                'last_page' => 1,
            ]);
        }

        return response()->json($query->paginate($data['per_page'] ?? 20)->withQueryString());
    }

    public function store(Request $request)
    {
        $product = Product::create($this->data($request));
        $this->syncNested($product, $request);
        Cache::forget('home_page_data_v2');

        return response()->json($product->load($this->productRelations(true)), 201);
    }

    public function show(Product $product)
    {
        return response()->json($product->load($this->productRelations(true)));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->data($request, $product->id));
        $this->syncNested($product, $request);
        Cache::forget('home_page_data_v2');

        return response()->json($product->load($this->productRelations(true)));
    }

    public function destroy(Product $product)
    {
        $product->delete();
        Cache::forget('home_page_data_v2');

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
            'shipping_information' => ['nullable', 'string', 'max:5000'],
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
            'variants' => ['nullable', 'array'],
            'variants.*.size' => ['required_with:variants', 'string', 'max:40', 'distinct'],
            'variants.*.stock_quantity' => ['required_with:variants', 'integer', 'min:0'],
        ]);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);
        $data['published_at'] = $data['status'] === 'active' ? now() : null;

        return $data;
    }

    private function syncNested(Product $product, Request $request): void
    {
        if ($request->has('images')) {
            $product->images()->delete();
            $images = $request->input('images', []);
            $primaryIndex = collect($images)->search(fn ($image) => filter_var($image['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN));
            $primaryIndex = $primaryIndex === false && count($images) ? 0 : $primaryIndex;

            foreach ($images as $index => $image) {
                $product->images()->create([
                    'image_path' => $image['image_path'],
                    'alt_text' => $image['alt_text'] ?? $product->name,
                    'is_primary' => $index === $primaryIndex,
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

        if ($request->has('variants') && Schema::hasTable('product_variants')) {
            $variants = collect($request->input('variants', []))
                ->filter(fn ($variant) => trim($variant['size'] ?? '') !== '')
                ->values();
            $product->variants()->whereNotIn('size', $variants->pluck('size'))->delete();
            foreach ($variants as $variant) {
                $product->variants()->updateOrCreate(
                    ['size' => trim($variant['size'])],
                    ['stock_quantity' => (int) $variant['stock_quantity']]
                );
            }
            if ($variants->isNotEmpty()) {
                $product->update(['stock_quantity' => $variants->sum('stock_quantity')]);
            }
        }
    }

    private function productRelations(bool $includeSpecifications = false): array
    {
        $relations = ['brand', 'category', 'images'];
        if ($includeSpecifications) {
            $relations[] = 'specifications';
        }
        if (Schema::hasTable('product_variants')) {
            $relations[] = 'variants';
        }

        return $relations;
    }
}
