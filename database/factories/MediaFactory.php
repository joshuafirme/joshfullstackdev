<?php

namespace Database\Factories;

use App\Models\Media;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Media> */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => 'architecture.webp', 'path' => 'media/'.fake()->uuid().'.webp', 'mime_type' => 'image/webp', 'size' => 100, 'disk' => 'local', 'width' => 900, 'height' => 540, 'alt' => 'Architecture diagram'];
    }
}
