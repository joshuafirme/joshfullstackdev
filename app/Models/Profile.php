<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $fillable = ['name', 'headline', 'hero_heading', 'hero_description', 'about', 'email', 'location', 'social_links', 'highlights', 'ai_heading', 'ai_description', 'photo_id', 'cv_id'];

    protected function casts(): array
    {
        return ['social_links' => 'array', 'highlights' => 'array'];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_id');
    }

    public function cv(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cv_id');
    }
}
