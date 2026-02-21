<?php

namespace Database\Seeders;

use App\Models\AssignStaff;
use App\Models\Department;
use Illuminate\Database\Seeder;

class AssignStaffSeeder extends Seeder
{
    /**
     * Staff positions for variety
     */
    private array $positions = ['Staff'];

    /**
     * Sample first names
     */
    private array $firstNames = [
        'Juan', 'Maria', 'Carlos', 'Rosa', 'Miguel',
        'Ana', 'Jose', 'Lucia', 'Diego', 'Sofia',
        'Fernando', 'Elena', 'Antonio', 'Carmen', 'Manuel',
    ];

    /**
     * Sample last names
     */
    private array $lastNames = [
        'Santos', 'Cruz', 'Flores', 'Garcia', 'Rodriguez',
        'Martinez', 'Lopez', 'Hernandez', 'Reyes', 'Morales',
        'Gutierrez', 'Ramirez', 'Torres', 'Jimenez', 'Vargas',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = Department::where('status', true)->where('id', '!=', 1)->get();

        if ($departments->isEmpty()) {
            $this->command->warn('No active departments found. Skipping staff assignment seeding.');
            return;
        }

        $staffCount = 0;

        foreach ($departments as $department) {
            $this->createStaffForDepartment($department, 5);
            $staffCount += 5;
        }

        $this->command->info("Created {$staffCount} assign staff members across " . $departments->count() . " departments.");
    }

    /**
     * Create staff members for a specific department
     */
    private function createStaffForDepartment(Department $department, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $firstName = $this->firstNames[array_rand($this->firstNames)];
            $lastName = $this->lastNames[array_rand($this->lastNames)];
            $position = $this->positions[$i % count($this->positions)];

            AssignStaff::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'position' => $position,
                'department_id' => $department->id,
                'is_active' => true,
                'is_archived' => false,
            ]);
        }

        $this->command->line("  ✓ Created 5 staff for {$department->name}");
    }
}
