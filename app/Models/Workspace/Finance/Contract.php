<?php

namespace App\Models\Workspace\Finance;

use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    use HasFactory;

    protected $table = 'workspace_contracts';

    protected $fillable = ['client_id', 'project_id', 'reference', 'title', 'details', 'amount', 'adjustment_amount', 'type', 'status', 'proposal_date', 'approval_date', 'start_date', 'completion_date', 'import_key'];

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'details' => 'encrypted:array', 'amount' => 'decimal:2', 'adjustment_amount' => 'decimal:2', 'proposal_date' => 'date:Y-m-d', 'approval_date' => 'date:Y-m-d', 'start_date' => 'date:Y-m-d', 'completion_date' => 'date:Y-m-d'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class, 'contract_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'contract_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FinancialDocument::class, 'contract_id');
    }
}
