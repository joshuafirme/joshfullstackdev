<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectCategory extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'description', 'display_order'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
