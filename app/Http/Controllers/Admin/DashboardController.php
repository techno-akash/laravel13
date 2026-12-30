<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = Cache::remember('admin.dashboard.stats', now()->addMinute(), function (): array {
            $startOfDay = now()->startOfDay();
            $endOfDay = now()->endOfDay();

            return [
                'products' => Product::query()->count(),
                'orders' => Order::query()->count(),
                'coupons' => Coupon::query()->count(),
                'revenue' => (float) Order::query()->where('payment_status', 'paid')->sum('total'),
                'revenue_today' => (float) Order::query()
                    ->where('payment_status', 'paid')
                    ->whereBetween('created_at', [$startOfDay, $endOfDay])
                    ->sum('total'),
                'pending_orders' => Order::query()->whereIn('status', ['placed', 'processing'])->count(),
                'low_stock' => Product::query()->where('stock', '<=', 5)->count(),
            ];
        });

        $recentOrders = Order::query()->latest()->orderByDesc('id')->paginate(10)->fragment('recent-orders');
        $lowStockProducts = Product::query()
            ->where('stock', '<=', 5)
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'name', 'slug', 'sku', 'stock']);

        return view('admin.dashboard', compact('stats', 'recentOrders', 'lowStockProducts'));
    }
}
