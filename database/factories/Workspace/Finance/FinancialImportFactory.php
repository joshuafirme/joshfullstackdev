<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\User;
use App\Models\Workspace\Finance\FinancialImport;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialImportFactory extends Factory
{
    protected $model = FinancialImport::class;

    public function definition(): array
    {
        return ['file_hash' => hash('sha256', fake()->uuid()), 'status' => 'uploaded', 'details' => ['source_name' => 'synthetic.xlsx', 'sheets' => [], 'rows' => []], 'user_id' => User::factory()->administrator()];
    }
}
