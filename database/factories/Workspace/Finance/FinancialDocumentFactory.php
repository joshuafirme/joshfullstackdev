<?php

namespace Database\Factories\Workspace\Finance;

use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

class FinancialDocumentFactory extends Factory
{
    protected $model = FinancialDocument::class;

    public function definition(): array
    {
        return ['contract_id' => Contract::factory(), 'name' => 'synthetic.pdf', 'path' => 'finance/documents/synthetic.pdf', 'mime_type' => 'application/pdf', 'size' => 100];
    }
}
