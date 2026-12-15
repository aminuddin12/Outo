<?php

namespace App\Support\Import;

use App\Helpers\SlugHelper;
use App\Models\Cms\PublicPage;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class PublicPagesImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row): PublicPage
    {
        $slug = SlugHelper::normalize((string) $row['slug']);
        $isPublished = filter_var($row['published'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return PublicPage::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'title' => (string) $row['title'],
                'description' => isset($row['description']) ? (string) $row['description'] : null,
                'meta_title' => isset($row['meta_title']) ? (string) $row['meta_title'] : null,
                'meta_description' => isset($row['meta_description']) ? (string) $row['meta_description'] : null,
                'robots' => isset($row['robots']) && $row['robots'] !== '' ? (string) $row['robots'] : 'index,follow',
                'is_published' => $isPublished,
                'status' => $isPublished ? 'published' : 'draft',
                'published_at' => $isPublished ? now() : null,
            ],
        );
    }

    public function rules(): array
    {
        return [
            'slug' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
