<?php

namespace App\Models\Workspace\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialDocument extends Model
{
    use HasFactory;

    protected $table = 'workspace_financial_documents';

    protected $fillable = ['contract_id', 'billing_id', 'payment_id', 'name', 'path', 'mime_type', 'size'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'path' => 'encrypted'];
    }
}
