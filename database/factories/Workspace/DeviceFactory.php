<?php

namespace Database\Factories\Workspace;

use App\Models\User;
use App\Models\Workspace\Device;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Device> */
class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        return ['user_id' => User::factory()->administrator(), 'name' => 'Synthetic device', 'os' => 'Windows', 'connector_version' => '1.0.0', 'codex_version' => '0.146.1', 'sync_enabled' => true];
    }
}
