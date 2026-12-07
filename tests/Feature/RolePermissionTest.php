<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_member_can_access_only_their_assigned_permission_route(): void
    {
        Route::middleware(['web', 'auth', 'permission:inventory.manage'])
            ->get('/_test/phase7/inventory', fn () => response('allowed', 200));

        $user = User::create([
            'name' => 'Nhân viên kho',
            'email' => 'inventory.staff@example.test',
            'password' => 'password',
            'role' => 'user',
            'status' => 'active',
        ]);
        $role = Role::create(['name' => 'inventory_staff', 'label' => 'Nhân viên kho']);
        $permission = Permission::create(['name' => 'inventory.manage', 'label' => 'Quản lý kho']);
        $role->permissions()->attach($permission->id);
        $user->roles()->attach($role->id);

        $this->actingAs($user)->get('/_test/phase7/inventory')->assertOk()->assertSee('allowed');
    }

    public function test_staff_member_without_permission_is_forbidden(): void
    {
        Route::middleware(['web', 'auth', 'permission:finance.manage'])
            ->get('/_test/phase7/finance', fn () => response('allowed', 200));

        $user = User::create([
            'name' => 'Nhân viên kho',
            'email' => 'inventory.only@example.test',
            'password' => 'password',
            'role' => 'user',
            'status' => 'active',
        ]);
        $role = Role::create(['name' => 'inventory_staff', 'label' => 'Nhân viên kho']);
        $permission = Permission::create(['name' => 'inventory.manage', 'label' => 'Quản lý kho']);
        $role->permissions()->attach($permission->id);
        $user->roles()->attach($role->id);

        $this->actingAs($user)->get('/_test/phase7/finance')->assertForbidden();
    }

    public function test_system_admin_keeps_access_without_business_role_assignment(): void
    {
        Route::middleware(['web', 'auth', 'permission:finance.manage'])
            ->get('/_test/phase7/admin-finance', fn () => response('allowed', 200));

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin.phase7@example.test',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get('/_test/phase7/admin-finance')->assertOk();
    }
}
