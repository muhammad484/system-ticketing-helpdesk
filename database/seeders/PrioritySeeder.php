<?php

namespace Database\Seeders;

use App\Models\Priority;
use Illuminate\Database\Seeder;

class PrioritySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([Priority::LOW, Priority::MEDIUM, Priority::HIGH, Priority::URGENT] as $priority) {
            Priority::query()->firstOrCreate(['priority' => $priority]);
        }
    }
}
