<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SalesReportExporter;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function __construct(private readonly SalesReportExporter $exporter) {}

    public function sales(Request $request): View
    {
        [$from, $to] = $this->range($request);
        $summary = $this->summary($from, $to);
        $daily = $this->daily($from, $to);
        $topProducts = $this->topProducts($from, $to);

        return view('admin.reports.sales', compact('from', 'to', 'summary', 'daily', 'topProducts'));
    }

    public function exportSales(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $content = $this->exporter->xlsx(
            (string) config('app.store_name'),
            $from,
            $to,
            $this->summary($from, $to),
            $this->daily($from, $to),
            $this->topProducts($from, $to),
        );
        $fileName = 'sales-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function printSales(Request $request): View
    {
        [$from, $to] = $this->range($request);

        $summary = $this->summary($from, $to);
        $daily = $this->daily($from, $to);
        $topProducts = $this->topProducts($from, $to);

        return view('admin.reports.sales-print', compact('from', 'to', 'summary', 'daily', 'topProducts'));
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = filled($data['from'] ?? null) ? Carbon::parse($data['from'])->startOfDay() : null;
        $to = filled($data['to'] ?? null) ? Carbon::parse($data['to'])->endOfDay() : null;

        if ($from === null && $to === null) {
            $from = now()->subDays(29)->startOfDay();
            $to = now()->endOfDay();
        } elseif ($from === null) {
            $from = $to->copy()->subDays(29)->startOfDay();
        } elseif ($to === null) {
            $to = now()->endOfDay();
        }

        if ($from->gt($to)) {
            throw ValidationException::withMessages([
                'from' => 'The start date must be on or before the end date.',
            ]);
        }

        return [$from, $to];
    }

    /**
     * @return array{orders: int, items: int, subtotal: float, discount: float, shipping: float, tax: float, total: float, paid_revenue: float, average_order: float, cancelled: int}
     */
    private function summary(Carbon $from, Carbon $to): array
    {
        $row = $this->orderQuery($from, $to)
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(subtotal), 0) as subtotal')
            ->selectRaw('COALESCE(SUM(discount), 0) as discount')
            ->selectRaw('COALESCE(SUM(shipping), 0) as shipping')
            ->selectRaw('COALESCE(SUM(tax), 0) as tax')
            ->selectRaw('COALESCE(SUM(total), 0) as total')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END), 0) as paid_revenue")
            ->first();

        $orders = (int) ($row->orders_count ?? 0);
        $items = (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', 'cancelled')
            ->sum('order_items.quantity');

        $total = round((float) ($row->total ?? 0), 2);
        $cancelled = Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', 'cancelled')
            ->count();

        return [
            'orders' => $orders,
            'items' => $items,
            'subtotal' => round((float) ($row->subtotal ?? 0), 2),
            'discount' => round((float) ($row->discount ?? 0), 2),
            'shipping' => round((float) ($row->shipping ?? 0), 2),
            'tax' => round((float) ($row->tax ?? 0), 2),
            'total' => $total,
            'paid_revenue' => round((float) ($row->paid_revenue ?? 0), 2),
            'average_order' => $orders > 0 ? round($total / $orders, 2) : 0.0,
            'cancelled' => $cancelled,
        ];
    }

    private function daily(Carbon $from, Carbon $to): Collection
    {
        return $this->orderQuery($from, $to)
            ->selectRaw('DATE(created_at) as day')
            ->selectRaw('COUNT(*) as orders_count')
            ->selectRaw('COALESCE(SUM(subtotal), 0) as subtotal')
            ->selectRaw('COALESCE(SUM(discount), 0) as discount')
            ->selectRaw('COALESCE(SUM(shipping), 0) as shipping')
            ->selectRaw('COALESCE(SUM(tax), 0) as tax')
            ->selectRaw('COALESCE(SUM(total), 0) as total')
            ->groupByRaw('DATE(created_at)')
            ->orderByRaw('DATE(created_at)')
            ->get();
    }

    private function topProducts(Carbon $from, Carbon $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', 'cancelled')
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as units_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();
    }

    /** @return Builder<Order> */
    private function orderQuery(CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Order::query()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', 'cancelled');
    }
}
