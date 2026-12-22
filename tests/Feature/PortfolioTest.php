<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    public function test_home_renders_verified_database_content(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home')->where('profile.name', 'Joshua Firme')->has('projects', 7)->has('skillCategories', 7));
    }

    public function test_public_archive_excludes_drafts_and_supports_search(): void
    {
        $draft = Project::factory()->create(['title' => 'Secret draft', 'slug' => 'secret-draft']);
        $this->get('/projects?search=MapWeave')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Projects')->has('projects.data', 1)->where('projects.data.0.slug', 'mapweave'));
        $this->get('/projects/'.$draft->slug)->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('alipaygate')->assertDontSee('secret-draft');
    }

    public function test_case_study_hides_configured_sections(): void
    {
        $project = Project::factory()->published()->create(['overview' => '<p>Visible content</p>', 'results' => 'Private results', 'hidden_sections' => ['results']]);
        $this->get('/projects/'.$project->slug)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Project')->where('project.overview', '<p>Visible content</p>')->where('project.results', null));
    }

    public function test_private_media_is_not_available_to_visitors(): void
    {
        $media = Media::factory()->create();
        $this->get('/media/'.$media->id)->assertNotFound();
    }

    public function test_supplied_cv_download_has_pdf_headers(): void
    {
        $this->get('/cv')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_admin_preview_can_render_a_draft_without_publishing(): void
    {
        $admin = User::factory()->administrator()->create();
        $project = Project::factory()->create();
        $this->actingAs($admin)->get('/admin/projects/'.$project->id.'/preview')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertInertia(fn (Assert $page) => $page->component('Public/Project')->where('preview', true));
        $this->assertSame('draft', $project->fresh()->publication_status);
    }

    public function test_maintenance_mode_returns_503_but_allows_admin_login(): void
    {
        Setting::first()->update(['maintenance_mode' => true]);
        $this->get('/')->assertStatus(503)->assertHeader('Retry-After', '3600');
        $this->get('/admin/login')->assertOk();
    }
}
