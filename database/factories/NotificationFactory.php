<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ticket_id' => Ticket::factory(),
            'type' => fake()->randomElement([Notification::TYPE_ASSIGNED, Notification::TYPE_NEW_COMMENT, Notification::TYPE_STATUS_CHANGED]),
            'message' => fake()->sentence(),
            'read_at' => null,
        ];
    }
}
