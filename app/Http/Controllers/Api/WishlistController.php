<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Wishlist;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->wishlists()->with('product.images', 'product.brand')->latest()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'exists:products,id']]);
        $item = Wishlist::firstOrCreate(['user_id' => $request->user()->id, 'product_id' => $data['product_id']]);

        return response()->json($item->load('product.images', 'product.brand'), 201);
    }

    public function destroy(Request $request, Wishlist $wishlist)
    {
        abort_unless($wishlist->user_id === $request->user()->id, 403);
        $wishlist->delete();

        return response()->json(['message' => 'Wishlist item removed.']);
    }

    public function moveToCart(Request $request, Wishlist $wishlist)
    {
        abort_unless($wishlist->user_id === $request->user()->id, 403);
        $cartItem = CartItem::firstOrNew(['user_id' => $request->user()->id, 'product_id' => $wishlist->product_id]);
        $cartItem->quantity = $cartItem->exists ? $cartItem->quantity + 1 : 1;
        $cartItem->save();
        $wishlist->delete();

        return response()->json($cartItem->load('product.images', 'product.brand'));
    }
}
