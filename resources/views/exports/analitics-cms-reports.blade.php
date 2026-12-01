<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CMS Reports Export</title>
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
    <h1>Analitics - CMS Reports ({{ $scope === 'pages_summary' ? 'Pages Reports' : 'All Reports' }})</h1>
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

    @if ($scope === 'pages_summary')
        <table class="data">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Slug</th>
                    <th>Status</th>
                    <th>Visits</th>
                    <th>Unique Visitors</th>
                    <th>Actions</th>
                    <th>Avg Scroll</th>
                    <th>Avg Dwell (ms)</th>
                    <th>Top Device</th>
                    <th>Top Lang</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['title'] ?? '-' }}</td>
                        <td>/{{ $row['slug'] ?? '' }}</td>
                        <td>{{ $row['status'] ?? '-' }}</td>
                        <td>{{ $row['views'] ?? 0 }}</td>
                        <td>{{ $row['unique_visitors'] ?? 0 }}</td>
                        <td>{{ $row['events_count'] ?? 0 }}</td>
                        <td>{{ $row['avg_scroll_depth'] ?? 0 }}%</td>
                        <td>{{ $row['avg_duration_ms'] ?? 0 }}</td>
                        <td>{{ $row['top_device'] ?? '-' }}</td>
                        <td>{{ strtoupper((string) ($row['top_language'] ?? 'en')) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Last Seen</th>
                    <th>Visitor / IP</th>
                    <th>Pages Visited</th>
                    <th>Visits / Actions</th>
                    <th>Latest Action</th>
                    <th>Device / OS</th>
                    <th>Browser</th>
                    <th>Location</th>
                    <th>Lang</th>
                    <th>Status / Risk</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['occurred_at'] ?? '-' }}</td>
                        <td>{{ ($row['user_name'] ?? 'Anonymous') . ' (' . ($row['ip_masked'] ?? '-') . ')' }}</td>
                        <td>{{ is_array($row['pages_visited'] ?? null) ? implode(', ', $row['pages_visited']) : ($row['slug'] ?? '-') }}</td>
                        <td>{{ ($row['visits_count'] ?? 0) . ' / ' . ($row['actions_count'] ?? 0) }}</td>
                        <td>{{ $row['action_name'] ?? '-' }}</td>
                        <td>{{ ($row['device_type'] ?? '-') . ' / ' . ($row['os'] ?? '-') }}</td>
                        <td>{{ $row['browser'] ?? '-' }}</td>
                        <td>{{ $row['location_label'] ?? '-' }}</td>
                        <td>{{ strtoupper((string) ($row['language'] ?? 'en')) }}</td>
                        <td>{{ ($row['status_code'] ?? 200) . ' / ' . ($row['risk_score'] ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
