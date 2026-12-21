@extends('layouts.admin')

@section('title', 'Sales Report')

@section('content')
    <div class="page-head report-head">
        <div>
            <p class="report-company">{{ config('app.store_name') }}</p>
            <h1>Sales Report</h1>
            <p class="report-period">
                Period: {{ $from->format('M d, Y') }} – {{ $to->format('M d, Y') }}
                · Generated {{ now()->format('M d, Y H:i') }}
            </p>
        </div>
        <div class="actions">
            <a href="{{ route('admin.reports.sales.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="btn primary">
                <x-icon name="receipt" /> Download Excel
            </a>
            <a href="{{ route('admin.reports.sales.print', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"
                class="btn" target="_blank" rel="noopener">
                <x-icon name="printer" /> Print
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn ghost"><x-icon name="back" /> Orders</a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.reports.sales') }}" class="admin-report-filters" aria-label="Filter sales report">
        <label>
            <span>From</span>
            <input type="date" name="from" value="{{ $from->toDateString() }}" max="{{ now()->toDateString() }}">
        </label>
        <label>
            <span>To</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}">
        </label>
        <button type="submit" class="btn primary"><x-icon name="filter" /> Apply</button>
        <a href="{{ route('admin.reports.sales') }}" class="admin-table-reset"><x-icon name="refresh" /> Reset</a>
        @if ($errors->any())
            <p class="field-error" role="alert">{{ $errors->first() }}</p>
        @endif
    </form>

    <p class="muted report-exclusion-note">Cancelled orders are excluded from sales totals.</p>

    <div class="page-head report-section-head">
        <h2>Summary</h2>
    </div>

    <div class="stat-grid">
        <div class="stat">
            <div class="label">Orders</div>
            <div class="value">{{ number_format($summary['orders']) }}</div>
        </div>
        <div class="stat">
            <div class="label">Items Sold</div>
            <div class="value">{{ number_format($summary['items']) }}</div>
        </div>
        <div class="stat">
            <div class="label">Subtotal</div>
            <div class="value">${{ number_format($summary['subtotal'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Discounts</div>
            <div class="value">-${{ number_format($summary['discount'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Shipping</div>
            <div class="value">${{ number_format($summary['shipping'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Tax</div>
            <div class="value">${{ number_format($summary['tax'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Net Sales</div>
            <div class="value">${{ number_format($summary['total'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Paid Revenue</div>
            <div class="value">${{ number_format($summary['paid_revenue'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Average Order</div>
            <div class="value">${{ number_format($summary['average_order'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Cancelled Orders</div>
            <div class="value">{{ number_format($summary['cancelled']) }}</div>
        </div>
    </div>

    <section class="section">
        <div class="page-head report-section-head">
            <h2>Daily Breakdown</h2>
        </div>

        @if ($daily->isEmpty())
            <p class="report-empty">No orders found in this date range.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>Subtotal</th>
                            <th>Discount</th>
                            <th>Shipping</th>
                            <th>Tax</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daily as $row)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($row->day)->format('M d, Y') }}</td>
                                <td>{{ number_format($row->orders_count) }}</td>
                                <td>${{ number_format((float) $row->subtotal, 2) }}</td>
                                <td>-${{ number_format((float) $row->discount, 2) }}</td>
                                <td>${{ number_format((float) $row->shipping, 2) }}</td>
                                <td>${{ number_format((float) $row->tax, 2) }}</td>
                                <td>${{ number_format((float) $row->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="section">
        <div class="page-head report-section-head">
            <h2>Top Products</h2>
        </div>

        @if ($topProducts->isEmpty())
            <p class="report-empty">No products sold in this date range.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Units Sold</th>
                            <th>Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($topProducts as $product)
                            <tr>
                                <td>{{ $product->product_name }}</td>
                                <td>{{ number_format((int) $product->units_sold) }}</td>
                                <td>${{ number_format((float) $product->revenue, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
