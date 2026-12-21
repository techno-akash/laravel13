<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - {{ config('app.store_name') }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #fff;
            color: #111;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .print-page {
            max-width: 1180px;
            margin: 0 auto;
            padding: 24px 32px 40px;
        }

        .print-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 16px;
        }

        .print-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 38px;
            padding: 0 14px;
            border: 1px solid #d1d5db;
            border-radius: 7px;
            background: #fff;
            color: #111827;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .print-button:hover {
            background: #f9fafb;
        }

        .print-button.primary {
            border-color: #111827;
            background: #111827;
            color: #fff;
        }

        .report-header {
            width: 100%;
            margin: 0 0 24px;
            border-collapse: collapse;
        }

        .report-header td {
            padding: 8px 10px;
            border: 1px solid #d9d9d9;
            color: #111;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.35;
            text-align: left;
        }

        .report-header .company {
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .print-section-title {
            margin: 0 0 8px;
            color: #333;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .print-table {
            width: 100%;
            margin: 0 0 24px;
            border-collapse: collapse;
            font-size: 12px;
        }

        .print-table th,
        .print-table td {
            padding: 7px 9px;
            border: 1px solid #d9d9d9;
            color: #111;
            line-height: 1.35;
            text-align: left;
            vertical-align: middle;
        }

        .print-table th {
            background: #f7f7f7;
            font-weight: 700;
            white-space: nowrap;
        }

        .print-table td.numeric,
        .print-table th.numeric {
            font-variant-numeric: tabular-nums;
            text-align: right;
            white-space: nowrap;
        }

        .print-table td.nowrap {
            white-space: nowrap;
        }

        .print-summary th {
            background: #f7f7f7;
        }

        .print-summary tbody tr:nth-child(2) td {
            padding-bottom: 10px;
        }

        .print-summary tbody tr:nth-child(3) th {
            border-top: 2px solid #d9d9d9;
        }

        .print-empty {
            margin: 0 0 24px;
            padding: 16px;
            border: 1px solid #d9d9d9;
            color: #666;
            font-size: 12px;
            text-align: center;
        }

        .print-note {
            margin: 0;
            color: #666;
            font-size: 11px;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {
            .print-page {
                max-width: none;
                margin: 0;
                padding: 0;
            }

            .print-actions {
                display: none;
            }

            .report-header,
            .print-table tr,
            .print-empty {
                page-break-inside: avoid;
            }

            .print-section-title {
                page-break-after: avoid;
            }
        }
    </style>
</head>

<body>
    <div class="print-page">
        <div class="print-actions">
            <a href="{{ route('admin.reports.sales', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="print-button">Back to Report</a>
            <button type="button" class="print-button primary" onclick="window.print()">Print / Save as PDF</button>
        </div>

        <table class="report-header" aria-label="Report header">
            <tbody>
                <tr>
                    <td class="company">{{ config('app.store_name') }}</td>
                </tr>
                <tr>
                    <td>Sales Report</td>
                </tr>
                <tr>
                    <td>{{ $from->format('m/d/Y') }} - {{ $to->format('m/d/Y') }}</td>
                </tr>
            </tbody>
        </table>

        <h1 class="print-section-title">Summary</h1>
        <table class="print-table print-summary">
            <tbody>
                <tr>
                    <th>Orders</th>
                    <th>Items Sold</th>
                    <th>Subtotal</th>
                    <th>Discounts</th>
                    <th>Shipping</th>
                </tr>
                <tr>
                    <td class="numeric">{{ number_format($summary['orders']) }}</td>
                    <td class="numeric">{{ number_format($summary['items']) }}</td>
                    <td class="numeric">${{ number_format($summary['subtotal'], 2) }}</td>
                    <td class="numeric">-${{ number_format($summary['discount'], 2) }}</td>
                    <td class="numeric">${{ number_format($summary['shipping'], 2) }}</td>
                </tr>
                <tr>
                    <th>Tax</th>
                    <th>Net Sales</th>
                    <th>Paid Revenue</th>
                    <th>Average Order</th>
                    <th>Cancelled Orders</th>
                </tr>
                <tr>
                    <td class="numeric">${{ number_format($summary['tax'], 2) }}</td>
                    <td class="numeric">${{ number_format($summary['total'], 2) }}</td>
                    <td class="numeric">${{ number_format($summary['paid_revenue'], 2) }}</td>
                    <td class="numeric">${{ number_format($summary['average_order'], 2) }}</td>
                    <td class="numeric">{{ number_format($summary['cancelled']) }}</td>
                </tr>
            </tbody>
        </table>

        <h2 class="print-section-title">Daily Breakdown</h2>
        @if ($daily->isEmpty())
            <p class="print-empty">No orders found in this date range.</p>
        @else
            <table class="print-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th class="numeric">Orders</th>
                        <th class="numeric">Subtotal</th>
                        <th class="numeric">Discount</th>
                        <th class="numeric">Shipping</th>
                        <th class="numeric">Tax</th>
                        <th class="numeric">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daily as $row)
                        <tr>
                            <td class="nowrap">{{ \Illuminate\Support\Carbon::parse($row->day)->format('m/d/Y') }}</td>
                            <td class="numeric">{{ number_format($row->orders_count) }}</td>
                            <td class="numeric">${{ number_format((float) $row->subtotal, 2) }}</td>
                            <td class="numeric">-${{ number_format((float) $row->discount, 2) }}</td>
                            <td class="numeric">${{ number_format((float) $row->shipping, 2) }}</td>
                            <td class="numeric">${{ number_format((float) $row->tax, 2) }}</td>
                            <td class="numeric">${{ number_format((float) $row->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <h2 class="print-section-title">Top Products</h2>
        @if ($topProducts->isEmpty())
            <p class="print-empty">No products sold in this date range.</p>
        @else
            <table class="print-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th class="numeric">Units Sold</th>
                        <th class="numeric">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topProducts as $product)
                        <tr>
                            <td>{{ $product->product_name }}</td>
                            <td class="numeric">{{ number_format((int) $product->units_sold) }}</td>
                            <td class="numeric">${{ number_format((float) $product->revenue, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p class="print-note">Generated {{ now()->format('m/d/Y H:i') }} · Cancelled orders are excluded from sales totals.</p>
    </div>

    <script>
        window.addEventListener('load', () => {
            window.setTimeout(() => window.print(), 150);
        });
    </script>
</body>

</html>
