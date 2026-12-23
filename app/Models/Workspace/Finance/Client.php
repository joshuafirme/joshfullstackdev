<?php

namespace App\Models\Workspace\Finance;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $table = 'workspace_clients';

    protected $fillable = ['name', 'name_key', 'details', 'status'];

    protected $hidden = ['name_key'];

    protected function casts(): array
    {
        return ['name' => 'encrypted', 'details' => 'encrypted:array'];
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class, 'client_id');
    }
}
