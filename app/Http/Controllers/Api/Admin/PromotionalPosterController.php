<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromotionalPoster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PromotionalPosterController extends Controller
{
    public function index()
    {
        return PromotionalPoster::orderBy('sort_order')->latest()->paginate(50);
    }

    public function store(Request $request)
    {
        $poster = PromotionalPoster::create($this->validated($request));
        Cache::forget('home_page_data_v2');

        return response()->json($poster, 201);
    }

    public function show(PromotionalPoster $promotionalPoster)
    {
        return $promotionalPoster;
    }

    public function update(Request $request, PromotionalPoster $promotionalPoster)
    {
        $promotionalPoster->update($this->validated($request));
        Cache::forget('home_page_data_v2');

        return response()->json($promotionalPoster->fresh());
    }

    public function destroy(PromotionalPoster $promotionalPoster)
    {
        $promotionalPoster->delete();
        Cache::forget('home_page_data_v2');

        return response()->noContent();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'image' => ['required', 'string', 'max:2048'],
            'link_url' => ['nullable', 'string', 'max:2048'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['boolean'],
        ]);
    }
}
