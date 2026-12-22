<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    protected $table = 'workspace_tasks';

    protected $fillable = ['project_id', 'conversation_id', 'handoff_id', 'title', 'details', 'status', 'priority', 'position', 'due_at', 'completed_at'];

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'details' => 'encrypted:array', 'position' => 'integer', 'due_at' => 'date', 'completed_at' => 'datetime'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
