<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certification extends Model
{
    protected $fillable = ['title', 'issuer', 'credential_url', 'image_id', 'issued_at', 'display_order'];

    protected function casts(): array
    {
        return ['issued_at' => 'date:Y-m-d'];
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }
}
