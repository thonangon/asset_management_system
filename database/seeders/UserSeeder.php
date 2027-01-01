<?php

namespace Database\Seeders;

use App\Enums\Roles;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $this->createOrUpdateUser(
            'superadmin@example.com',
            'Super Admin',
            Roles::SUPER_ADMIN
        );
        $this->createOrUpdateUser(
            'itmanager@example.com',
            'IT Manager',
            Roles::IT_MANAGER
        );
        $this->createOrUpdateUser(
            'financemanager@example.com',
            'Finance Manager',
            Roles::FINANCE_MANAGER
        );
        $this->createOrUpdateUser(
            'riskmanager@example.com',
            'Risk Manager',
            Roles::RISK_MANAGER
        );
        $this->createOrUpdateUser(
            'auditor@example.com',
            'Auditor',
            Roles::AUDIT_MANAGER
        );
        $this->createOrUpdateUser(
            'employee@example.com',
            'Employee',
            Roles::EMPLOYEE
        );
    }

    private function createOrUpdateUser(
        string $email,
        string $name,
        Roles $role
    ): void {
        $employeeId = Employee::where('Email', $email)->value('id');

        if ($employeeId === null) {
            throw new \RuntimeException(
                "Employee with email {$email} was not found. Run EmployeeSeeder first."
            );
        }

        $roleId = Role::where('name', $role->value)
            ->where('guard_name', 'sanctum')
            ->value('id');

        if ($roleId === null) {
            throw new \RuntimeException(
                "Role {$role->value} was not found. Run RolePermissionSeeder first."
            );
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'EmployeeID' => $employeeId,
                'role_id' => $roleId,
            ]
        );

        $user->update([
            'EmployeeID' => $employeeId,
            'role_id' => $roleId,
            'email_verified_at' => now(),
            'status' => 'active',
        ]);

        $user->assignRole($role->value);
    }
}
