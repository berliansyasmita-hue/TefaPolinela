<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RoleChangeRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RbacController extends Controller
{
    public function matrix(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('rbac.view'), 403);

        $roles = Role::with(['permissions', 'parent'])->get()->map(fn (Role $role): array => [
            'id' => $role->id,
            'name' => $role->name,
            'slug' => $role->slug,
            'parent' => $role->parent?->slug,
            'effective_permissions' => $role->inheritedPermissionSlugs(),
        ]);

        return response()->json([
            'roles' => $roles,
            'permissions' => Permission::all(),
        ]);
    }

    public function requestRoleChange(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('rbac.manage'), 403);

        $validated = $request->validate([
            'target_user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'action' => ['required', 'in:assign,revoke'],
            'reason' => ['required', 'string', 'min:5'],
        ]);

        $changeRequest = RoleChangeRequest::create([
            ...$validated,
            'requested_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Permintaan perubahan hak akses dibuat dan menunggu persetujuan orang kedua.',
            'request' => $changeRequest,
        ], 201);
    }

    public function approveRoleChange(Request $request, int $requestId): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('rbac.approve'), 403);

        $changeRequest = RoleChangeRequest::findOrFail($requestId);

        if ($changeRequest->requested_by === $request->user()->id) {
            return response()->json([
                'message' => 'Pembuat permintaan tidak boleh menyetujui permintaannya sendiri (pemisahan tugas).',
            ], 422);
        }

        $targetUser = User::findOrFail($changeRequest->target_user_id);

        if ($changeRequest->action === 'assign') {
            $targetUser->roles()->syncWithoutDetaching([
                $changeRequest->role_id => ['granted_by' => $request->user()->id],
            ]);
        } else {
            $targetUser->roles()->detach($changeRequest->role_id);
        }

        $changeRequest->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return response()->json([
            'message' => 'Perubahan hak akses disetujui.',
            'request' => $changeRequest,
        ]);
    }
}
