<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Tourism Office',
                'code' => 'TOUR',
                'description' => 'Tourism development and promotion',
                'logo' => 'images/logo/tour.jpg'
            ],
            [
                'name' => 'Civil Security',
                'code' => 'CIVSEC',
                'description' => 'Public safety and security services',
                'logo' => 'images/logo/civsec.jpg'
            ],
            [
                'name' => 'Office of the Municipal Accountant',
                'code' => 'ACCT',
                'description' => 'Financial accounting and reporting',
                'logo' => 'images/logo/acct.jpg'
            ],
            [
                'name' => 'Office of the Municipal Agriculturist',
                'code' => 'AGRI',
                'description' => 'Agricultural programs and services',
                'logo' => 'images/logo/agri.jpg'
            ],
            [
                'name' => 'Office of the Municipal Mayor',
                'code' => 'MAYOR',
                'description' => 'Executive leadership and administration',
                'logo' => 'images/logo/mayor.jpg'
            ],
            [
                'name' => 'Budget and Management Office',
                'code' => 'BUDGET',
                'description' => 'Budget preparation and fund control',
                'logo' => 'images/logo/budget.jpg'
            ],
            [
                'name' => 'Office of the Municipal Engineering',
                'code' => 'ENG',
                'description' => 'Engineering and infrastructure projects',
                'logo' => 'images/logo/eng.jpg'
            ],
            [
                'name' => 'Office of Health and Welfare',
                'code' => 'HEALTH',
                'description' => 'Health and social welfare services',
                'logo' => 'images/logo/health.jpg'
            ],
            [
                'name' => 'Human Resources Management Office',
                'code' => 'HRMO',
                'description' => 'Personnel and human resource management',
                'logo' => 'images/logo/hrmo.jpg'
            ],
            [
                'name' => 'Office of the Municipal Treasurer',
                'code' => 'TREAS',
                'description' => 'Revenue collection and cash management',
                'logo' => 'images/logo/treas.jpg'
            ],
            [
                'name' => 'Public Employment Service Office',
                'code' => 'PESO',
                'description' => 'Employment facilitation and labor programs',
                'logo' => 'images/logo/peso.jpg'
            ],
            [
                'name' => 'Municipal Planning and Development Office',
                'code' => 'MPDO',
                'description' => 'Planning and development coordination',
                'logo' => 'images/logo/mpdo.png'
            ],
            [
                'name' => 'Territorial Integrity Sangguniang Bayan',
                'code' => 'TISB',
                'description' => 'Legislative and territorial functions',
                'logo' => 'images/logo/sb.png'
            ],
            [
                'name' => 'Municipal Social Welfare and Development Office',
                'code' => 'MSWDO',
                'description' => 'Social welfare programs and community development',
                'logo' => 'images/logo/mswdo.png'
            ],
            [
                'name' => 'General Services Office',
                'code' => 'GSO',
                'description' => 'Procurement, property, and general services',
                'logo' => 'images/logo/gso.jpg'
            ],
            [
                'name' => 'Office of the Municipal Civil Registrar',
                'code' => 'OMCR',
                'description' => 'Civil registration and vital records management',
                'logo' => 'images/logo/registrar.jpg'
            ],
            [
                'name' => 'Information Office',
                'code' => 'INFO',
                'description' => 'Information office',
                'logo' => 'images/logo/info.png'
            ],
            [
                'name' => 'Municipal Health Office',
                'code' => 'MHO',
                'description' => 'Primary healthcare services and health programs',
                'logo' => 'images/logo/mho.jpg'
            ],
        ];

        foreach ($departments as $department) {
            DB::table('departments')->updateOrInsert(
                ['code' => $department['code']],
                $department
            );
        }
    }
}
