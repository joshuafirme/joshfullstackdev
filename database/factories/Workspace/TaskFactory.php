<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Project;
use App\Models\Workspace\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Task> */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return ['project_id' => Project::factory(), 'title' => 'Synthetic development task', 'details' => ['description' => 'Review the synthetic fixture'], 'status' => 'backlog', 'priority' => 'normal', 'position' => 0];
    }
}
