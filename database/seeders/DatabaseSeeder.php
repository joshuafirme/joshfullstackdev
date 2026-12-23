<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PortfolioSeeder::class);
        if (! app()->runningUnitTests() && filled(config('finance.seed_workbook'))) {
            $this->call(FinanceSeeder::class);
        }
    }
}
