<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['site_name', 'seo_title', 'seo_description', 'footer_content', 'logo_id', 'favicon_id', 'og_image_id', 'hidden_sections', 'maintenance_mode', 'analytics_domain', 'analytics_url'];

    protected function casts(): array
    {
        return ['hidden_sections' => 'array', 'maintenance_mode' => 'boolean'];
    }
}
