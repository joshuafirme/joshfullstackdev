<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'workspace_settings';

    protected $fillable = ['details'];

    protected function casts(): array
    {
        return ['details' => 'encrypted:array'];
    }
}
