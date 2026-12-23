<?php

namespace App\Models\Workspace;

use App\Models\Workspace\Finance\Contract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $table = 'workspace_projects';

    protected $fillable = ['name', 'details', 'status', 'priority', 'sync_enabled', 'portfolio_project_id'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'details' => 'encrypted:array', 'sync_enabled' => 'boolean'];
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'project_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'project_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id');
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(Handoff::class, 'project_id');
    }
}
