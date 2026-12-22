<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\SyncCheckpoint;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SyncCheckpoint> */
class SyncCheckpointFactory extends Factory
{
    protected $model = SyncCheckpoint::class;

    public function definition(): array
    {
        return ['device_id' => Device::factory(), 'conversation_id' => Conversation::factory(), 'content_hash' => hash('sha256', fake()->uuid()), 'last_synced_at' => now()];
    }
}
