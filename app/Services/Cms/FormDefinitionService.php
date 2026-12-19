<?php

namespace App\Services\Cms;

use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Models\User\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormDefinitionService
{
    public const ALLOWED_STATUSES = ['draft', 'published', 'archived'];

    public const ALLOWED_SPAM_POLICIES = ['none', 'honeypot', 'rate_limit', 'captcha'];

    public const MAX_RETENTION_PERIOD = '1_year';

    public function create(array $validated, User $actor): FormDefinition
    {
        return DB::transaction(function () use ($validated, $actor): FormDefinition {
            $definition = FormDefinition::query()->create([
                'name' => $validated['name'],
                'slug' => $validated['slug'] ?? Str::slug($validated['name']),
                'description' => $validated['description'] ?? null,
                'status' => $validated['status'] ?? 'draft',
                'consent_wording' => $validated['consent_wording'] ?? null,
                'consent_version' => $validated['consent_version'] ?? null,
                'spam_policy' => $validated['spam_policy'] ?? 'none',
                'retention_period' => $validated['retention_period'] ?? self::MAX_RETENTION_PERIOD,
                'pii_fields' => $validated['pii_fields'] ?? [],
                'searchable_fields' => $validated['searchable_fields'] ?? [],
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            activity()
                ->performedOn($definition)
                ->causedBy($actor)
                ->withProperties(['slug' => $definition->slug, 'status' => $definition->status])
                ->log('form_definition.created');

            return $definition;
        });
    }

    public function publish(FormDefinition $definition, User $actor): FormDefinition
    {
        return DB::transaction(function () use ($definition, $actor): FormDefinition {
            $revision = $definition->publishedRevision()->first();

            if ($revision === null) {
                $latest = $definition->revisions()->orderBy('revision_number', 'desc')->first();
                $revisionNumber = $latest === null ? 1 : (int) $latest->revision_number + 1;

                $revision = FormRevision::query()->create([
                    'form_definition_id' => $definition->getKey(),
                    'revision_number' => $revisionNumber,
                    'schema' => $this->captureSchema($definition),
                    'consent_wording' => $definition->consent_wording,
                    'consent_version' => $definition->consent_version,
                    'is_published' => true,
                    'published_at' => Carbon::now('UTC'),
                    'created_by' => $actor->getKey(),
                ]);
            } else {
                $revision->update([
                    'schema' => $this->captureSchema($definition),
                    'consent_wording' => $definition->consent_wording,
                    'consent_version' => $definition->consent_version,
                    'is_published' => true,
                    'published_at' => Carbon::now('UTC'),
                ]);
            }

            $definition->update([
                'status' => 'published',
                'published_at' => Carbon::now('UTC'),
                'updated_by' => $actor->getKey(),
            ]);

            activity()
                ->performedOn($definition)
                ->causedBy($actor)
                ->withProperties(['slug' => $definition->slug, 'revision' => $revision->revision_number])
                ->log('form_definition.published');

            return $definition->refresh();
        });
    }

    public function archive(FormDefinition $definition, User $actor): void
    {
        $definition->update([
            'status' => 'archived',
            'updated_by' => $actor->getKey(),
        ]);

        activity()
            ->performedOn($definition)
            ->causedBy($actor)
            ->withProperties(['slug' => $definition->slug])
            ->log('form_definition.archived');
    }

    public function updateDefinition(FormDefinition $definition, array $validated, User $actor): FormDefinition
    {
        $definition->update(array_filter([
            'name' => $validated['name'] ?? null,
            'slug' => $validated['slug'] ?? null,
            'description' => $validated['description'] ?? null,
            'consent_wording' => $validated['consent_wording'] ?? null,
            'consent_version' => $validated['consent_version'] ?? null,
            'spam_policy' => $validated['spam_policy'] ?? null,
            'retention_period' => $validated['retention_period'] ?? null,
            'pii_fields' => $validated['pii_fields'] ?? null,
            'searchable_fields' => $validated['searchable_fields'] ?? null,
            'updated_by' => $actor->getKey(),
        ]));

        activity()
            ->performedOn($definition)
            ->causedBy($actor)
            ->withProperties(['slug' => $definition->slug])
            ->log('form_definition.updated');

        return $definition->refresh();
    }

    public function getPublishedRevision(FormDefinition $definition): ?FormRevision
    {
        return $definition->publishedRevision()->first();
    }

    private function captureSchema(FormDefinition $definition): array
    {
        return [
            'fields' => [],
            'spam_policy' => $definition->spam_policy,
            'retention_period' => $definition->retention_period,
            'pii_fields' => $definition->pii_fields,
            'searchable_fields' => $definition->searchable_fields,
        ];
    }
}
