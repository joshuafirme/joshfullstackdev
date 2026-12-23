<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\FinancialSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialSettingFactory extends Factory
{
    protected $model = FinancialSetting::class;

    public function definition(): array
    {
        return ['details' => ['reminder_days' => [3, 7, 14]]];
    }
}
