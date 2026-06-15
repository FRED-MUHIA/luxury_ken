<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return response()->json($request->user()->orders()->with('items.product.images')->latest()->paginate(10));
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        return response()->json($order->load('items.product.images'));
    }

    public function store(Request $request, PaymentGatewayService $payments)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:40'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'county' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['required', 'in:mpesa,airtel_money,card,bank_transfer,cash_on_delivery'],
            'coupon_code' => ['nullable', 'string'],
            'session_id' => ['nullable', 'string', 'max:120'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => ['required_with:items', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $items = $this->checkoutItems($request, $data);
        abort_if($items->isEmpty(), 422, 'Cart is empty.');

        $subtotal = $items->sum(fn ($item) => $item['quantity'] * $item['product']->effective_price);
        $coupon = ! empty($data['coupon_code']) ? Coupon::where('code', strtoupper($data['coupon_code']))->first() : null;
        $discount = $coupon?->discountFor($subtotal) ?? 0;
        $shipping = $subtotal > 50000 ? 0 : 750;
        $total = max(0, $subtotal - $discount + $shipping);

        $order = DB::transaction(function () use ($request, $data, $items, $subtotal, $discount, $shipping, $total, $coupon, $payments) {
            $order = Order::create([
                'user_id' => $request->user()?->id,
                'order_number' => 'CX'.now()->format('ymdHis').random_int(100, 999),
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'county' => $data['county'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_total' => $shipping,
                'total' => $total,
                'coupon_code' => $coupon?->code,
                'payment_method' => $data['payment_method'],
                'status' => 'pending',
            ]);

            foreach ($items as $item) {
                $product = $item['product'];
                $quantity = min($item['quantity'], $product->stock_quantity);
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'quantity' => $quantity,
                    'price' => $product->effective_price,
                    'total' => $quantity * $product->effective_price,
                ]);
                $product->decrement('stock_quantity', $quantity);
                $product->increment('sold_count', $quantity);
            }

            $payload = $payments->initialize($order);
            $order->update([
                'payment_status' => $payload['status'],
                'payment_reference' => $payload['reference'],
                'payment_payload' => $payload,
            ]);
            $coupon?->increment('used_count');

            $this->clearCart($request, $data);

            return $order;
        });

        return response()->json($order->load('items.product.images'), 201);
    }

    private function checkoutItems(Request $request, array $data)
    {
        if (! empty($data['items'])) {
            return collect($data['items'])->map(fn ($item) => [
                'product' => Product::active()->with('images')->findOrFail($item['product_id']),
                'quantity' => $item['quantity'],
            ]);
        }

        $identity = $request->user()
            ? ['user_id' => $request->user()->id]
            : ['session_id' => $request->header('X-Cart-Session') ?: ($data['session_id'] ?? 'guest')];

        return CartItem::where($identity)->with('product.images')->get()
            ->map(fn ($item) => ['product' => $item->product, 'quantity' => $item->quantity]);
    }

    private function clearCart(Request $request, array $data): void
    {
        $identity = $request->user()
            ? ['user_id' => $request->user()->id]
            : ['session_id' => $request->header('X-Cart-Session') ?: ($data['session_id'] ?? 'guest')];

        CartItem::where($identity)->delete();
    }
}
