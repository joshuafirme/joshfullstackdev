<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\Handoff;
use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Handoff> */
class HandoffFactory extends Factory
{
    protected $model = Handoff::class;

    public function definition(): array
    {
        return ['project_id' => Project::factory(), 'title' => 'Synthetic handoff', 'details' => ['objective' => 'Review the test fixture'], 'body' => 'Synthetic reviewed handoff'];
    }
}
