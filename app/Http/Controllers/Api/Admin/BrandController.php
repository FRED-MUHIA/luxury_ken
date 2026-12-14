<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class BrandController extends Controller
{
    public function index()
    {
        return response()->json(Brand::withCount('products')->latest()->paginate(50));
    }

    public function store(Request $request)
    {
        Cache::forget('home_page_data_v2');

        return response()->json(Brand::create($this->data($request)), 201);
    }

    public function show(Brand $brand)
    {
        return response()->json($brand->loadCount('products'));
    }

    public function update(Request $request, Brand $brand)
    {
        $brand->update($this->data($request, $brand->id));
        Cache::forget('home_page_data_v2');

        return response()->json($brand);
    }

    public function destroy(Brand $brand)
    {
        $brand->delete();
        Cache::forget('home_page_data_v2');

        return response()->json(['message' => 'Brand deleted.']);
    }

    private function data(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:brands,slug,'.$id],
            'logo' => ['nullable', 'string'],
            'featured' => ['boolean'],
            'status' => ['boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        return $data;
    }
}
