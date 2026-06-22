<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FlashSaleController extends Controller
{
    public function index()
    {
        return FlashSale::with('product:id,name,slug,primary_image')->latest()->paginate(50);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'sale_price' => 'required|numeric|min:0',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'active' => 'boolean',
        ]);

        $flashSale = FlashSale::create($data);
        Cache::forget('home_page_data');

        return response()->json($flashSale->load('product:id,name,slug,primary_image'), 201);
    }

    public function show(FlashSale $flashSale)
    {
        return $flashSale->load('product:id,name,slug,primary_image');
    }

    public function update(Request $request, FlashSale $flashSale)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'sale_price' => 'required|numeric|min:0',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'active' => 'boolean',
        ]);

        $flashSale->update($data);
        Cache::forget('home_page_data');

        return response()->json($flashSale->load('product:id,name,slug,primary_image'));
    }

    public function destroy(FlashSale $flashSale)
    {
        $flashSale->delete();
        Cache::forget('home_page_data');

        return response()->noContent();
    }
}
