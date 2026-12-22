<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = ['name', 'path', 'mime_type', 'size', 'width', 'height', 'alt', 'disk'];

    protected $hidden = ['path', 'disk'];

    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return route('media.show', $this->id);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_media');
    }

    public function isReferenced(): bool
    {
        return $this->projects()->withTrashed()->exists()
            || Project::withTrashed()->where('featured_image_id', $this->id)->exists()
            || Profile::where('photo_id', $this->id)->orWhere('cv_id', $this->id)->exists()
            || Certification::where('image_id', $this->id)->exists()
            || Setting::where('logo_id', $this->id)->orWhere('favicon_id', $this->id)->orWhere('og_image_id', $this->id)->exists();
    }

    public function isPubliclyReferenced(): bool
    {
        return Project::published()->where('featured_image_id', $this->id)->exists()
            || $this->projects()->published()->exists()
            || Profile::where('photo_id', $this->id)->orWhere('cv_id', $this->id)->exists()
            || Certification::where('image_id', $this->id)->exists()
            || Setting::where('logo_id', $this->id)->orWhere('favicon_id', $this->id)->orWhere('og_image_id', $this->id)->exists();
    }
}
