<?php

namespace App\Models\Workspace;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PairingCode extends Model
{
    use HasFactory;

    protected $table = 'workspace_pairing_codes';

    protected $fillable = ['device_id', 'user_id', 'code_hash', 'abilities', 'expires_at', 'used_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['abilities' => 'array', 'expires_at' => 'datetime', 'used_at' => 'datetime'];
    }
}
