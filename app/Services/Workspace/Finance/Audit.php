<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\FinancialAuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    public function record(string $action, Model $record, array $before = [], ?string $reason = null): void
    {
        FinancialAuditLog::create(['user_id' => auth()->id(), 'action' => $action, 'record_type' => $record->getMorphClass(), 'record_id' => $record->id, 'details' => ['before' => $before, 'after' => $action === 'deleted' ? [] : ($record->fresh(array_keys($record->getRelations()))?->toArray() ?? []), 'reason' => $reason]]);
    }
}
