<?php

namespace App\Models\Workspace\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Billing extends Model
{
    use HasFactory;

    protected $table = 'workspace_billings';

    protected $fillable = ['contract_id', 'reference', 'description', 'type', 'status', 'amount', 'amount_basis', 'percentage', 'billing_date', 'due_date', 'details', 'import_key'];

    protected function casts(): array
    {
        return ['description' => 'encrypted', 'details' => 'encrypted:array', 'amount' => 'decimal:2', 'percentage' => 'decimal:2', 'billing_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'billing_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FinancialDocument::class, 'billing_id');
    }
}
