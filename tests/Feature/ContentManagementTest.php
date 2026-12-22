<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    public function test_admin_can_update_profile_and_sanitize_its_biography(): void
    {
        $admin = User::factory()->administrator()->create();
        $profile = Profile::first();
        $data = $profile->only($profile->getFillable());
        $this->actingAs($admin)->put('/admin/content/profile/'.$profile->id, [...$data, 'headline' => 'Updated professional headline', 'about' => '<p>Public biography</p><script>alert(1)</script>', 'is_admin' => true])->assertSessionHasNoErrors();
        $this->assertSame('Updated professional headline', $profile->fresh()->headline);
        $this->assertStringNotContainsString('<script', $profile->fresh()->about);
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('profile.headline', 'Updated professional headline'));
    }

    public function test_category_skill_and_certification_crud_validate_links(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post('/admin/content/skill-categories', ['name' => 'QA category', 'slug' => 'qa-category', 'display_order' => 10])->assertSessionHasNoErrors();
        $category = SkillCategory::where('slug', 'qa-category')->firstOrFail();
        $this->post('/admin/content/skills', ['name' => 'QA technology', 'skill_category_id' => $category->id, 'is_featured' => true, 'display_order' => 0])->assertSessionHasNoErrors();
        $skill = Skill::where('name', 'QA technology')->firstOrFail();
        $this->delete('/admin/content/skill-categories/'.$category->id)->assertSessionHas('error');
        $this->assertModelExists($category);
        $this->delete('/admin/content/skills/'.$skill->id)->assertSessionHas('success');
        $this->delete('/admin/content/skill-categories/'.$category->id)->assertSessionHas('success');
        $this->assertModelMissing($category);
        $this->post('/admin/content/certifications', ['title' => 'A credential', 'issuer' => 'An issuer', 'credential_url' => 'javascript:alert(1)', 'display_order' => 0])->assertSessionHasErrors('credential_url');
        $this->assertDatabaseMissing('certifications', ['title' => 'A credential']);
    }

    public function test_admin_can_read_mark_archive_and_delete_inquiries(): void
    {
        $admin = User::factory()->administrator()->create();
        $inquiry = ContactInquiry::create(['name' => 'Alex', 'email' => 'alex@example.com', 'subject' => 'A question', 'message' => 'A private contact inquiry.']);
        $this->actingAs($admin)->get('/admin/inquiries/'.$inquiry->id)->assertOk();
        $this->assertNotNull($inquiry->fresh()->read_at);
        $this->patch('/admin/inquiries/'.$inquiry->id, ['action' => 'unread'])->assertSessionHasNoErrors();
        $this->assertNull($inquiry->fresh()->read_at);
        $this->patch('/admin/inquiries/'.$inquiry->id, ['action' => 'archive'])->assertSessionHasNoErrors();
        $this->assertNotNull($inquiry->fresh()->archived_at);
        $this->delete('/admin/inquiries/'.$inquiry->id)->assertRedirect('/admin/inquiries');
        $this->assertModelMissing($inquiry);
    }

    public function test_public_project_summaries_do_not_serialize_case_study_bodies(): void
    {
        Project::factory()->published()->create(['title' => 'Card payload test', 'slug' => 'card-payload-test', 'results' => 'Do not expose in listing', 'hidden_sections' => ['results']]);
        $this->get('/projects?search=Card%20payload%20test')->assertInertia(fn (Assert $page) => $page->has('projects.data', 1)->missing('projects.data.0.results')->missing('projects.data.0.architecture'));
    }

    public function test_reordering_another_page_preserves_its_offset(): void
    {
        $admin = User::factory()->administrator()->create();
        $project = Project::factory()->create();
        $this->actingAs($admin)->post('/admin/projects/reorder', ['ids' => [$project->id], 'offset' => 20])->assertSessionHasNoErrors();
        $this->assertSame(20, $project->fresh()->display_order);
    }

    public function test_admin_project_filters_have_an_explicit_sort_default(): void
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->get('/admin/projects')->assertInertia(fn (Assert $page) => $page->where('filters.sort', 'order'));
    }
}
