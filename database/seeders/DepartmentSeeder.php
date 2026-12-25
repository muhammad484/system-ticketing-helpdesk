<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            'IT Support',
            'Keuangan',
            'Human Resource Development',
            'Operasional',
            'Pemasaran',
        ];

        foreach ($departments as $department) {
            Department::query()->firstOrCreate(['department' => $department]);
        }
    }
}
