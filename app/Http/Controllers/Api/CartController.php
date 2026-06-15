<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Request $request)
    {
        $items = $this->cartQuery($request)->with('product.images', 'product.brand')->get();
        $subtotal = $items->sum(fn ($item) => $item->quantity * $item->product->effective_price);

        return response()->json([
            'items' => $items,
            'summary' => [
                'subtotal' => round($subtotal, 2),
                'shipping_estimate' => $subtotal > 50000 || $subtotal == 0 ? 0 : 750,
                'total' => round($subtotal + ($subtotal > 50000 || $subtotal == 0 ? 0 : 750), 2),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'session_id' => ['nullable', 'string', 'max:120'],
        ]);

        $product = Product::active()->findOrFail($data['product_id']);
        $identity = $this->identity($request);
        $item = CartItem::firstOrNew($identity + ['product_id' => $product->id]);
        $item->quantity = min($product->stock_quantity, ($item->exists ? $item->quantity : 0) + ($data['quantity'] ?? 1));
        $item->save();

        return response()->json($item->load('product.images', 'product.brand'), 201);
    }

    public function update(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($request, $cartItem);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $cartItem->update(['quantity' => min($data['quantity'], $cartItem->product->stock_quantity)]);

        return response()->json($cartItem->load('product.images', 'product.brand'));
    }

    public function destroy(Request $request, CartItem $cartItem)
    {
        $this->authorizeCartItem($request, $cartItem);
        $cartItem->delete();

        return response()->json(['message' => 'Item removed.']);
    }

    public function clear(Request $request)
    {
        $this->cartQuery($request)->delete();

        return response()->json(['message' => 'Cart cleared.']);
    }

    private function cartQuery(Request $request)
    {
        $identity = $this->identity($request);

        return CartItem::query()->where($identity);
    }

    private function identity(Request $request): array
    {
        if ($request->user()) {
            return ['user_id' => $request->user()->id];
        }

        $sessionId = $request->header('X-Cart-Session') ?: $request->input('session_id') ?: 'guest';

        return ['session_id' => $sessionId];
    }

    private function authorizeCartItem(Request $request, CartItem $item): void
    {
        abort_unless($this->cartQuery($request)->whereKey($item->id)->exists(), 403);
    }
}
