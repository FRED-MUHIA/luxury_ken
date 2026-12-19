<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::withCount('products')->latest()->paginate(50));
    }

    public function store(Request $request)
    {
        $category = Category::create($this->data($request));
        Cache::forget('home_page_data_v2');

        return response()->json($category, 201);
    }

    public function show(Category $category)
    {
        return response()->json($category->loadCount('products'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->data($request, $category->id));
        Cache::forget('home_page_data_v2');

        return response()->json($category);
    }

    public function destroy(Category $category)
    {
        $category->delete();
        Cache::forget('home_page_data_v2');

        return response()->json(['message' => 'Category deleted.']);
    }

    private function data(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:categories,slug,'.$id],
            'image' => ['nullable', 'string'],
            'logo' => ['nullable', 'string', 'max:2048'],
            'description' => ['nullable', 'string'],
            'featured' => ['boolean'],
            'status' => ['boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        return $data;
    }
}
