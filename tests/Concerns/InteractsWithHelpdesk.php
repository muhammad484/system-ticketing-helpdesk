<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Department;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\StatusSeeder;

/** Helper fixture untuk test fitur helpdesk (data master + akun + tiket). */
trait InteractsWithHelpdesk
{
    protected function seedMaster(): void
    {
        $this->seed([
            RoleSeeder::class,
            PrioritySeeder::class,
            StatusSeeder::class,
            DepartmentSeeder::class,
            CategorySeeder::class,
        ]);
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($this->withDepartment($attributes));
    }

    protected function support(array $attributes = []): User
    {
        return User::factory()->itSupport()->create($this->withDepartment($attributes));
    }

    protected function employee(array $attributes = []): User
    {
        return User::factory()->user()->create($this->withDepartment($attributes));
    }

    protected function makeTicket(
        User $owner,
        string $status = Status::OPEN,
        string $priority = Priority::MEDIUM,
        ?User $assignee = null,
        array $attributes = [],
    ): Ticket {
        return Ticket::factory()->create(array_merge([
            'user_id' => $owner->getKey(),
            'assigned_id' => $assignee?->getKey(),
            'category_id' => Category::query()->value('id_categories'),
            'priority_id' => Priority::query()->where('priority', $priority)->value('id_priority'),
            'status_id' => Status::query()->where('status', $status)->value('id_status'),
        ], $attributes));
    }

    private function withDepartment(array $attributes): array
    {
        return array_merge(['department_id' => Department::query()->value('id_department')], $attributes);
    }
}
