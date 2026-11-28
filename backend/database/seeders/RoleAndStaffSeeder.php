<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndStaffSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'super_admin',
            'manager',
            'kitchen',
            'butler',
            'front_desk',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $staffAccounts = [
            [
                'name' => 'Aurelia Executive Admin',
                'email' => 'admin@aureliahotel.com',
                'employee_code' => 'EMP-0001',
                'role' => 'super_admin',
            ],
            [
                'name' => 'Chef Julian Laurent',
                'email' => 'kitchen@aureliahotel.com',
                'employee_code' => 'EMP-0101',
                'role' => 'kitchen',
            ],
            [
                'name' => 'Head Butler Marcus Reid',
                'email' => 'butler@aureliahotel.com',
                'employee_code' => 'EMP-0201',
                'role' => 'butler',
            ],
            [
                'name' => 'Front Desk Concierge Elena',
                'email' => 'frontdesk@aureliahotel.com',
                'employee_code' => 'EMP-0301',
                'role' => 'front_desk',
            ],
        ];

        foreach ($staffAccounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'LuxuryIRD@2026',
                    'employee_code' => $account['employee_code'],
                    'is_active' => true,
                ]
            );

            $user->syncRoles([$account['role']]);
        }
    }
}
