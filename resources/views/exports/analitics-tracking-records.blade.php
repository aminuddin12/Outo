<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tracking Records Export</title>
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
    <h1>Analitics - Tracking Records ({{ strtoupper($scope) }})</h1>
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

    <table class="data">
        <thead>
            <tr>
                @if ($scope === 'countries')
                    <th>Country</th>
                    <th>Continent</th>
                    <th>Visitors</th>
                    <th>Visits</th>
                    <th>Actions</th>
                    <th>Total Records</th>
                    <th>Last Seen</th>
                @elseif ($scope === 'os')
                    <th>Operating System</th>
                    <th>Top Browser</th>
                    <th>Top Device</th>
                    <th>Visitors</th>
                    <th>Total Records</th>
                    <th>Last Seen</th>
                @elseif ($scope === 'visit_time')
                    <th>Date</th>
                    <th>Time</th>
                    <th>User Type</th>
                    <th>Visitors</th>
                    <th>Total Records</th>
                    <th>Top Page</th>
                @elseif ($scope === 'map_clusters')
                    <th>Continent / Country</th>
                    <th>Province / City</th>
                    <th>District / Village</th>
                    <th>Coordinates</th>
                    <th>Visitors</th>
                    <th>Total Records</th>
                @else
                    <th>Date &amp; Time</th>
                    <th>User Type</th>
                    <th>Visitor</th>
                    <th>Geo Hierarchy</th>
                    <th>OS / Device</th>
                    <th>Page &amp; Action</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    @if ($scope === 'countries')
                        <td>{{ ($row['country_name'] ?? '-') . ' (' . ($row['country_code'] ?? '-') . ')' }}</td>
                        <td>{{ $row['continent'] ?? '-' }}</td>
                        <td>{{ $row['unique_visitors'] ?? 0 }}</td>
                        <td>{{ $row['visits_count'] ?? 0 }}</td>
                        <td>{{ $row['actions_count'] ?? 0 }}</td>
                        <td>{{ $row['total_records'] ?? 0 }}</td>
                        <td>{{ $row['last_seen_at'] ?? '-' }}</td>
                    @elseif ($scope === 'os')
                        <td>{{ $row['os'] ?? '-' }}</td>
                        <td>{{ $row['top_browser'] ?? '-' }}</td>
                        <td>{{ $row['top_device'] ?? '-' }}</td>
                        <td>{{ $row['unique_visitors'] ?? 0 }}</td>
                        <td>{{ $row['total_records'] ?? 0 }}</td>
                        <td>{{ $row['last_seen_at'] ?? '-' }}</td>
                    @elseif ($scope === 'visit_time')
                        <td>{{ $row['date'] ?? '-' }}</td>
                        <td>{{ $row['time_slot'] ?? '-' }}</td>
                        <td>{{ $row['user_type'] ?? 'guest' }}</td>
                        <td>{{ $row['unique_visitors'] ?? 0 }}</td>
                        <td>{{ $row['total_records'] ?? 0 }}</td>
                        <td>/{{ $row['top_page'] ?? '' }}</td>
                    @elseif ($scope === 'map_clusters')
                        <td>{{ ($row['continent'] ?? '-') . ' / ' . ($row['country_name'] ?? '-') }}</td>
                        <td>{{ ($row['region_name'] ?? '-') . ' / ' . ($row['city'] ?? '-') }}</td>
                        <td>{{ ($row['district'] ?? '-') . ' / ' . ($row['village'] ?? '-') }}</td>
                        <td>{{ ($row['latitude'] ?? '') . ', ' . ($row['longitude'] ?? '') }}</td>
                        <td>{{ $row['unique_visitors'] ?? 0 }}</td>
                        <td>{{ $row['total_records'] ?? 0 }}</td>
                    @else
                        <td>{{ $row['occurred_at'] ?? '-' }}</td>
                        <td>{{ $row['user_type'] ?? 'guest' }}</td>
                        <td>{{ ($row['user_name'] ?? 'Anonymous') . ' (' . ($row['ip_masked'] ?? '-') . ')' }}</td>
                        <td>{{ ($row['continent'] ?? '-') . ' > ' . ($row['country_name'] ?? '-') . ' > ' . ($row['region_name'] ?? '-') . ' > ' . ($row['city'] ?? '-') }}</td>
                        <td>{{ ($row['os'] ?? '-') . ' / ' . ($row['device_type'] ?? '-') }}</td>
                        <td>/{{ ($row['slug'] ?? '') . ' (' . ($row['action_name'] ?? '-') . ')' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
