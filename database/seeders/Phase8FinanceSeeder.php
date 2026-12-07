<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class Phase8FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'finance.ledger.view' => 'Xem sổ thu chi và đối soát tài chính',
            'finance.ledger.export' => 'Xuất sổ thu chi',
            'finance.refund.approve' => 'Duyệt và xác nhận hoàn tiền',
        ];
        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label]);
        }
        $accounting = Role::whereIn('name', ['finance_staff', 'accountant'])->get();
        foreach ($accounting as $role) {
            $role->permissions()->syncWithoutDetaching(Permission::whereIn('name', array_keys($permissions))->pluck('id')->all());
        }
    }
}
