<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Contract;
use Illuminate\Database\Eloquent\Factories\Factory;

class BillingFactory extends Factory
{
    protected $model = Billing::class;

    public function definition(): array
    {
        return ['contract_id' => Contract::factory(), 'reference' => 'SYN-BILL-'.fake()->unique()->numerify('######'), 'description' => 'Synthetic milestone', 'type' => 'milestone_payment', 'status' => 'issued', 'amount' => '5000.00', 'amount_basis' => 'fixed', 'billing_date' => now()->subDays(10)->toDateString(), 'due_date' => now()->subDay()->toDateString(), 'details' => []];
    }
}
