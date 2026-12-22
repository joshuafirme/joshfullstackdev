<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return ['title' => $title, 'slug' => Str::slug($title), 'short_description' => fake()->sentence(), 'publication_status' => 'draft', 'status' => 'Ongoing', 'illustration' => 'network', 'is_featured' => false, 'display_order' => 0, 'features' => [], 'hidden_sections' => []];
    }

    public function published(): static
    {
        return $this->state(fn () => ['publication_status' => 'published']);
    }
}
