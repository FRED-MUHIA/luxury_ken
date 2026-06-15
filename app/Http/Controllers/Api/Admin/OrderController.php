<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user', 'items')->latest();
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        return response()->json($query->paginate((int) $request->get('per_page', 20)));
    }

    public function show(Order $order)
    {
        return response()->json($order->load('user', 'items.product.images'));
    }

    public function update(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,processing,shipped,delivered,cancelled'],
            'payment_status' => ['nullable', 'in:pending,paid,failed,awaiting_transfer,payment_on_delivery,refunded'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
        ]);

        $order->update($data);

        return response()->json($order->load('items.product.images'));
    }
}
