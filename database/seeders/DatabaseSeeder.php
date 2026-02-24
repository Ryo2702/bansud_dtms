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
        // $this->call(RoleSeeder::class);

        // $adminDepartment = Department::firstOrCreate(
        //     ['code' => 'ADM'],
        //     [
        //         'name' => 'System Administrator',
        //         'logo' => null,
        //         'status' => true,
        //     ]
        // );

        // $employeeIdGenerate = app(UserService::class);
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

        // $this->call(DepartmentSeeder::class);
        // $this->call(UserAccountSeeder::class);

        // $this->call(DocumentTagSeeder::class);
        // $this->call(TransactionTypeSeeder::class);
        // $this->call(WorkflowSeeder::class);
        
        // Uncomment the seeder calls above to run them
        // Or run individually with: php artisan db:seed --class=WorkflowSeeder
        
        // $this->call(AssignStaffSeeder::class);
        $this->call(TransactionSeeder::class);
        // TransactionReviewerSeeder is intentionally NOT called here.
        // TransactionSeeder already creates the correct, contextual reviewers
        // for every transaction type it seeds. Running TransactionReviewerSeeder
        // on top causes: duplicate reviewers, wrong department assignments, and
        // state corruption on returned/cancelled transactions.
        // Use TransactionReviewerSeeder standalone only when transactions already
        // exist in the DB and you explicitly want to add extra reviewer records.
        // $this->call(TransactionReviewerSeeder::class);
    }
}
