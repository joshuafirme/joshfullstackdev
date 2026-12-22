<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Device;
use App\Models\Workspace\DeviceToken;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DeviceToken> */
class DeviceTokenFactory extends Factory
{
    protected $model = DeviceToken::class;

    public function definition(): array
    {
        return ['device_id' => Device::factory(), 'token_hash' => hash('sha256', fake()->uuid()), 'abilities' => ['projects:read', 'sync:write', 'handoffs:write'], 'expires_at' => now()->addDays(90)];
    }
}
