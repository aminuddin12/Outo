<?php

use App\Models\Cms\FormDefinition;
use App\Models\Cms\FormRevision;
use App\Models\Cms\FormSubmission;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use App\Services\Cms\FormSubmissionService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

function makePublicFormTestUser(): User
{
    $role = Role::query()->firstOrCreate([
        'name' => 'public-form-tester',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo([
        Permission::query()->firstOrCreate(['name' => 'cms.forms.read', 'guard_name' => 'web']),
    ]);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

function createPublishedFormViaDb(User $user, array $overrides = []): int
{
    return DB::table('cms_form_definitions')->insertGetId(array_merge([
        'name' => 'Public Contact Form',
        'slug' => 'public-contact-form',
        'status' => 'published',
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

test('public form schema endpoint returns published form fields', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'consent_wording' => 'We respect your privacy.',
        'consent_version' => '1.0',
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ])->fields()->create([
        'field_key' => 'email',
        'field_type' => 'email',
        'label' => ['en' => 'Email Address'],
        'validation_rules' => ['required', 'email'],
        'is_required' => true,
        'is_pii' => true,
        'is_searchable' => false,
        'sort_order' => 1,
        'options' => null,
    ]);

    $response = $this->getJson('/api/v1/public/forms/public-contact-form');

    $response->assertStatus(200);
    $response->assertJsonStructure([
        'data' => [
            'form_id', 'form_slug', 'form_name', 'revision_number',
            'consent_wording', 'consent_version', 'spam_policy', 'retention_period',
            'pii_fields', 'searchable_fields', 'fields' => [
                '*' => [
                    'field_key', 'field_type', 'label', 'validation_rules',
                    'is_required', 'is_pii', 'is_searchable', 'sort_order', 'options',
                ],
            ],
        ],
    ]);
});

test('public form schema returns 404 for unpublished form', function () {
    $user = makePublicFormTestUser();
    createPublishedFormViaDb($user, [
        'name' => 'Draft Form',
        'slug' => 'draft-form',
        'status' => 'draft',
    ]);

    $response = $this->getJson('/api/v1/public/forms/draft-form');

    $response->assertStatus(404);
});

test('gate checks public form read permission', function () {
    $user = makePublicFormTestUser();
    $viewer = User::factory()->create();

    expect(Gate::forUser($user)->allows('cms.forms.read'))->toBeTrue();
    expect(Gate::forUser($viewer)->allows('cms.forms.read'))->toBeFalse();
});

test('form submission service creates submission directly', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user, [
        'slug' => 'direct-submit-form',
    ]);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ]);

    $form = FormDefinition::where('slug', 'direct-submit-form')->first();
    $revision = $form->publishedRevision()->first();

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $form,
        $revision,
        ['name' => 'John Doe'],
        ['email' => 'john@example.com'],
        'direct-test-'.Str::uuid(),
        'hash-abc',
        '1.0',
        Carbon::now('UTC'),
        'submitted',
        []
    );

    expect($submission->submission_token)->not->toBeNull();
    expect($submission->field_data)->toBe(['name' => 'John Doe']);
    expect($submission->status)->toBe('submitted');
});

test('form submission PII data is encrypted at rest', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user, [
        'slug' => 'pii-encrypt-form',
    ]);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ]);

    $form = FormDefinition::where('slug', 'pii-encrypt-form')->first();
    $revision = $form->publishedRevision()->first();

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $form,
        $revision,
        ['name' => 'John Doe'],
        ['email' => 'john@example.com', 'phone' => '08123456789'],
        'pii-test-'.Str::uuid(),
        'hash-def',
        '1.0',
        Carbon::now('UTC'),
        'submitted',
        []
    );

    expect($submission->pii_data)->toBe(['email' => 'john@example.com', 'phone' => '08123456789']);

    $raw = DB::table('cms_form_submissions')->where('submission_token', $submission->submission_token)->value('pii_data');
    expect($raw)->not->toContain('john@example.com');
    expect($raw)->not->toContain('08123456789');
});

test('form submission IP can be redacted', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user, [
        'slug' => 'ip-redact-form',
    ]);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ]);

    $form = FormDefinition::where('slug', 'ip-redact-form')->first();
    $revision = $form->publishedRevision()->first();

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $form,
        $revision,
        ['name' => 'John Doe'],
        null,
        'ip-test-'.Str::uuid(),
        'hash-ghi',
        null,
        null,
        'submitted',
        []
    );

    $service->redactIp($submission);
    expect($submission->fresh()->ip_hash)->toBeNull();
});

test('expired submissions can be purged', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user, [
        'slug' => 'purge-form',
    ]);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ]);

    $form = FormDefinition::where('slug', 'purge-form')->first();
    $revision = $form->publishedRevision()->first();

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $form,
        $revision,
        ['name' => 'John Doe'],
        null,
        'purge-test-'.Str::uuid(),
        null,
        null,
        null,
        'submitted',
        []
    );

    $submission->update(['purge_at' => Carbon::now('UTC')->subDay()]);

    $count = $service->purgeExpired();
    expect($count)->toBe(1);
    expect(FormSubmission::query()->where('submission_token', 'purge-test-'.Str::uuid())->exists())->toBeFalse();
});

test('submission status can be updated', function () {
    $user = makePublicFormTestUser();
    $formId = createPublishedFormViaDb($user, [
        'slug' => 'status-update-form',
    ]);

    FormRevision::query()->create([
        'form_definition_id' => $formId,
        'revision_number' => 1,
        'schema' => [],
        'is_published' => true,
        'published_at' => now(),
        'created_by' => $user->getKey(),
    ]);

    $form = FormDefinition::where('slug', 'status-update-form')->first();
    $revision = $form->publishedRevision()->first();

    $service = app(FormSubmissionService::class);
    $submission = $service->createSubmission(
        $form,
        $revision,
        ['name' => 'John Doe'],
        null,
        'status-test-'.Str::uuid(),
        null,
        null,
        null,
        'submitted',
        []
    );

    $updated = $service->updateStatus($submission, 'approved', $user->getKey());
    expect($updated->status)->toBe('approved');
});
