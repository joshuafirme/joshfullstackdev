<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Message> */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return ['conversation_id' => Conversation::factory(), 'source_key' => hash('sha256', fake()->uuid()), 'turn_id' => fake()->uuid(), 'item_id' => fake()->uuid(), 'role' => 'assistant', 'content' => 'Synthetic test message', 'content_hash' => hash('sha256', 'Synthetic test message'), 'position' => 0, 'source_updated_at' => now()];
    }
}
