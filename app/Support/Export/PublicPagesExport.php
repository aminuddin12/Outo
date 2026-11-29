<?php

namespace App\Support\Export;

use App\Models\Cms\PublicPage;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PublicPagesExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return PublicPage::query()->ordered()->with('tags')->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Slug',
            'Title',
            'Description',
            'Meta Title',
            'Meta Description',
            'Robots',
            'Published',
            'Tags',
            'Updated At',
        ];
    }

    public function map(mixed $row): array
    {
        assert($row instanceof PublicPage);

        return [
            $row->id,
            $row->slug,
            $row->title,
            $row->description ?? '',
            $row->meta_title ?? '',
            $row->meta_description ?? '',
            $row->robots,
            $row->is_published ? 'yes' : 'no',
            $row->tags->pluck('name')->implode(', '),
            $row->updated_at?->toISOString() ?? '',
        ];
    }
}
