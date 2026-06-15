<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Testimonial;

class HomeController extends Controller
{
    public function index()
    {
        return response()->json([
            'banners' => Banner::where('active', true)
                ->where(function ($query) {
                    $query->where('placement', 'home_hero')->orWhereNull('placement');
                })
                ->orderBy('sort_order')
                ->get(),
            'categories' => Category::where('featured', true)->where('status', true)->withCount('products')->get(),
            'best_sellers' => Product::active()->with(['brand', 'category', 'images'])->orderByDesc('sold_count')->limit(8)->get(),
            'new_arrivals' => Product::active()->with(['brand', 'images'])->latest()->limit(10)->get(),
            'special_offers' => FlashSale::where('active', true)->where('ends_at', '>', now())->with('product.images', 'product.brand')->limit(6)->get(),
            'brands' => Brand::where('featured', true)->where('status', true)->orderBy('name')->get(),
            'testimonials' => Testimonial::where('active', true)->latest()->limit(8)->get(),
            'content' => SiteSetting::pageBuilder(),
        ]);
    }
}
