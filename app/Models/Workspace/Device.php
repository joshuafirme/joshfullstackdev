<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Device extends Model
{
    use HasFactory;

    protected $table = 'workspace_devices';

    protected $fillable = ['user_id', 'name', 'os', 'connector_version', 'codex_version', 'sync_enabled', 'last_seen_at', 'last_synced_at'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'sync_enabled' => 'boolean', 'last_seen_at' => 'datetime', 'last_synced_at' => 'datetime'];
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class, 'device_id');
    }
}
