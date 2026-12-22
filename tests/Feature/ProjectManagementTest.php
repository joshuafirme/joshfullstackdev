<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use App\Policies\ProjectPolicy;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    public function test_admin_can_create_update_publish_delete_and_restore_a_project(): void
    {
        $admin = User::factory()->administrator()->create();
        $skill = Skill::first();
        $media = Media::factory()->create();
        $payload = [...Project::factory()->make(['title' => 'Documented work', 'slug' => 'documented-work'])->toArray(), 'skill_ids' => [$skill->id], 'gallery_ids' => [$media->id], 'overview' => '<p>Safe overview</p><script>alert(1)</script><img src=x onerror=alert(1)>'];
        $this->actingAs($admin)->post('/admin/projects', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $project = Project::where('slug', 'documented-work')->firstOrFail();
        $this->assertStringNotContainsString('<script', $project->overview);
        $this->assertStringNotContainsString('onerror', $project->overview);
        $this->assertSame([$skill->id], $project->skills->pluck('id')->all());
        $this->assertSame([$media->id], $project->gallery->pluck('id')->all());
        $this->put('/admin/projects/'.$project->id, [...$payload, 'title' => 'Revised work'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'title' => 'Revised work']);
        $this->post('/admin/projects/'.$project->id.'/publish', ['publication_status' => 'published'])->assertSessionHasNoErrors();
        $this->get('/projects/'.$project->slug)->assertOk();
        $this->delete('/admin/projects/'.$project->id)->assertRedirect('/admin/projects');
        $this->assertSoftDeleted($project);
        $this->get('/projects/'.$project->slug)->assertNotFound();
        $this->post('/admin/projects/'.$project->id.'/restore')->assertSessionHasNoErrors();
        $this->assertNotSoftDeleted($project);
    }

    public function test_invalid_project_is_rejected_without_creating_content(): void
    {
        $admin = User::factory()->administrator()->create();
        $count = Project::count();
        $this->actingAs($admin)->post('/admin/projects', ['title' => 'Bad URL', 'slug' => '<script>'])->assertSessionHasErrors(['slug', 'short_description', 'status', 'publication_status']);
        $this->assertDatabaseCount('projects', $count);
    }

    public function test_non_admin_is_forbidden_to_write_projects(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/admin/projects', Project::factory()->make()->toArray())->assertForbidden();
    }

    public function test_project_policy_permission_matrix(): void
    {
        $policy = new ProjectPolicy;
        $admin = User::factory()->administrator()->make();
        $user = User::factory()->make();
        $project = Project::factory()->make();
        foreach (['view', 'update', 'delete', 'restore'] as $ability) {
            $this->assertTrue($policy->$ability($admin, $project));
            $this->assertFalse($policy->$ability($user, $project));
        }
        $this->assertTrue($policy->create($admin));
        $this->assertFalse($policy->create($user));
    }

    public function test_project_ordering_persists_and_duplicate_ids_are_rejected(): void
    {
        $admin = User::factory()->administrator()->create();
        $projects = Project::factory()->count(2)->create();
        $this->actingAs($admin)->post('/admin/projects/reorder', ['ids' => [$projects[1]->id, $projects[0]->id]])->assertSessionHasNoErrors();
        $this->assertSame(0, $projects[1]->fresh()->display_order);
        $this->assertSame(1, $projects[0]->fresh()->display_order);
        $this->post('/admin/projects/reorder', ['ids' => [$projects[0]->id, $projects[0]->id]])->assertSessionHasErrors('ids.0');
    }
}
