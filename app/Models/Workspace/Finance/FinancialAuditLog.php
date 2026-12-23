<?php

namespace App\Models\Workspace\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAuditLog extends Model
{
    use HasFactory;

    protected $table = 'workspace_financial_audit_logs';

    protected $fillable = ['user_id', 'action', 'record_type', 'record_id', 'details'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
