<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Sales Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .header p {
            margin: 5px 0;
            color: #666;
        }

        .filters {
            background: #f5f5f5;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .filters p {
            margin: 3px 0;
        }

        .stats {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .stat-box {
            flex: 1;
            padding: 10px;
            margin: 0 5px;
            background: #f9f9f9;
            border-left: 4px solid #4CAF50;
            text-align: center;
        }

        .stat-box h3 {
            margin: 0;
            font-size: 14px;
            color: #666;
        }

        .stat-box p {
            margin: 5px 0 0 0;
            font-size: 18px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-right {
            text-align: right;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>Sales Report</h1>
        <p>Generated on {{ now()->format('d F Y H:i:s') }}</p>
    </div>

    <div class="filters">
        <strong>Filters Applied:</strong>
        @if ($filters['date_from'] ?? null)
            <p>From: {{ \Carbon\Carbon::parse($filters['date_from'])->format('d M Y') }}</p>
        @endif
        @if ($filters['date_to'] ?? null)
            <p>To: {{ \Carbon\Carbon::parse($filters['date_to'])->format('d M Y') }}</p>
        @endif
        @if ($filters['store_id'] ?? null)
            <p>Store: {{ \App\Models\Store::find($filters['store_id'])->name }}</p>
        @endif
        @if ($filters['cashier_id'] ?? null)
            <p>Cashier: {{ \App\Models\User::find($filters['cashier_id'])->name }}</p>
        @endif
        @if ($filters['status'] ?? null)
            <p>Status: {{ $filters['status'] }}</p>
        @endif
    </div>

    <div class="stats">
        <div class="stat-box">
            <h3>Total Sales</h3>
            <p>{{ number_format($stats['total_sales']) }}</p>
        </div>
        <div class="stat-box">
            <h3>Total Revenue</h3>
            <p>Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
        </div>
        <div class="stat-box">
            <h3>Total Discount</h3>
            <p>Rp {{ number_format($stats['total_discount'], 0, ',', '.') }}</p>
        </div>
        <div class="stat-box">
            <h3>Voided Sales</h3>
            <p>{{ number_format($stats['voided_sales']) }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Invoice</th>
                <th>Date</th>
                <th>Store</th>
                <th>Cashier</th>
                <th class="text-right">Subtotal</th>
                <th class="text-right">Discount</th>
                <th class="text-right">Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td>{{ $sale->invoice_no }}</td>
                    <td>{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $sale->store->name }}</td>
                    <td>{{ $sale->cashier->name }}</td>
                    <td class="text-right">{{ number_format($sale->subtotal_rp, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($sale->discount_rp, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>{{ number_format($sale->total_rp, 0, ',', '.') }}</strong></td>
                    <td>{{ $sale->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #999;">
                        No sales data found for the selected filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>POS System - Sales Report</p>
    </div>
</body>

</html>
