<?php

namespace App\Models\Workspace\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialSetting extends Model
{
    use HasFactory;

    protected $table = 'workspace_financial_settings';

    protected $fillable = ['details'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }
}
