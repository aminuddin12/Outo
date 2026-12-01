<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Reports Export</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; margin: 16px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { font-size: 9px; color: #6b7280; margin-bottom: 12px; }
        .kpis { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpis td { border: 1px solid #d1d5db; padding: 6px 8px; background: #f9fafb; width: 25%; }
        .kpi-title { font-size: 8px; text-transform: uppercase; color: #6b7280; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #e5e7eb; padding: 5px 6px; text-align: left; }
        table.data th { background: #1f2937; color: #ffffff; font-size: 9px; }
        table.data tr:nth-child(even) { background: #f9fafb; }
    </style>
</head>
<body>
    <h1>Analitics - System Reports ({{ strtoupper($category) }})</h1>
    <div class="meta">Generated at: {{ $generatedAt }}</div>

    <table class="kpis">
        <tr>
            @foreach ($kpis as $kpi)
                <td>
                    <div class="kpi-title">{{ $kpi['title'] }}</div>
                    <div class="kpi-val">{{ $kpi['value'] }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    @if ($category === 'security')
        <table class="data">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Category</th>
                    <th>Severity</th>
                    <th>IP Address</th>
                    <th>Reason</th>
                    <th>Target</th>
                    <th>Risk Score</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['occurred_at'] ?? '-' }}</td>
                        <td>{{ $row['category'] ?? '-' }}</td>
                        <td>{{ $row['severity'] ?? '-' }}</td>
                        <td>{{ $row['ip_address'] ?? '-' }}</td>
                        <td>{{ $row['reason'] ?? '-' }}</td>
                        <td>{{ $row['target'] ?? '-' }}</td>
                        <td>{{ $row['risk_score'] ?? 0 }}</td>
                        <td>{{ $row['status_code'] ?? 0 }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($category === 'user_actions')
        <table class="data">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Event</th>
                    <th>Status</th>
                    <th>Description</th>
                    <th>Device / Browser</th>
                    <th>IP Address</th>
                    <th>Location</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['occurred_at'] ?? '-' }}</td>
                        <td>{{ $row['user_name'] ?? '-' }}</td>
                        <td>{{ $row['email'] ?? '-' }}</td>
                        <td>{{ $row['event_type'] ?? '-' }}</td>
                        <td>{{ $row['status'] ?? '-' }}</td>
                        <td>{{ $row['description'] ?? '-' }}</td>
                        <td>{{ ($row['device_type'] ?? '-') . ' / ' . ($row['browser'] ?? '-') }}</td>
                        <td>{{ $row['ip_address'] ?? '-' }}</td>
                        <td>{{ $row['location'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Source</th>
                    <th>Level</th>
                    <th>Category</th>
                    <th>Message</th>
                    <th>URL / File</th>
                    <th>User</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['occurred_at'] ?? '-' }}</td>
                        <td>{{ $row['source'] ?? '-' }}</td>
                        <td>{{ $row['level'] ?? '-' }}</td>
                        <td>{{ $row['category'] ?? '-' }}</td>
                        <td>{{ $row['message'] ?? '-' }}</td>
                        <td>{{ $row['url'] ?? '-' }}</td>
                        <td>{{ $row['user_name'] ?? '-' }}</td>
                        <td>{{ $row['ip_address'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
