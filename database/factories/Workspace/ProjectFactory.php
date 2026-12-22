<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    public function definition(): array
    {
        return ['name' => fake()->words(3, true), 'details' => ['description' => 'Synthetic development project', 'tags' => [], 'stack' => [], 'storage_authorized' => false], 'status' => 'active', 'priority' => 'normal', 'sync_enabled' => false];
    }
}
