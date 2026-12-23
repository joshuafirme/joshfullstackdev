<?php

namespace App\Models\Workspace\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'workspace_payments';

    protected $fillable = ['contract_id', 'reference', 'idempotency_key', 'payload_hash', 'duplicate_key', 'amount', 'received_date', 'kind', 'method', 'status', 'details', 'recorded_by', 'corrects_payment_id', 'import_key'];

    protected $hidden = ['payload_hash', 'duplicate_key', 'idempotency_key', 'import_key'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array', 'amount' => 'decimal:2', 'received_date' => 'date:Y-m-d'];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'contract_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FinancialDocument::class, 'payment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
