<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        return ['client_id' => Client::factory(), 'project_id' => Project::factory(), 'reference' => 'SYN-CON-'.fake()->unique()->numerify('######'), 'title' => 'Synthetic software contract', 'details' => ['scope' => 'Synthetic development scope'], 'amount' => '10000.00', 'adjustment_amount' => '0.00', 'type' => 'software_development', 'status' => 'approved', 'approval_date' => now()->subDay()->toDateString()];
    }
}
