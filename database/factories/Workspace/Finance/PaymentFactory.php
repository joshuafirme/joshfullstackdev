<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\User;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return ['contract_id' => Contract::factory(), 'reference' => 'SYN-PAY-'.fake()->unique()->numerify('######'), 'idempotency_key' => fake()->uuid(), 'payload_hash' => hash('sha256', fake()->uuid()), 'duplicate_key' => hash('sha256', fake()->uuid()), 'amount' => '2500.00', 'received_date' => now()->toDateString(), 'kind' => 'receipt', 'method' => 'bank_transfer', 'status' => 'confirmed', 'details' => [], 'recorded_by' => User::factory()->administrator()];
    }
}
