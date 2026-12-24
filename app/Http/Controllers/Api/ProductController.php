<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function forYou()
    {
        $categoryIds = Category::where('status', true)
            ->whereHas('products', fn ($query) => $query->where('status', 'active'))
            ->inRandomOrder()
            ->limit(8)
            ->pluck('id');

        $products = $categoryIds->map(fn ($categoryId) => Product::active()
            ->with(['brand', 'category', 'images', 'specifications'])
            ->where('category_id', $categoryId)
            ->inRandomOrder()
            ->first())
            ->filter()
            ->values();

        return response()->json(['data' => $products]);
    }

    public function index(Request $request)
    {
        $query = Product::active()->with(['brand', 'category', 'images', 'specifications']);

        $query->when($request->filled('category'), fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $request->category)));
        $query->when($request->boolean('sale_only'), fn ($q) => $q->whereNotNull('sale_price')->where('sale_price', '>', 0));
        $query->when($request->filled('brand'), fn ($q) => $q->whereHas('brand', fn ($b) => $b->whereIn('slug', explode(',', $request->brand))));
        $query->when($request->filled('type'), fn ($q) => $q->where('product_type', $request->type));
        $query->when($request->filled('color'), fn ($q) => $q->whereHas('specifications', fn ($specification) => $specification
            ->where('attribute', 'Color')
            ->where('value', 'like', '%'.$request->color.'%')));
        $query->when($request->filled('availability'), fn ($q) => $request->availability === 'in_stock' ? $q->where('stock_quantity', '>', 0) : $q->where('stock_quantity', 0));
        $query->when($request->filled('rating'), fn ($q) => $q->where('average_rating', '>=', (int) $request->rating));
        $query->when($request->filled('min_price'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->min_price]));
        $query->when($request->filled('max_price'), fn ($q) => $q->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->max_price]));
        $query->when($request->filled('q'), function ($q) use ($request) {
            $term = '%'.$request->q.'%';
            $q->where(fn ($nested) => $nested->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        });

        match ($request->get('sort', 'newest')) {
            'price_low' => $query->orderByRaw('COALESCE(sale_price, price) asc'),
            'price_high' => $query->orderByRaw('COALESCE(sale_price, price) desc'),
            'best_selling' => $query->orderByDesc('sold_count'),
            'popular' => $query->orderByDesc('average_rating'),
            default => $query->latest(),
        };

        return response()->json($query->paginate((int) $request->get('per_page', 12))->withQueryString());
    }

    public function show(string $product)
    {
        $relations = [
            'brand',
            'category',
            'images',
            'specifications',
            'reviews' => fn ($query) => $query->where('approved', true)->latest()->with('user:id,name'),
        ];
        if (Schema::hasTable('product_variants')) {
            $relations[] = 'variants';
        }

        $product = Product::active()
            ->with($relations)
            ->where(fn ($query) => $query->where('slug', $product)->orWhere('id', $product))
            ->firstOrFail();

        $related = Product::active()
            ->with(['brand', 'images', 'specifications'])
            ->where('id', '!=', $product->id)
            ->where(fn ($q) => $q->where('category_id', $product->category_id)->orWhere('brand_id', $product->brand_id))
            ->limit(8)
            ->get();

        return response()->json(['product' => $product, 'related' => $related]);
    }
}
