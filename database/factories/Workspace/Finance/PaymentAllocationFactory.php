<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Payment;
use App\Models\Workspace\Finance\PaymentAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentAllocationFactory extends Factory
{
    protected $model = PaymentAllocation::class;

    public function definition(): array
    {
        return ['payment_id' => Payment::factory(), 'billing_id' => fn (array $attributes) => Billing::factory()->create(['contract_id' => Payment::findOrFail($attributes['payment_id'])->contract_id])->id, 'amount' => '1000.00'];
    }
}
