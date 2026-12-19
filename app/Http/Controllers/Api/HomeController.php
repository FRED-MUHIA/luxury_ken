<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromotionalPoster;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        Cache::forget('home_page_data_v2');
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
                ->take(4)
                ->values();

            $bestSellers = Product::active()
                ->with(['images', 'specifications'])
                ->when(
                    $selectedBestSellerIds->isNotEmpty(),
                    fn ($query) => $query->whereIn('id', $selectedBestSellerIds),
                    fn ($query) => $query->orderByDesc('sold_count')->limit(4)
                )
                ->get();

            if ($selectedBestSellerIds->isNotEmpty()) {
                $positions = $selectedBestSellerIds->flip();
                $bestSellers = $bestSellers->sortBy(fn ($product) => $positions[$product->id] ?? PHP_INT_MAX)->values();
            }

            $selectedNewArrivalIds = collect($content['home']['new_arrival_product_ids'] ?? [])
                ->map(fn ($id) => (int) $id)
                ->filter()
                ->take(8)
                ->values();
            $newArrivals = Product::active()
                ->with(['images', 'specifications'])
                ->when(
                    $selectedNewArrivalIds->isNotEmpty(),
                    fn ($query) => $query->whereIn('id', $selectedNewArrivalIds),
                    fn ($query) => $query->latest()->limit(8)
                )
                ->get();

            if ($selectedNewArrivalIds->isNotEmpty()) {
                $positions = $selectedNewArrivalIds->flip();
                $newArrivals = $newArrivals->sortBy(fn ($product) => $positions[$product->id] ?? PHP_INT_MAX)->values();
            }

            $configuredTrendingCategoryIds = $content['home']['trending_category_ids'] ?? null;
            $selectedTrendingCategoryIds = is_array($configuredTrendingCategoryIds)
                ? collect($configuredTrendingCategoryIds)->map(fn ($id) => (int) $id)->filter()->take(4)->values()
                : collect();
            $trendingCategories = Category::where('status', true)
                ->when(
                    is_array($configuredTrendingCategoryIds),
                    fn ($query) => $query->whereIn('id', $selectedTrendingCategoryIds),
                    fn ($query) => $query->where('featured', true)
                )
                ->withCount('products')
                ->get();

            if (is_array($configuredTrendingCategoryIds) && $selectedTrendingCategoryIds->isNotEmpty()) {
                $positions = $selectedTrendingCategoryIds->flip();
                $trendingCategories = $trendingCategories->sortBy(fn ($category) => $positions[$category->id] ?? PHP_INT_MAX)->values();
            }

            return [
                'banners' => Banner::where('active', true)
                    ->where(function ($query) {
                        $query->where('placement', 'home_hero')->orWhereNull('placement');
                    })
                    ->orderBy('sort_order')
                    ->get(),
                'categories' => $trendingCategories,
                'best_sellers' => $bestSellers,
                'new_arrivals' => $newArrivals,
                'special_offers' => $specialOffers,
                'content' => ['home' => $content['home'] ?? []],
            ];
        });

        return response()->json($data);
    }
}
