<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Setting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Setting> */
class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return ['details' => ['retention_enabled' => false, 'retention_days' => 180]];
    }
}
