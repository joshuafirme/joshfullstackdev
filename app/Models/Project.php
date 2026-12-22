<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    public const CARD_COLUMNS = ['id', 'title', 'slug', 'client', 'short_description', 'status', 'illustration', 'is_featured', 'display_order', 'project_category_id', 'featured_image_id'];

    protected $fillable = ['title', 'slug', 'client', 'short_description', 'overview', 'business_problem', 'solution', 'role', 'features', 'architecture', 'challenges', 'results', 'project_category_id', 'featured_image_id', 'illustration', 'external_url', 'status', 'start_date', 'end_date', 'is_featured', 'publication_status', 'display_order', 'seo_title', 'seo_description', 'hidden_sections'];

    protected function casts(): array
    {
        return ['features' => 'array', 'hidden_sections' => 'array', 'is_featured' => 'boolean', 'start_date' => 'date:Y-m-d', 'end_date' => 'date:Y-m-d'];
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('publication_status', 'published');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProjectCategory::class, 'project_category_id');
    }

    public function featuredImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_image_id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class);
    }

    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'project_media')->withPivot('display_order')->orderByPivot('display_order');
    }
}
