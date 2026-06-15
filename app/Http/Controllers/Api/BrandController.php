<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;

class BrandController extends Controller
{
    public function index()
    {
        return response()->json(Brand::where('status', true)->withCount('products')->orderBy('name')->get());
    }

    public function show(string $brand)
    {
        return response()->json(Brand::where('slug', $brand)->orWhere('id', $brand)->firstOrFail());
    }
}
