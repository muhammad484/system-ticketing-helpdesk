<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([Role::ADMIN, Role::IT_SUPPORT, Role::USER] as $role) {
            Role::query()->firstOrCreate(['role' => $role]);
        }
    }
}
