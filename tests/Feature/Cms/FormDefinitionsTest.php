<?php

use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Models\Cms\FormSubmission;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use App\Services\Cms\FormDefinitionService;
use App\Services\Cms\FormSubmissionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

function makeFormManager(): User
{
    $role = Role::query()->firstOrCreate([
        'name' => 'form-manager',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo([
        Permission::query()->firstOrCreate(['name' => 'cms.forms.read', 'guard_name' => 'web']),
        Permission::query()->firstOrCreate(['name' => 'cms.forms.manage', 'guard_name' => 'web']),
        Permission::query()->firstOrCreate(['name' => 'cms.forms.publish', 'guard_name' => 'web']),
        Permission::query()->firstOrCreate(['name' => 'cms.forms.export', 'guard_name' => 'web']),
    ]);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function createFormDefinitionViaDb(User $user, array $overrides = []): int
{
    return DB::table('cms_form_definitions')->insertGetId(array_merge([
        'name' => 'Contact Form',
        'slug' => 'contact-form-db-'.str()->random(6),
        'status' => 'draft',
        'spam_policy' => 'none',
        'retention_period' => '1_year',
        'pii_fields' => json_encode(['email', 'phone']),
        'searchable_fields' => json_encode(['name']),
        'created_by' => $user->getKey(),
        'updated_by' => $user->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides));
}

test('form definition migration creates tables with correct columns', function () {
    expect(DB::getSchemaBuilder()->hasTable('cms_form_definitions'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasTable('cms_form_revisions'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasTable('cms_form_fields'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasTable('cms_form_submissions'))->toBeTrue();

    expect(DB::getSchemaBuilder()->hasColumn('cms_form_definitions', 'slug'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasColumn('cms_form_definitions', 'status'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasColumn('cms_form_submissions', 'submission_token'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasColumn('cms_form_submissions', 'pii_data'))->toBeTrue();
    expect(DB::getSchemaBuilder()->hasColumn('cms_form_submissions', 'purge_at'))->toBeTrue();
});

test('form definition service can publish existing definition', function () {
    $manager = makeFormManager();
    $service = app(FormDefinitionService::class);

    $dbId = createFormDefinitionViaDb($manager, [
        'name' => 'Publish Test Form',
        'slug' => 'publish-test-form',
    ]);

    $definition = FormDefinition::query()->where('id', $dbId)->first();
    expect($definition)->not->toBeNull();

    $published = $service->publish($definition, $manager);
    expect($published->status)->toBe('published');
    expect($published->published_at)->not->toBeNull();
});

test('form definition service can archive existing definition', function () {
    $manager = makeFormManager();
    $service = app(FormDefinitionService::class);

    $dbId = createFormDefinitionViaDb($manager, [
        'name' => 'Archive Test Form',
        'slug' => 'archive-test-form',
        'status' => 'published',
    ]);

    $definition = FormDefinition::query()->where('id', $dbId)->first();
    expect($definition)->not->toBeNull();

    $service->archive($definition, $manager);
    expect($definition->fresh()->status)->toBe('archived');
});

test('form submission service create and retrieve', function () {
    $manager = makeFormManager();
    $dbId = createFormDefinitionViaDb($manager, [
        'name' => 'Contact Form',
        'slug' => 'contact-form-db',
    ]);

    $definition = FormDefinition::query()->where('id', $dbId)->first();
    expect($definition)->not->toBeNull();

    $revision = FormRevision::query()->create([
        'form_definition_id' => $definition->getKey(),
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => Carbon::now('UTC'),
        'created_by' => $manager->getKey(),
    ]);

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $definition,
        $revision,
        ['name' => 'John Doe'],
        ['email' => 'john@example.com'],
        'sub-123',
        'hash-abc',
        '1.0',
        Carbon::now('UTC')
    );

    expect($submission->submission_token)->toBe('sub-123');
    expect($submission->field_data)->toBe(['name' => 'John Doe']);

    $found = $service->findByToken('sub-123');
    expect($found)->not->toBeNull();
    expect($found->pii_data)->toBe(['email' => 'john@example.com']);
});

test('IP redaction works on submission', function () {
    $manager = makeFormManager();
    $dbId = createFormDefinitionViaDb($manager, [
        'name' => 'Redact Form',
        'slug' => 'redact-form-db',
    ]);

    $definition = FormDefinition::query()->where('id', $dbId)->first();
    expect($definition)->not->toBeNull();

    $revision = FormRevision::query()->create([
        'form_definition_id' => $definition->getKey(),
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => Carbon::now('UTC'),
        'created_by' => $manager->getKey(),
    ]);

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $definition,
        $revision,
        ['name' => 'John Doe'],
        null,
        'sub-redact-1',
        'hash-ghi',
        null,
        null
    );

    $service->redactIp($submission);
    expect($submission->fresh()->ip_hash)->toBeNull();
});

test('gate checks form permissions correctly', function () {
    $manager = makeFormManager();
    $viewer = User::factory()->create();

    expect(Gate::forUser($manager)->allows('cms.forms.manage'))->toBeTrue();
    expect(Gate::forUser($manager)->allows('cms.forms.read'))->toBeTrue();
    expect(Gate::forUser($manager)->allows('cms.forms.publish'))->toBeTrue();
    expect(Gate::forUser($viewer)->allows('cms.forms.manage'))->toBeFalse();
    expect(Gate::forUser($viewer)->allows('cms.forms.read'))->toBeFalse();
});

test('expired submissions can be purged', function () {
    $manager = makeFormManager();
    $dbId = createFormDefinitionViaDb($manager, [
        'name' => 'Purge Form',
        'slug' => 'purge-form-db',
    ]);

    $definition = FormDefinition::query()->where('id', $dbId)->first();
    expect($definition)->not->toBeNull();

    $revision = FormRevision::query()->create([
        'form_definition_id' => $definition->getKey(),
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => Carbon::now('UTC'),
        'created_by' => $manager->getKey(),
    ]);

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $definition,
        $revision,
        ['name' => 'John Doe'],
        null,
        'sub-expired-1',
        null,
        null,
        null
    );

    $submission->update(['purge_at' => Carbon::now('UTC')->subDay()]);

    $count = $service->purgeExpired();
    expect($count)->toBe(1);
    expect(FormSubmission::query()->where('submission_token', 'sub-expired-1')->exists())->toBeFalse();
});
