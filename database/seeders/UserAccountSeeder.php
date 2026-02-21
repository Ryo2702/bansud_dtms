<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use App\Services\User\UserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAccountSeeder extends Seeder
{
    /**
     * All department accounts to seed.
     * Each department gets one Head account and two Staff accounts.
     *
     * code        – matches DepartmentSeeder codes
     * email_slug  – prefix used for email addresses  (slug@example.com)
     * head        – Head user details
     * staff       – array of Staff user details
     */
    private array $departments = [
        [
            'code'       => 'MAYOR',
            'head'       => ['email' => 'mayor@example.com',   'first_name' => 'Municipal',        'last_name' => 'Mayor'],
        ],
        [
            'code'       => 'HRMO',
            'head'       => ['email' => 'hrmo@example.com',    'first_name' => 'HR',               'last_name' => 'Manager'],
        ],
        [
            'code'       => 'TOUR',
            'head'       => ['email' => 'tourism@example.com', 'first_name' => 'Tourism',          'last_name' => 'Officer'],
        ],
        [
            'code'       => 'GSO',
            'head'       => ['email' => 'gso@example.com',     'first_name' => 'General Services', 'last_name' => 'Officer'],
        ],
        [
            'code'       => 'ACCT',
            'head'       => ['email' => 'acct@example.com',    'first_name' => 'Accounting',       'last_name' => 'Officer'],
        ],
        [
            'code'       => 'TREAS',
            'head'       => ['email' => 'treas@example.com',   'first_name' => 'Treasury',         'last_name' => 'Officer'],
        ],
        [
            'code'       => 'MPDO',
            'head'       => ['email' => 'plan@example.com',    'first_name' => 'Planning',         'last_name' => 'Officer'],
        ],
        [
            'code'       => 'BUDGET',
            'head'       => ['email' => 'budget@example.com',  'first_name' => 'Budget',           'last_name' => 'Officer'],
        ],
        [
            'code'       => 'CIVSEC',
            'head'       => ['email' => 'civsec@example.com',  'first_name' => 'Civil Security',   'last_name' => 'Head'],
        ],
        [
            'code'       => 'AGRI',
            'head'       => ['email' => 'agri@example.com',    'first_name' => 'Agriculture',      'last_name' => 'Officer'],
        ],
        [
            'code'       => 'ENG',
            'head'       => ['email' => 'eng@example.com',     'first_name' => 'Engineering',      'last_name' => 'Officer'],
        ],
        [
            'code'       => 'HEALTH',
            'head'       => ['email' => 'health@example.com',  'first_name' => 'Health',           'last_name' => 'Officer'],
        ],
        [
            'code'       => 'PESO',
            'head'       => ['email' => 'peso@example.com',    'first_name' => 'Employment',       'last_name' => 'Officer'],
        ],
        [
            'code'       => 'TISB',
            'head'       => ['email' => 'tisb@example.com',    'first_name' => 'Sangguniang',      'last_name' => 'Head'],
        ],
        [
            'code'       => 'MSWDO',
            'head'       => ['email' => 'mswdo@example.com',   'first_name' => 'Social Welfare',   'last_name' => 'Officer'],
        ],
        [
            'code'       => 'OMCR',
            'head'       => ['email' => 'omcr@example.com',    'first_name' => 'Civil Registrar',  'last_name' => 'Head'],
        ],
        [
            'code'       => 'INFO',
            'head'       => ['email' => 'info@example.com',    'first_name' => 'Information',      'last_name' => 'Officer'],
        ],
        [
            'code'       => 'MHO',
            'head'       => ['email' => 'mho@example.com',     'first_name' => 'Municipal Health', 'last_name' => 'Officer'],
        ],
        [
            'code'       => 'BAC',
            'head'       => ['email' => 'bac@example.com',     'first_name' => 'BAC',              'last_name' => 'Chairperson'],
        ],
    ];

    public function run(): void
    {
        $employeeIdService = app(UserService::class);
        $created = 0;
        $skipped = 0;

        foreach ($this->departments as $entry) {
            $department = Department::where('code', $entry['code'])->first();

            if (! $department) {
                $this->command->warn("  ⚠  Department [{$entry['code']}] not found — skipping.");
                continue;
            }

            // ── Head account ──────────────────────────────────────────────────
            $headData = $entry['head'];
            $headCreated = $this->createUser(
                email:      $headData['email'],
                firstName:  $headData['first_name'],
                lastName:   $headData['last_name'],
                type:       'Head',
                role:       'Head',
                department: $department,
                service:    $employeeIdService,
            );
            $headCreated ? $created++ : $skipped++;
        }

        $this->command->info("UserAccountSeeder complete: {$created} created, {$skipped} already existed.");
    }

    private function createUser(
        string      $email,
        string      $firstName,
        string      $lastName,
        string      $type,
        string      $role,
        Department  $department,
        UserService $service,
    ): bool {
        if (User::where('email', $email)->exists()) {
            return false;
        }

        $user = User::create([
            'email'             => $email,
            'first_name'        => $firstName,
            'last_name'         => $lastName,
            'employee_id'       => $service->generate($department, $type),
            'password'          => Hash::make('password'),
            'department_id'     => $department->id,
            'type'              => $type,
            'status'            => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($role);

        return true;
    }

    
}
