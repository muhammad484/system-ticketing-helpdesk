<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role_id' => fn () => Role::query()->where('role', Role::USER)->first()?->getKey()
                ?? Role::factory()->create(['role' => Role::USER])->getKey(),
            'department_id' => Department::factory(),
        ];
    }

    private function withRole(string $role): static
    {
        return $this->state(fn () => [
            'role_id' => Role::query()->firstOrCreate(['role' => $role])->getKey(),
        ]);
    }

    public function admin(): static
    {
        return $this->withRole(Role::ADMIN);
    }

    public function itSupport(): static
    {
        return $this->withRole(Role::IT_SUPPORT);
    }

    public function user(): static
    {
        return $this->withRole(Role::USER);
    }
}
