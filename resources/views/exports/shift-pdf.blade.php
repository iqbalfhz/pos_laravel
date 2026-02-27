<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Shift Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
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
            border-left: 4px solid #2196F3;
            text-align: center;
        }

        .stat-box h3 {
            margin: 0;
            font-size: 12px;
            color: #666;
        }

        .stat-box p {
            margin: 5px 0 0 0;
            font-size: 16px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 10px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: left;
        }

        th {
            background-color: #2196F3;
            color: white;
            font-weight: bold;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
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
        <h1>Shift Report</h1>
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
            <h3>Total Shifts</h3>
            <p>{{ number_format($stats['total_shifts']) }}</p>
        </div>
        <div class="stat-box">
            <h3>Open Shifts</h3>
            <p>{{ number_format($stats['open_shifts']) }}</p>
        </div>
        <div class="stat-box">
            <h3>Closed Shifts</h3>
            <p>{{ number_format($stats['closed_shifts']) }}</p>
        </div>
        <div class="stat-box">
            <h3>Total Variance</h3>
            <p>Rp {{ number_format(abs($stats['total_variance']), 0, ',', '.') }}</p>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center">ID</th>
                <th>Opened</th>
                <th>Closed</th>
                <th>Store</th>
                <th>Cashier</th>
                <th class="text-right">Opening</th>
                <th class="text-right">Closing</th>
                <th class="text-right">Expected</th>
                <th class="text-right">Variance</th>
                <th class="text-center">Sales</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shifts as $shift)
                <tr>
                    <td class="text-center">{{ $shift->id }}</td>
                    <td>{{ $shift->opened_at->format('d/m H:i') }}</td>
                    <td>{{ $shift->closed_at ? $shift->closed_at->format('d/m H:i') : '-' }}</td>
                    <td>{{ $shift->store->name }}</td>
                    <td>{{ $shift->cashier->name }}</td>
                    <td class="text-right">{{ number_format($shift->opening_cash_rp, 0, ',', '.') }}</td>
                    <td class="text-right">
                        {{ $shift->closing_cash_rp ? number_format($shift->closing_cash_rp, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">
                        {{ $shift->expected_cash_rp ? number_format($shift->expected_cash_rp, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right">
                        @if ($shift->difference_rp !== null)
                            <strong style="color: {{ $shift->difference_rp >= 0 ? 'green' : 'red' }}">
                                {{ number_format($shift->difference_rp, 0, ',', '.') }}
                            </strong>
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">{{ $shift->sales->count() }}</td>
                    <td class="text-center">{{ $shift->status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align: center; padding: 20px; color: #999;">
                        No shift data found for the selected filters.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>POS System - Shift Report</p>
    </div>
</body>

</html>
