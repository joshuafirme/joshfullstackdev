<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $table = 'workspace_messages';

    protected $fillable = ['conversation_id', 'source_key', 'turn_id', 'item_id', 'role', 'content', 'content_hash', 'position', 'source_updated_at'];

    protected $hidden = ['source_key', 'content_hash'];

    protected function casts(): array
    {
        return ['turn_id' => 'encrypted', 'item_id' => 'encrypted', 'content' => 'encrypted', 'position' => 'integer', 'source_updated_at' => 'datetime'];
    }
}
