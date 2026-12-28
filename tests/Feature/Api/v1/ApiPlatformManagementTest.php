<?php

use App\Models\System\ApiAccessLog;
use App\Models\System\ApiPlatform;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

function makePlatformManager(): User
{
    Role::query()->firstOrCreate([
        'name' => Role::SUPERADMIN,
        'guard_name' => 'web',
    ]);

    $user = User::factory()->create();
    $user->assignRole(Role::SUPERADMIN);

    return $user;
}

test('api platform management requires an authorized user', function () {
    $user = User::factory()->create();

    $this->getJson('/api/v1/system/api-platforms')->assertUnauthorized();

    $this->actingAs($user)
        ->getJson('/api/v1/system/api-platforms')
        ->assertForbidden();
});

test('api platform management accepts a user with the dedicated permission', function () {
    $permission = Permission::query()->firstOrCreate([
        'name' => 'api.platforms.manage',
        'guard_name' => 'web',
    ]);
    $role = Role::query()->firstOrCreate([
        'name' => 'api-platform-manager',
        'guard_name' => 'web',
    ]);
    $role->givePermissionTo($permission);
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->getJson('/api/v1/system/api-platforms')
        ->assertOk();
});

test('api platform creation shows the secret once and stores only its hash', function () {
    $manager = makePlatformManager();

    $response = $this->actingAs($manager)->postJson('/api/v1/system/api-platforms', [
        'identifier' => 'external-catalog',
        'name' => 'External Catalog',
        'scopes' => [ApiPlatform::CONTENT_READ_SCOPE],
        'rate_limit_per_minute' => 75,
        'expires_at' => now()->addMonth()->toISOString(),
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.data.identifier', 'external-catalog')
        ->assertJsonPath('data.data.rate_limit_per_minute', 75)
        ->assertJsonPath('data.secret_shown_once', true)
        ->assertHeader('Cache-Control', 'no-store, private');

    $secretKey = (string) $response->json('data.secret_key');
    $publicKey = (string) $response->json('data.environment_variables.OUTO_PUBLIC_KEY');
    $platform = ApiPlatform::query()->where('identifier', 'external-catalog')->firstOrFail();

    expect(is_string($publicKey) && str_starts_with($publicKey, 'pk_live_'))->toBeTrue()
        ->and(is_string($secretKey) && str_starts_with($secretKey, 'sk_live_'))->toBeTrue()
        ->and(Hash::check($secretKey, (string) $platform->secret_hash))->toBeTrue()
        ->and($response->getContent())->not->toContain($platform->secret_hash);

    $activityProperties = (string) DB::table('activity_log')
        ->where('subject_type', ApiPlatform::class)
        ->where('subject_id', $platform->id)
        ->value('properties');

    expect($activityProperties)->not->toContain($secretKey);

    $activityProperties = (string) DB::table('activity_log')
        ->where('subject_type', ApiPlatform::class)
        ->where('subject_id', $platform->id)
        ->value('properties');

    expect($activityProperties)->not->toContain($secretKey);

    $this->actingAs($manager)
        ->getJson('/api/v1/system/api-platforms')
        ->assertOk()
        ->assertJsonPath('data.0.public_key', $platform->public_key)
        ->assertJsonMissingPath('data.0.secret_hash')
        ->assertJsonMissingPath('data.0.secret_key');

    expect(ApiAccessLog::query()->where('scope', 'platform_management')->exists())->toBeTrue();
});

test('api platform rotation invalidates the old secret and revocation blocks credentials', function () {
    $manager = makePlatformManager();

    $creation = $this->actingAs($manager)->postJson('/api/v1/system/api-platforms', [
        'identifier' => 'rotating-catalog',
        'name' => 'Rotating Catalog',
        'scopes' => [ApiPlatform::CONTENT_READ_SCOPE],
    ])->assertCreated();

    $platform = ApiPlatform::query()->where('identifier', 'rotating-catalog')->firstOrFail();
    $oldSecret = $creation->json('data.secret_key');

    $rotation = $this->actingAs($manager)
        ->postJson('/api/v1/system/api-platforms/'.$platform->id.'/rotate-secret')
        ->assertOk()
        ->assertJsonPath('data.data.secret_version', 2)
        ->assertJsonPath('data.secret_shown_once', true);

    $newSecret = $rotation->json('data.secret_key');
    $platform->refresh();

    expect($newSecret)->not->toBe($oldSecret)
        ->and(Hash::check($newSecret, $platform->secret_hash))->toBeTrue()
        ->and(Hash::check($oldSecret, $platform->secret_hash))->toBeFalse();

    $this->actingAs($manager)
        ->deleteJson('/api/v1/system/api-platforms/'.$platform->id)
        ->assertOk()
        ->assertJsonPath('data.is_active', false);

    expect($platform->fresh()->revoked_at)->not->toBeNull();
});

test('api platform creation rejects scopes outside the registered allowlist', function () {
    $manager = makePlatformManager();

    $this->actingAs($manager)
        ->postJson('/api/v1/system/api-platforms', [
            'identifier' => 'invalid-scope-client',
            'name' => 'Invalid Scope Client',
            'scopes' => ['users.admin'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('scopes.0');

    expect(ApiPlatform::query()->where('identifier', 'invalid-scope-client')->exists())->toBeFalse();
});
