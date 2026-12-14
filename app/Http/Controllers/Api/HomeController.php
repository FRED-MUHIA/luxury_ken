<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromotionalPoster;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $data = Cache::remember('home_page_data_v2', 3600, function () {
            $content = SiteSetting::pageBuilder();
            $specialOffers = Schema::hasTable('promotional_posters')
                ? PromotionalPoster::where('active', true)
                    ->where('starts_at', '<=', now())
                    ->where('ends_at', '>', now())
                    ->orderBy('sort_order')
                    ->limit(6)
                    ->get()
                : collect();
            $selectedBestSellerIds = collect($content['home']['best_seller_product_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->values();

            $bestSellers = Product::active()
                ->with(['brand', 'category', 'images', 'specifications'])
                ->when(
                    $selectedBestSellerIds->isNotEmpty(),
                    fn ($query) => $query->whereIn('id', $selectedBestSellerIds),
                    fn ($query) => $query->orderByDesc('sold_count')->limit(8)
                )
                ->get();

            if ($selectedBestSellerIds->isNotEmpty()) {
                $positions = $selectedBestSellerIds->flip();
                $bestSellers = $bestSellers->sortBy(fn ($product) => $positions[$product->id] ?? PHP_INT_MAX)->values();
            }

            return [
                'banners' => Banner::where('active', true)
                    ->where(function ($query) {
                        $query->where('placement', 'home_hero')->orWhereNull('placement');
                    })
                    ->orderBy('sort_order')
                    ->get(),
                'categories' => Category::where('featured', true)->where('status', true)->withCount('products')->get(),
                'best_sellers' => $bestSellers,
                'new_arrivals' => Product::active()->with(['brand', 'images', 'specifications'])->latest()->limit(10)->get(),
                'special_offers' => $specialOffers,
                'brands' => Brand::where('featured', true)->where('status', true)->orderBy('name')->get(),
                'testimonials' => Testimonial::where('active', true)->latest()->limit(8)->get(),
                'content' => $content,
            ];
        });

        return response()->json($data);
    }
}
