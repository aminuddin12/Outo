<?php

namespace App\Support\Export;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AnaliticsSystemReportsExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly array $rows,
        private readonly string $category = 'logs',
    ) {}

    public function collection(): Collection
    {
        return collect($this->rows);
    }

    public function headings(): array
    {
        return match ($this->category) {
            'security' => [
                'ID',
                'Category',
                'Severity',
                'IP Address',
                'Reason',
                'Target',
                'Risk Score',
                'Status Code',
                'Device',
                'Occurred At',
            ],
            'user_actions' => [
                'ID',
                'Category',
                'User Name',
                'Email',
                'Event Type',
                'Status',
                'Description',
                'IP Address',
                'Device',
                'Browser',
                'OS',
                'Location',
                'Occurred At',
            ],
            default => [
                'ID',
                'Source',
                'Level',
                'Category',
                'Message',
                'URL / File',
                'User',
                'IP Address',
                'Occurred At',
            ],
        };
    }

    public function map(mixed $row): array
    {
        assert(is_array($row));

        return match ($this->category) {
            'security' => [
                (string) ($row['id'] ?? ''),
                (string) ($row['category'] ?? ''),
                (string) ($row['severity'] ?? ''),
                (string) ($row['ip_address'] ?? ''),
                (string) ($row['reason'] ?? ''),
                (string) ($row['target'] ?? ''),
                (int) ($row['risk_score'] ?? 0),
                (int) ($row['status_code'] ?? 0),
                (string) ($row['device_type'] ?? ''),
                (string) ($row['occurred_at'] ?? ''),
            ],
            'user_actions' => [
                (string) ($row['id'] ?? ''),
                (string) ($row['category'] ?? ''),
                (string) ($row['user_name'] ?? ''),
                (string) ($row['email'] ?? ''),
                (string) ($row['event_type'] ?? ''),
                (string) ($row['status'] ?? ''),
                (string) ($row['description'] ?? ''),
                (string) ($row['ip_address'] ?? ''),
                (string) ($row['device_type'] ?? ''),
                (string) ($row['browser'] ?? ''),
                (string) ($row['os'] ?? ''),
                (string) ($row['location'] ?? ''),
                (string) ($row['occurred_at'] ?? ''),
            ],
            default => [
                (string) ($row['id'] ?? ''),
                (string) ($row['source'] ?? ''),
                (string) ($row['level'] ?? ''),
                (string) ($row['category'] ?? ''),
                (string) ($row['message'] ?? ''),
                (string) ($row['url'] ?? ''),
                (string) ($row['user_name'] ?? ''),
                (string) ($row['ip_address'] ?? ''),
                (string) ($row['occurred_at'] ?? ''),
            ],
        };
    }
}
