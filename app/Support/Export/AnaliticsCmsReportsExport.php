<?php

namespace App\Support\Export;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AnaliticsCmsReportsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly array $rows,
        private readonly string $scope = 'all_reports',
    ) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        if ($this->scope === 'pages_summary') {
            return [
                'Page Title',
                'Slug',
                'Status',
                'Total Visits',
                'Unique Visitors',
                'Behavior Events',
                'Avg Scroll Depth (%)',
                'Avg Dwell Time (ms)',
                'Top Device',
                'Top Language',
                'Last Visited At',
            ];
        }

        return [
            'Visitor IP',
            'Visitor',
            'Pages Visited',
            'Visits',
            'Actions',
            'Total Records',
            'Latest Action',
            'Device',
            'Browser',
            'OS',
            'Languages',
            'Location',
            'Timezone',
            'Total Duration (ms)',
            'Status Code',
            'Risk Score',
            'Last Seen At',
        ];
    }

    public function map(mixed $row): array
    {
        assert(is_array($row));

        if ($this->scope === 'pages_summary') {
            return [
                (string) ($row['title'] ?? ''),
                (string) ($row['slug'] ?? ''),
                (string) ($row['status'] ?? ''),
                (int) ($row['views'] ?? 0),
                (int) ($row['unique_visitors'] ?? 0),
                (int) ($row['events_count'] ?? 0),
                (int) ($row['avg_scroll_depth'] ?? 0),
                (int) ($row['avg_duration_ms'] ?? 0),
                (string) ($row['top_device'] ?? ''),
                (string) ($row['top_language'] ?? ''),
                (string) ($row['last_visited_at'] ?? ''),
            ];
        }

        $pages = is_array($row['pages_visited'] ?? null)
            ? implode(', ', array_map(fn (string $p): string => '/'.$p, $row['pages_visited']))
            : '/'.($row['slug'] ?? '');

        $languages = is_array($row['languages'] ?? null)
            ? strtoupper(implode(', ', $row['languages']))
            : strtoupper((string) ($row['language'] ?? 'en'));

        return [
            (string) ($row['ip_masked'] ?? '-'),
            (string) ($row['user_name'] ?? 'Anonymous Visitor'),
            $pages,
            (int) ($row['visits_count'] ?? 0),
            (int) ($row['actions_count'] ?? 0),
            (int) ($row['total_records'] ?? 1),
            (string) ($row['action_name'] ?? ''),
            (string) ($row['device_type'] ?? ''),
            (string) ($row['browser'] ?? ''),
            (string) ($row['os'] ?? ''),
            $languages,
            (string) ($row['location_label'] ?? ''),
            (string) ($row['timezone'] ?? ''),
            (int) ($row['duration_ms'] ?? 0),
            (int) ($row['status_code'] ?? 200),
            (int) ($row['risk_score'] ?? 0),
            (string) ($row['occurred_at'] ?? ''),
        ];
    }
}
