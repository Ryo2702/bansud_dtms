<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Intervention\Image\Facades\Image;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Tourism Office',
                'code' => 'TOUR',
                'logo' => 'images/logo/tour.jpg'
            ],
            [
                'name' => 'Civil Security',
                'code' => 'CIVSEC',
                'logo' => 'images/logo/civisec.jpg'
            ],
            [
                'name' => 'Office of the Municipal Accountant',
                'code' => 'ACCT',
                'logo' => 'images/logo/acct.jpg'
            ],
            [
                'name' => 'Office of the Municipal Agriculturist',
                'code' => 'AGRI',
                'logo' => 'images/logo/agri.jpg'
            ],
            [
                'name' => 'Office of the Municipal Mayor',
                'code' => 'MAYOR',
                'logo' => 'images/logo/mayor.jpg'
            ],
            [
                'name' => 'Budget and Management Office',
                'code' => 'BUDGET',
                'logo' => 'images/logo/budget.jpg'
            ],
            [
                'name' => 'Office of the Municipal Engineering',
                'code' => 'ENG',
                'logo' => 'images/logo/eng.jpg'
            ],
            [
                'name' => 'Office of Health and Welfare',
                'code' => 'HEALTH',
                'logo' => 'images/logo/health.jpg'
            ],
            [
                'name' => 'Human Resources Management Office',
                'code' => 'HRMO',
                'logo' => 'images/logo/hrmo.jpg'
            ],
            [
                'name' => 'Office of the Municipal Treasurer',
                'code' => 'TREAS',
                'logo' => 'images/logo/treas.jpg'
            ],
            [
                'name' => 'Public Employment Service Office',
                'code' => 'PESO',
                'logo' => 'images/logo/peso.jpg'
            ],
            [
                'name' => 'Municipal Planning and Development Office',
                'code' => 'MPDO',
                'logo' => 'images/logo/mpdo.png'
            ],
            [
                'name' => 'Territorial Integrity Sangguniang Bayan',
                'code' => 'TISB',
                'logo' => 'images/logo/sb.png'
            ],
            [
                'name' => 'Municipal Social Welfare and Development Office',
                'code' => 'MSWDO',
                'logo' => 'images/logo/mswdo.png'
            ],
            [
                'name' => 'General Services Office',
                'code' => 'GSO',
                'logo' => 'images/logo/gso.jpg'
            ],
            [
                'name' => 'Office of the Municipal Civil Registrar',
                'code' => 'OMCR',
                'logo' => 'images/logo/registrar.jpg'
            ],
            [
                'name' => 'Information Office',
                'code' => 'INFO',
                'logo' => 'images/logo/info.png'
            ],
            [
                'name' => 'Municipal Health Office',
                'code' => 'MHO',
                'logo' => 'images/logo/mho.png'
            ],
            [
                'name' => 'Bids and Awards Committee',
                'code' => 'BAC',
                'logo' => 'images/logo/default.png'
            ]
            
        ];

$publicLogosDir = storage_path('app/public/logos');
        if (!File::exists($publicLogosDir)) {
            File::makeDirectory($publicLogosDir, 0755, true);
        }
        // make sure logos source folder exists: database/seeders/logos/
        foreach ($departments as $department) {
            $basename = basename($department['logo']);
            $candidates = [
                database_path('seeders/logos/' . $basename),
                public_path('images/logo/' . $basename),
                resource_path('seeders/logos/' . $basename),
            ];

            $sourceFile = null;
            foreach ($candidates as $candidate) {
                if (File::exists($candidate)) {
                    $sourceFile = $candidate;
                    break;
                }
            }

            $ext = pathinfo($basename, PATHINFO_EXTENSION) ?: 'png';
            $filename = strtolower($department['code']) . '.' . $ext;
            $destPath = 'logos/' . $filename;
            $targetFile = storage_path("app/public/{$destPath}");

            // ensure target directory exists
            if (!File::exists(dirname($targetFile))) {
                File::makeDirectory(dirname($targetFile), 0755, true);
            }

            if ($sourceFile) {
                try {
                    Image::make($sourceFile)->fit(200, 200)->save($targetFile);
                } catch (\Throwable $e) {
                    // fallback to plain copy if image lib fails
                    File::copy($sourceFile, $targetFile);
                }
            } else {
                // fallback: use a shared default (ensure public/images/logo/default.png exists)
                File::copy(public_path('images/logo/default.png'), $targetFile);
            }

            DB::table('departments')->updateOrInsert(
                ['code' => $department['code']],
                [
                    'name' => $department['name'],
                    'code' => $department['code'],
                    'logo' => $destPath,
                ]
            );
        }
    }
}
