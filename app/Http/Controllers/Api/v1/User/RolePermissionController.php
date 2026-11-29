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

class RolePermissionController extends Controller
{
    public function roles(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->can('users.manage') || $user->hasRole('admin')), 403);

        $roles = Role::query()->with('permissions:id,name')->get()->map(fn (Role $role): array => [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->values()->all(),
        ]);

        return response()->json([
            'data' => $roles,
        ]);
    }

    public function permissions(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && ($user->can('users.manage') || $user->hasRole('admin')), 403);

        return response()->json([
            'data' => Permission::query()->orderBy('name')->pluck('name')->values()->all(),
        ]);
    }

    public function assignRoles(AssignRoleRequest $request, User $targetUser): JsonResponse
    {
        $targetUser->syncRoles($request->validated('roles'));

        return UserResource::make($targetUser->refresh())->response();
    }
}
