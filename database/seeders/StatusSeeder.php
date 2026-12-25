<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            Status::OPEN,
            Status::IN_PROGRESS,
            Status::PENDING,
            Status::RESOLVED,
            Status::CLOSED,
        ];

        foreach ($statuses as $status) {
            Status::query()->firstOrCreate(['status' => $status]);
        }
    }
}
