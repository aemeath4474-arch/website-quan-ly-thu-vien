<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::with('permissions')->orderBy('label')->get(),
            'permissions' => Permission::orderBy('name')->get(),
            'users' => User::with('roles')->orderBy('name')->paginate(30),
        ]);
    }

    public function assign(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 422, 'Không gán vai trò nghiệp vụ cho tài khoản quản trị hệ thống.');
        $data = $request->validate([
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['integer', 'distinct', 'exists:roles,id'],
        ]);
        $before = $user->roles()->pluck('roles.id')->all();
        $after = $data['roles'] ?? [];
        $user->roles()->sync($after);
        app(AuditService::class)->record('user.roles.updated', $user, ['role_ids' => $before], ['role_ids' => $after]);
        return back()->with('success', 'Đã cập nhật vai trò nghiệp vụ.');
    }

    public function updatePermissions(Request $request, Role $role)
    {
        $data = $request->validate([
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        $before = $role->permissions()->pluck('permissions.id')->all();
        $after = $data['permissions'] ?? [];
        DB::transaction(fn () => $role->permissions()->sync($after));
        app(AuditService::class)->record('role.permissions.updated', $role, ['permission_ids' => $before], ['permission_ids' => $after]);
        return back()->with('success', 'Đã cập nhật ma trận quyền cho vai trò ' . $role->label . '.');
    }
}
