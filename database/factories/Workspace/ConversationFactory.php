<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Conversation> */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return ['project_id' => Project::factory(), 'device_id' => Device::factory(), 'source_key' => hash('sha256', fake()->uuid()), 'source_thread_id' => fake()->uuid(), 'title' => 'Synthetic debugging conversation', 'tags' => [], 'source_updated_at' => now(), 'synced_at' => now()];
    }
}
