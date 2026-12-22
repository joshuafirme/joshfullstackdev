<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SyncRun extends Model
{
    use HasFactory;

    protected $table = 'workspace_sync_runs';

    protected $fillable = ['device_id', 'project_id', 'request_id', 'payload_hash', 'status', 'conversation_count', 'message_count', 'failure_code', 'completed_at'];

    protected $hidden = ['payload_hash'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }
}
