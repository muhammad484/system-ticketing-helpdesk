<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun demo (FR-02). Password semua akun: "password".
 * Akun demo hanya untuk lingkungan non-produksi.
 */
class UserSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $role = fn (string $name): int => Role::query()->where('role', $name)->value('id_role');
        $dept = fn (string $name): int => Department::query()->where('department', $name)->value('id_department');

        $users = [
            // [nama, email, role, departemen]
            ['Admin Helpdesk', 'admin@helpdesk.test', Role::ADMIN, 'IT Support'],
            ['Budi Santoso', 'support@helpdesk.test', Role::IT_SUPPORT, 'IT Support'],
            ['Rina Kusuma', 'rina.support@helpdesk.test', Role::IT_SUPPORT, 'IT Support'],
            ['Dewi Lestari', 'user@helpdesk.test', Role::USER, 'Keuangan'],
            ['Andi Pratama', 'andi@helpdesk.test', Role::USER, 'Operasional'],
            ['Siti Nurhaliza', 'siti@helpdesk.test', Role::USER, 'Human Resource Development'],
            ['Rizky Ramadhan', 'rizky@helpdesk.test', Role::USER, 'Pemasaran'],
            ['Maya Anggraini', 'maya@helpdesk.test', Role::USER, 'Keuangan'],
        ];

        foreach ($users as [$name, $email, $roleName, $deptName]) {
            User::query()->firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => self::DEMO_PASSWORD,
                'role_id' => $role($roleName),
                'department_id' => $dept($deptName),
            ]);
        }
    }
}
