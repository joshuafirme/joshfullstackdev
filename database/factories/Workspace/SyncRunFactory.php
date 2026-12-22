<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Device;
use App\Models\Workspace\Project;
use App\Models\Workspace\SyncRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SyncRun> */
class SyncRunFactory extends Factory
{
    protected $model = SyncRun::class;

    public function definition(): array
    {
        return ['device_id' => Device::factory(), 'project_id' => Project::factory(), 'request_id' => fake()->uuid(), 'payload_hash' => hash('sha256', fake()->uuid()), 'status' => 'completed', 'conversation_count' => 1, 'message_count' => 1, 'completed_at' => now()];
    }
}
