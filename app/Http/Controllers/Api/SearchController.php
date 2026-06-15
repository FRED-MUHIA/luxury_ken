<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);

        return response()->json(Product::active()
            ->with(['brand', 'category', 'images'])
            ->where(fn ($q) => $this->applySearch($q, $request->q))
            ->limit(20)
            ->get());
    }

    public function suggestions(Request $request)
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:80']]);

        return response()->json(Product::active()
            ->with(['brand', 'category', 'images'])
            ->where(fn ($q) => $this->applySearch($q, $request->q))
            ->limit(8)
            ->get(['id', 'brand_id', 'category_id', 'name', 'slug', 'sku', 'price', 'sale_price', 'stock_quantity', 'average_rating']));
    }

    private function applySearch($query, string $term): void
    {
        $like = '%'.$term.'%';
        $query->where('name', 'like', $like)
            ->orWhere('sku', 'like', $like)
            ->orWhereHas('brand', fn ($q) => $q->where('name', 'like', $like))
            ->orWhereHas('category', fn ($q) => $q->where('name', 'like', $like));
    }
}
