<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(Category::where('status', true)->withCount('products')->orderBy('name')->get());
    }

    public function show(string $category)
    {
        return response()->json(Category::where('slug', $category)->orWhere('id', $category)->with('children')->firstOrFail());
    }
}
