<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class Phase6AccessSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'librarian' => 'Thủ thư',
            'inventory_staff' => 'Nhân viên kho',
            'finance_staff' => 'Nhân viên tài chính',
            'order_staff' => 'Nhân viên xử lý đơn',
        ];
        foreach ($roles as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $permissions = [
            'books.manage' => 'Quản lý sách, tác giả, thể loại và đánh giá',
            'inventory.manage' => 'Quản lý kho và nhập xuất',
            'orders.manage' => 'Quản lý đơn mượn và đặt trước',
            'shipping.manage' => 'Quản lý giao nhận',
            'finance.manage' => 'Quản lý thanh toán và tài chính',
            'readers.manage' => 'Quản lý độc giả',
            'users.manage' => 'Quản lý tài khoản người dùng và API token',
            'reports.view' => 'Xem và xuất báo cáo',
            'roles.manage' => 'Quản lý vai trò và phân quyền',
            'audit.view' => 'Xem nhật ký kiểm toán',
        ];
        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }

        $matrix = [
            'librarian' => ['books.manage', 'orders.manage', 'readers.manage', 'reports.view'],
            'inventory_staff' => ['inventory.manage', 'reports.view'],
            'finance_staff' => ['finance.manage', 'reports.view'],
            'order_staff' => ['orders.manage', 'shipping.manage', 'readers.manage'],
        ];
        foreach ($matrix as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $role->permissions()->syncWithoutDetaching(Permission::whereIn('name', $permissionNames)->pluck('id')->all());
        }
    }
}
