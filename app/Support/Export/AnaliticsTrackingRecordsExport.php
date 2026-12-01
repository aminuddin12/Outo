<?php

namespace App\Support\Export;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AnaliticsTrackingRecordsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly array $rows,
        private readonly string $scope = 'timeline',
    ) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return match ($this->scope) {
            'countries' => ['Country', 'Code', 'Continent', 'Visitors', 'Visits', 'Actions', 'Total Records', 'Last Seen At'],
            'os' => ['Operating System', 'Top Browser', 'Top Device', 'Visitors', 'Visits', 'Actions', 'Total Records', 'Last Seen At'],
            'visit_time' => ['Date', 'Time Slot', 'User Type', 'Unique Visitors', 'Visits', 'Actions', 'Total Records', 'Top Page', 'Last Seen At'],
            'map_clusters' => ['Continent', 'Country', 'Province', 'City', 'District', 'Village', 'Latitude', 'Longitude', 'Geo Source', 'Visitors', 'Total Records', 'Last Seen At'],
            default => ['Occurred At', 'User Type', 'Visitor', 'IP Masked', 'Continent', 'Country', 'Province', 'City', 'District', 'Village', 'Geo Source', 'OS', 'Browser', 'Device', 'Page', 'Action'],
        };
    }

    public function map(mixed $row): array
    {
        assert(is_array($row));

        return match ($this->scope) {
            'countries' => [
                (string) ($row['country_name'] ?? 'Unknown'),
                (string) ($row['country_code'] ?? 'XX'),
                (string) ($row['continent'] ?? 'Asia'),
                (int) ($row['unique_visitors'] ?? 0),
                (int) ($row['visits_count'] ?? 0),
                (int) ($row['actions_count'] ?? 0),
                (int) ($row['total_records'] ?? 0),
                (string) ($row['last_seen_at'] ?? '-'),
            ],
            'os' => [
                (string) ($row['os'] ?? 'Unknown'),
                (string) ($row['top_browser'] ?? 'Unknown'),
                (string) ($row['top_device'] ?? 'desktop'),
                (int) ($row['unique_visitors'] ?? 0),
                (int) ($row['visits_count'] ?? 0),
                (int) ($row['actions_count'] ?? 0),
                (int) ($row['total_records'] ?? 0),
                (string) ($row['last_seen_at'] ?? '-'),
            ],
            'visit_time' => [
                (string) ($row['date'] ?? '-'),
                (string) ($row['time_slot'] ?? '-'),
                (string) ($row['user_type'] ?? 'guest'),
                (int) ($row['unique_visitors'] ?? 0),
                (int) ($row['visits_count'] ?? 0),
                (int) ($row['actions_count'] ?? 0),
                (int) ($row['total_records'] ?? 0),
                '/'.ltrim((string) ($row['top_page'] ?? ''), '/'),
                (string) ($row['last_seen_at'] ?? '-'),
            ],
            'map_clusters' => [
                (string) ($row['continent'] ?? 'Asia'),
                (string) ($row['country_name'] ?? 'Unknown'),
                (string) ($row['region_name'] ?? '-'),
                (string) ($row['city'] ?? 'Unknown'),
                (string) ($row['district'] ?? '-'),
                (string) ($row['village'] ?? '-'),
                (string) ($row['latitude'] ?? ''),
                (string) ($row['longitude'] ?? ''),
                (string) ($row['geo_source'] ?? ''),
                (int) ($row['unique_visitors'] ?? 0),
                (int) ($row['total_records'] ?? 0),
                (string) ($row['last_seen_at'] ?? '-'),
            ],
            default => [
                (string) ($row['occurred_at'] ?? '-'),
                (string) ($row['user_type'] ?? 'guest'),
                (string) ($row['user_name'] ?? 'Anonymous Visitor'),
                (string) ($row['ip_masked'] ?? '-'),
                (string) ($row['continent'] ?? 'Asia'),
                (string) ($row['country_name'] ?? 'Unknown'),
                (string) ($row['region_name'] ?? '-'),
                (string) ($row['city'] ?? 'Unknown'),
                (string) ($row['district'] ?? '-'),
                (string) ($row['village'] ?? '-'),
                (string) ($row['geo_source'] ?? 'ip_fallback'),
                (string) ($row['os'] ?? 'Unknown'),
                (string) ($row['browser'] ?? 'Unknown'),
                (string) ($row['device_type'] ?? 'desktop'),
                '/'.ltrim((string) ($row['slug'] ?? ''), '/'),
                (string) ($row['action_name'] ?? 'page_view'),
            ],
        };
    }
}
