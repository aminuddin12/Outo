<?php

namespace App\Http\Controllers\Api\v1\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\User\AssignRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\User\Permission;
use App\Models\User\Role;
use App\Models\User\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function roles(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->can('users.manage') || $user->hasAnyRole(['admin', 'superadmin'])), 403);

        $roles = Role::query()->with('permissions:id,name')->get()->map(fn (Role $role): array => [
            'id' => $role->id,
            'name' => $role->name,
            'is_protected' => $role->isProtected(),
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ]);

        return response()->json([
            'data' => $roles,
        ]);
    }

    public function permissions(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->can('users.manage') || $user->hasAnyRole(['admin', 'superadmin'])), 403);

        return response()->json([
            'data' => Permission::query()->orderBy('name')->pluck('name')->values()->all(),
        ]);
    }

    public function assignRoles(AssignRoleRequest $request, User $targetUser): JsonResponse
    {
        $roles = $request->validated('roles');

        if (
            $targetUser->hasRole(Role::SUPERADMIN)
            && ! in_array(Role::SUPERADMIN, $roles, true)
            && User::role(Role::SUPERADMIN)->count() <= 1
        ) {
            return response()->json([
                'message' => 'Cannot remove the superadmin role from the last superadmin user.',
            ], 422);
        }

        $targetUser->syncRoles($roles);

        return UserResource::make($targetUser->refresh())->response();
    }

    public function destroyRole(Request $request, Role $role): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->can('users.manage') || $user->hasAnyRole(['admin', 'superadmin'])), 403);

        if ($role->isProtected()) {
            return response()->json([
                'message' => 'The superadmin role is protected and cannot be deleted.',
            ], 403);
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json([
            'message' => 'Role deleted.',
        ]);
    }
}
