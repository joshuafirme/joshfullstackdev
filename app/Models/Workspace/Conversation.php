<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Conversation extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'workspace_conversations';

    protected $fillable = ['project_id', 'device_id', 'source_key', 'source_thread_id', 'title', 'status', 'pinned', 'tags', 'source_created_at', 'source_updated_at', 'synced_at'];

    protected $hidden = ['source_key'];

    protected function casts(): array
    {
        return ['source_thread_id' => 'encrypted', 'title' => 'encrypted', 'tags' => 'encrypted:array', 'pinned' => 'boolean', 'source_created_at' => 'datetime', 'source_updated_at' => 'datetime', 'synced_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class, 'device_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }
}
