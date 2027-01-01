<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $department = Department::firstOrCreate(
            ['Code' => 'DEPT-16352'],
            ['Name' => 'IT Department']
        );

        $employees = [
            [
                'email' => 'superadmin@example.com',
                'code' => 'EMP-001',
                'first_name' => 'Super',
                'last_name' => 'Admin',
            ],
            [
                'email' => 'itmanager@example.com',
                'code' => 'EMP-002',
                'first_name' => 'IT',
                'last_name' => 'Manager',
            ],
            [
                'email' => 'financemanager@example.com',
                'code' => 'EMP-003',
                'first_name' => 'Finance',
                'last_name' => 'Manager',
            ],
            [
                'email' => 'riskmanager@example.com',
                'code' => 'EMP-004',
                'first_name' => 'Risk',
                'last_name' => 'Manager',
            ],
            [
                'email' => 'auditor@example.com',
                'code' => 'EMP-005',
                'first_name' => 'Auditor',
                'last_name' => 'User',
            ],
            [
                'email' => 'employee@example.com',
                'code' => 'EMP-006',
                'first_name' => 'Employee',
                'last_name' => 'User',
            ],
        ];

        foreach ($employees as $employee) {
            Employee::firstOrCreate(
                ['Email' => $employee['email']],
                [
                    'EmployeeCode' => $employee['code'],
                    'FirstName' => $employee['first_name'],
                    'LastName' => $employee['last_name'],
                    'Email' => $employee['email'],
                    'DepartmentID' => $department->id,
                    'Status' => 'active',
                ]
            );
        }
    }
}
