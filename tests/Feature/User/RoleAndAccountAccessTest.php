<?php

declare(strict_types=1);

use App\Exceptions\ProtectedRoleException;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

test('superadmin role cannot be deleted or renamed via model or api', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole(Role::SUPERADMIN);

    $superadminRole = Role::query()->where('name', Role::SUPERADMIN)->firstOrFail();

    expect(fn () => $superadminRole->delete())
        ->toThrow(ProtectedRoleException::class);

    expect($superadmin->refresh()->hasRole(Role::SUPERADMIN))->toBeTrue();

    expect(fn () => $superadminRole->update(['name' => 'other-role']))
        ->toThrow(ProtectedRoleException::class);

    $this->actingAs($superadmin)
        ->deleteJson('/api/v1/user/roles/'.$superadminRole->id)
        ->assertForbidden();

    expect(Role::query()->where('name', Role::SUPERADMIN)->exists())->toBeTrue();

    $disposableRole = Role::query()->create(['name' => 'disposable-test-role', 'guard_name' => 'web']);

    $this->actingAs($superadmin)
        ->deleteJson('/api/v1/user/roles/'.$disposableRole->id)
        ->assertOk();

    expect(Role::query()->where('name', 'disposable-test-role')->exists())->toBeFalse();
});

test('seeder creates four verified accounts with superadmin admin marketing and customer roles', function () {
    $this->seed(RoleAndUserSeeder::class);

    $expected = [
        'superadmin@outo.test' => ['password' => 'Outo@Super2026!', 'role' => 'superadmin'],
        'admin@outo.test' => ['password' => 'Outo@Admin2026!', 'role' => 'admin'],
        'marketing@outo.test' => ['password' => 'Outo@Market2026!', 'role' => 'marketing'],
        'customer@outo.test' => ['password' => 'Outo@Cust2026!', 'role' => 'customer'],
    ];

    foreach ($expected as $email => $config) {
        $user = User::query()->where('email', $email)->first();

        expect($user)->not->toBeNull();
        expect($user->hasVerifiedEmail())->toBeTrue();
        expect(Hash::check($config['password'], $user->password))->toBeTrue();
        expect($user->hasRole($config['role']))->toBeTrue();
    }
});

test('superadmin has full access while admin marketing and customer have conditioned permissions', function () {
    $this->seed(RoleAndUserSeeder::class);

    $superadmin = User::query()->where('email', 'superadmin@outo.test')->firstOrFail();
    $admin = User::query()->where('email', 'admin@outo.test')->firstOrFail();
    $marketing = User::query()->where('email', 'marketing@outo.test')->firstOrFail();
    $customer = User::query()->where('email', 'customer@outo.test')->firstOrFail();

    foreach (Permission::query()->pluck('name') as $permission) {
        expect(Gate::forUser($superadmin)->allows($permission))->toBeTrue();
    }
    expect(Gate::forUser($superadmin)->allows('any.arbitrary.ability'))->toBeTrue();
    expect(Gate::forUser($superadmin)->allows('viewTelescope'))->toBeTrue();

    $this->actingAs($superadmin)->getJson('/api/v1/system/cms-layout')->assertOk();
    $this->actingAs($superadmin)->getJson('/api/v1/system/security/settings')->assertOk();
    $this->actingAs($superadmin)->getJson('/api/v1/user/roles')->assertOk();
    $this->actingAs($superadmin)->getJson('/api/v1/cms/pages')->assertOk();

    $this->actingAs($admin)->getJson('/api/v1/system/cms-layout')->assertForbidden();
    $this->actingAs($admin)->getJson('/api/v1/system/security/settings')->assertOk();
    $this->actingAs($admin)->getJson('/api/v1/user/roles')->assertOk();
    $this->actingAs($admin)->getJson('/api/v1/cms/pages')->assertOk();

    $this->actingAs($marketing)->getJson('/api/v1/cms/pages')->assertOk();
    $this->actingAs($marketing)->getJson('/api/v1/cms/ad-slots')->assertOk();
    $this->actingAs($marketing)->postJson('/api/v1/cms/ad-slots', [
        'key' => 'marketing-banner-1',
        'name' => 'Marketing Promo Banner',
        'placement' => 'between_sections',
        'format' => 'card',
        'title' => 'Promo Campaign',
        'target_url' => '/promo',
        'is_active' => true,
    ])->assertCreated();
    $this->actingAs($marketing)->getJson('/api/v1/system/security/settings')->assertForbidden();
    $this->actingAs($marketing)->getJson('/api/v1/user/roles')->assertForbidden();
    $this->actingAs($marketing)->getJson('/api/v1/system/cms-layout')->assertForbidden();

    $this->actingAs($customer)->withoutVite()->get('/dashboard')->assertOk();
    $this->actingAs($customer)->withoutVite()->get('/main/pages')->assertOk();
    $this->actingAs($customer)->getJson('/api/v1/user/profile')->assertOk();
    $this->actingAs($customer)->getJson('/api/v1/cms/pages')->assertForbidden();
    $this->actingAs($customer)->getJson('/api/v1/cms/ad-slots')->assertForbidden();
    $this->actingAs($customer)->getJson('/api/v1/system/security/settings')->assertForbidden();
    $this->actingAs($customer)->getJson('/api/v1/user/roles')->assertForbidden();
});
