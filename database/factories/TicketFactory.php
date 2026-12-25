<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Priority;
use App\Models\Status;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    public function definition(): array
    {
        $createdAt = fake()->dateTimeBetween('-30 days', 'now');

        return [
            // Format TKT-YYYYMMDD-XXXX; urutan acak dipakai di factory (generator asli ada di service).
            'ticket_code' => 'TKT-'.$createdAt->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'user_id' => User::factory(),
            'assigned_id' => null,
            'category_id' => Category::factory(),
            'subject' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'priority_id' => Priority::factory(),
            'status_id' => Status::factory(),
            'attachment' => null,
            'resolved_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => [
            'status_id' => Status::query()->firstOrCreate(['status' => $status])->getKey(),
        ]);
    }

    public function priority(string $priority): static
    {
        return $this->state(fn () => [
            'priority_id' => Priority::query()->firstOrCreate(['priority' => $priority])->getKey(),
        ]);
    }

    public function resolvedAt(\DateTimeInterface $at): static
    {
        return $this->status(Status::RESOLVED)->state(fn () => ['resolved_at' => $at]);
    }
}
