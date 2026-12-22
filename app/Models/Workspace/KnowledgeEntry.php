<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KnowledgeEntry extends Model
{
    use HasFactory;

    protected $table = 'workspace_knowledge_entries';

    protected $fillable = ['project_id', 'conversation_id', 'title', 'details', 'category', 'pinned'];

    protected function casts(): array
    {
        return ['title' => 'encrypted', 'details' => 'encrypted:array', 'pinned' => 'boolean'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
