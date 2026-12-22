<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Handoff extends Model
{
    use HasFactory;

    protected $table = 'workspace_handoffs';

    protected $fillable = ['project_id', 'device_id', 'request_id', 'payload_hash', 'title', 'details', 'body'];

    protected $hidden = ['payload_hash'];

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'details' => 'encrypted:array', 'body' => 'encrypted'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
