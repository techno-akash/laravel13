<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'products' => Product::query()->count(),
            'orders' => Order::query()->count(),
            'coupons' => Coupon::query()->count(),
            'revenue' => (float) Order::query()->where('payment_status', 'paid')->sum('total'),
        ];

        $recentOrders = Order::query()->latest()->orderByDesc('id')->paginate(10)->fragment('recent-orders');

        return view('admin.dashboard', compact('stats', 'recentOrders'));
    }
}
