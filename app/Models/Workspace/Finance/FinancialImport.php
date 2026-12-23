<?php

namespace App\Models\Workspace\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialImport extends Model
{
    use HasFactory;

    protected $table = 'workspace_financial_imports';

    protected $fillable = ['file_hash', 'status', 'details', 'user_id', 'confirmed_at'];

    protected $hidden = ['file_hash'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array', 'confirmed_at' => 'datetime'];
    }
}
