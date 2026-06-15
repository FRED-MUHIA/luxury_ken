<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return response()->json([
            'metrics' => [
                'revenue' => Order::whereIn('payment_status', ['payment_on_delivery', 'paid', 'awaiting_transfer'])->sum('total'),
                'orders' => Order::count(),
                'customers' => User::where('role', 'customer')->count(),
                'products' => Product::count(),
            ],
            'top_selling' => Product::with(['brand', 'images'])->orderByDesc('sold_count')->limit(8)->get(),
            'recent_orders' => Order::with('items')->latest()->limit(8)->get(),
        ]);
    }

    public function customers()
    {
        return response()->json(User::where('role', 'customer')->withCount('orders')->latest()->paginate(20));
    }
}
