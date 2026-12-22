<?php

namespace Database\Factories\Workspace;

use App\Models\User;
use App\Models\Workspace\PairingCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PairingCode> */
class PairingCodeFactory extends Factory
{
    protected $model = PairingCode::class;

    public function definition(): array
    {
        return ['user_id' => User::factory()->administrator(), 'code_hash' => hash('sha256', fake()->uuid()), 'abilities' => ['projects:read', 'sync:write', 'handoffs:write'], 'expires_at' => now()->addMinutes(5)];
    }
}
