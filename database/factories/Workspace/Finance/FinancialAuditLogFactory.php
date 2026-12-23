<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\User;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialAuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialAuditLogFactory extends Factory
{
    protected $model = FinancialAuditLog::class;

    public function definition(): array
    {
        return ['user_id' => User::factory()->administrator(), 'action' => 'synthetic_review', 'record_type' => Contract::class, 'record_id' => 1, 'details' => ['reason' => 'Synthetic audit review']];
    }
}
