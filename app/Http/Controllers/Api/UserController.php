<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::with('roles:id,name')
            ->select('id', 'name', 'email')
            ->paginate(15);

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'status' => ['sometimes', 'string', 'in:active,inactive'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['exists:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'sanctum'),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'status' => $validated['status'] ?? 'active',
        ]);

        if (! empty($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        }

        if (array_key_exists('permissions', $validated)) {
            $this->syncUserPermissions($user, $validated['permissions']);
        }

        return response()->json([
            'message' => 'User created.',
            'user' => $user->only('id', 'name', 'email', 'status'),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ], 201);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => $user->only('id', 'name', 'email'),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ]);
    }

    public function updateRoles(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'exists:roles,name',
            ],
        ]);

        $user->syncRoles($validated['roles']);

        return response()->json([
            'message' => 'Roles updated.',
            'user' => $user->only('id', 'name', 'email'),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ]);
    }

    public function grantPermission(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'permission' => [
                'required',
                Rule::exists('permissions', 'name')->where('guard_name', 'sanctum'),
            ],
        ]);

        $permission = Permission::where('name', $validated['permission'])
            ->where('guard_name', 'sanctum')
            ->firstOrFail();
        $user->setPermissionOverride($permission, User::PERMISSION_OVERRIDE_ALLOW);

        return response()->json([
            'message' => 'Permission granted.',
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ]);
    }

    public function syncPermissions(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'sanctum'),
            ],
        ]);

        $this->syncUserPermissions($user, $validated['permissions']);

        return response()->json([
            'message' => 'User permissions updated.',
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ]);
    }

    public function revokePermission(User $user, Permission $permission): JsonResponse
    {
        $user->setPermissionOverride($permission, User::PERMISSION_OVERRIDE_DENY);

        return response()->json([
            'message' => 'Permission revoked.',
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'permission_overrides' => $this->permissionOverrides($user),
        ]);
    }

    private function syncUserPermissions(User $user, array $permissionNames): void
    {
        $selected = array_fill_keys($permissionNames, true);
        $basePermissionIds = $user->getAllPermissionsWithoutOverrides()->modelKeys();
        $overrides = [];

        foreach (Permission::where('guard_name', 'sanctum')->get(['id', 'name']) as $permission) {
            $shouldHavePermission = isset($selected[$permission->name]);
            $hasPermissionWithoutOverride = in_array($permission->getKey(), $basePermissionIds, true);

            if ($shouldHavePermission !== $hasPermissionWithoutOverride) {
                $overrides[$permission->getKey()] = [
                    'effect' => $shouldHavePermission
                        ? User::PERMISSION_OVERRIDE_ALLOW
                        : User::PERMISSION_OVERRIDE_DENY,
                ];
            }
        }

        $user->syncPermissionOverrides($overrides);
    }

    private function permissionOverrides(User $user): array
    {
        return $user->permissionOverrides
            ->map(fn (Permission $permission) => [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'effect' => $permission->pivot->effect,
            ])
            ->values()
            ->all();
    }

    public function destroy(User $user): JsonResponse
    {
        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'User deleted.']);
    }
}
