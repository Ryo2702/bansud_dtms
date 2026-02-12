<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use App\Services\User\UserService;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        // Ensure at least one department exists for admin
        // $adminDepartment = Department::firstOrCreate(
        //     ['code' => 'ADM'],
        //     [
        //         'name' => 'System Administrator',
        //         'logo' => null,
        //         'status' => true,
        //     ]
        // );

        $employeeIdGenerate = app(UserService::class);
        // $adminEmployeeId = $employeeIdGenerate->generate($adminDepartment, 'Admin');
        // $adminEmployeeId = 'ADMA-2026-999';

        // $admin = User::firstOrCreate(
        //     ['email' => 'admin@example.com'],
        //     [
        //         'first_name' => 'System',
        //         'last_name' => 'Admin',
        //         'employee_id' => $adminEmployeeId,
        //         'password' => Hash::make('password'),
        //         'department_id' => $adminDepartment->id,
        //         'type' => 'Admin',
        //         'status' => true,
        //         'email_verified_at' => now(),
        //     ]
        // );
        // $admin->assignRole('Admin');

        // Seed departments
        $this->call(DepartmentSeeder::class);

        // Create verified accounts for specific departments
        $departmentAccounts = [
            // ['code' => 'MAYOR', 'email' => 'mayor@example.com', 'first_name' => 'Municipal', 'last_name' => 'Mayor'],
            // ['code' => 'HRMO', 'email' => 'hrmo@example.com', 'first_name' => 'HR', 'last_name' => 'Manager'],
            // ['code' => 'TOUR', 'email' => 'tourism@example.com', 'first_name' => 'Tourism', 'last_name' => 'Officer'],
            // ['code' => 'GSO', 'email' => 'gso@example.com', 'first_name' => 'General Services', 'last_name' => 'Officer'],
            // ['code' => 'ACCT', 'email' => 'acct@example.com', 'first_name' => 'Accounting', 'last_name' => 'Officer'],
            // ['code' => 'TREAS', 'email' => 'treas@example.com', 'first_name' => 'Treasury', 'last_name' => 'Officer'],
            // ['code' => 'MPDO', 'email' => 'plan@example.com', 'first_name' => 'Planning', 'last_name' => 'Officer'],
            ['code' => 'BUDGET', 'email' => 'budget@example.com', 'first_name' => 'Planning', 'last_name' => 'Officer'],
            ];

        foreach ($departmentAccounts as $account) {
            $department = Department::where('code', $account['code'])->first();

            if ($department) {
                $employeeId = $employeeIdGenerate->generate($department, 'Head');

                $user = User::firstOrCreate(
                    ['email' => $account['email']],
                    [
                        'first_name' => $account['first_name'],
                        'last_name' => $account['last_name'],
                        'employee_id' => $employeeId,
                        'password' => Hash::make('password'),
                        'department_id' => $department->id,
                        'type' => 'Head',
                        'status' => true,
                        'email_verified_at' => now(),
                    ]
                );
                $user->assignRole('Head');
            }
        }

        // $this->call(DocumentTagSeeder::class);
        // $this->call(TransactionTypeSeeder::class);
    }
}
