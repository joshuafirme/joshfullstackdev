<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SyncCheckpoint extends Model
{
    use HasFactory;

    protected $table = 'workspace_sync_checkpoints';

    protected $fillable = ['device_id', 'conversation_id', 'content_hash', 'last_synced_at'];

    protected $hidden = ['content_hash'];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime'];
    }
}
