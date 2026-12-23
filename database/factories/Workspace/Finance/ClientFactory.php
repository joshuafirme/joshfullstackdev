<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return ['name' => 'Synthetic client '.fake()->unique()->numerify('#####'), 'name_key' => hash('sha256', fake()->uuid()), 'details' => ['email' => 'billing@example.invalid'], 'status' => 'active'];
    }
}
