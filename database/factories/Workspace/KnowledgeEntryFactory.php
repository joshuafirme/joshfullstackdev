<?php

namespace Database\Factories\Workspace;

use App\Models\Workspace\KnowledgeEntry;
use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<KnowledgeEntry> */
class KnowledgeEntryFactory extends Factory
{
    protected $model = KnowledgeEntry::class;

    public function definition(): array
    {
        return ['project_id' => Project::factory(), 'title' => 'Synthetic integration notes', 'details' => ['body' => 'Safe test knowledge'], 'category' => 'Architecture', 'pinned' => false];
    }
}
