<?php

namespace Tests\Feature;

use App\Models\Project as PortfolioProject;
use App\Models\User;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\DeviceToken;
use App\Models\Workspace\Handoff;
use App\Models\Workspace\KnowledgeEntry;
use App\Models\Workspace\Message;
use App\Models\Workspace\Project;
use App\Models\Workspace\Setting;
use App\Models\Workspace\Task;
use App\Services\Workspace\Markdown;
use App\Services\Workspace\PairingService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    #[TestWith(['/admin/workspace'])]
    #[TestWith(['/admin/workspace/records/projects'])]
    #[TestWith(['/admin/workspace/records/knowledge'])]
    #[TestWith(['/admin/workspace/records/handoffs'])]
    #[TestWith(['/admin/workspace/records/tasks'])]
    #[TestWith(['/admin/workspace/conversations'])]
    #[TestWith(['/admin/workspace/devices'])]
    #[TestWith(['/admin/workspace/sync-logs'])]
    #[TestWith(['/admin/workspace/settings'])]
    #[TestWith(['/admin/workspace/instructions'])]
    public function test_workspace_pages_require_admin_and_never_allow_regular_users(string $path): void
    {
        $this->get($path)->assertRedirect('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs(User::factory()->create())->get($path)->assertForbidden();
        $this->actingAs(User::factory()->administrator()->create())->get($path)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    }

    #[TestWith(['projects'])]
    #[TestWith(['knowledge'])]
    #[TestWith(['handoffs'])]
    #[TestWith(['tasks'])]
    public function test_workspace_creation_forms_render(string $resource): void
    {
        $this->actingAs(User::factory()->administrator()->create())->get('/admin/workspace/records/'.$resource.'/create')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Workspace/Edit')->where('resource', $resource));
    }

    public function test_project_crud_is_private_encrypted_and_sync_starts_disabled(): void
    {
        $admin = User::factory()->administrator()->create();
        $data = ['name' => 'Synthetic confidential project', 'details' => ['description' => 'Synthetic private description', 'repository_url' => 'https://user:secret@example.invalid/team/repository.git?token=secret', 'stack' => ['Laravel'], 'storage_authorized' => false], 'status' => 'active', 'priority' => 'normal', 'sync_enabled' => false];
        $this->actingAs($admin)->post('/admin/workspace/records/projects', $data)->assertSessionHasNoErrors();
        $project = Project::firstOrFail();
        $this->assertFalse($project->sync_enabled);
        $this->assertSame('https://example.invalid/team/repository.git', $project->details['repository_url']);
        $this->assertStringNotContainsString('Synthetic confidential', DB::table('workspace_projects')->value('name'));
        $this->get('/')->assertOk()->assertDontSee('Synthetic confidential project')->assertInertia(fn (Assert $page) => $page->missing('workspace'));
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('workspace');
        $data['name'] = 'Renamed synthetic project';
        $this->put('/admin/workspace/records/projects/'.$project->id, $data)->assertSessionHasNoErrors();
        $this->assertSame('Renamed synthetic project', $project->fresh()->name);
        $this->get('/admin/workspace/records/projects/'.$project->id)->assertOk();
        $this->get('/admin/workspace/records/projects/'.$project->id.'/edit')->assertOk();
    }

    public function test_project_sync_requires_explicit_storage_authorization(): void
    {
        $this->actingAs(User::factory()->administrator()->create())->post('/admin/workspace/records/projects', ['name' => 'Synthetic', 'details' => ['storage_authorized' => false], 'status' => 'active', 'priority' => 'normal', 'sync_enabled' => true])->assertSessionHasErrors('sync_enabled');
        $this->assertDatabaseCount('workspace_projects', 0);
    }

    public function test_conversation_reader_search_and_exports_only_include_approved_text(): void
    {
        $admin = User::factory()->administrator()->create();
        $conversation = Conversation::factory()->create();
        Message::factory()->create(['conversation_id' => $conversation->id, 'content' => 'Synthetic searchable engineering marker']);
        $this->actingAs($admin)->get('/admin/workspace/conversations?search=searchable')->assertOk()->assertInertia(fn (Assert $page) => $page->has('records.data', 1));
        $this->get('/admin/workspace/conversations/'.$conversation->id)->assertOk()->assertInertia(fn (Assert $page) => $page->has('messages.data', 1));
        $this->get('/admin/workspace/conversations/'.$conversation->id.'/export')->assertOk()->assertSee('Synthetic searchable engineering marker');
        $this->get('/admin/workspace/conversations/'.$conversation->id.'/export?format=json')->assertOk()->assertJsonPath('thread_id', $conversation->source_thread_id)->assertJsonCount(1, 'messages');
        $this->put('/admin/workspace/conversations/'.$conversation->id, ['title' => 'Reviewed title', 'pinned' => true, 'status' => 'archived', 'tags' => ['Laravel']])->assertSessionHasNoErrors();
        $this->assertTrue($conversation->fresh()->pinned);
        $this->assertSame('archived', $conversation->fresh()->status);
    }

    public function test_markdown_removes_active_html_images_and_unsafe_links_and_highlights_code(): void
    {
        $fence = str_repeat(chr(96), 3);
        $html = app(Markdown::class)->render("<script>alert('synthetic')</script>\n\n![tracker](https://example.invalid/pixel)\n\n[unsafe](javascript:alert(1))\n\n".$fence."php\nconst SAFE = 42;\n".$fence);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('code-token', $html);
        $this->assertStringContainsString('SAFE', $html);
    }

    public function test_reviewed_handoff_and_knowledge_entry_are_editable_and_exportable(): void
    {
        $project = Project::factory()->create();
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin)->post('/admin/workspace/records/handoffs', ['title' => 'Reviewed synthetic handoff', 'project_id' => $project->id, 'details' => ['objective' => 'Implement the adapter', 'completed' => ['Wrote a synthetic fixture'], 'remaining' => ['Review the integration'], 'next_steps' => ['Inspect the repository']]])->assertSessionHasNoErrors();
        $handoff = Handoff::firstOrFail();
        $this->assertStringContainsString('Wrote a synthetic fixture', $handoff->body);
        $this->assertStringContainsString('manually reviewed', $handoff->body);
        $this->assertStringContainsString('not native Codex session restoration', $handoff->body);
        $this->get('/admin/workspace/records/handoffs/'.$handoff->id)->assertOk();
        $this->get('/admin/workspace/records/handoffs/'.$handoff->id.'/export')->assertOk()->assertSee('Review the integration');
        $this->post('/admin/workspace/records/knowledge', ['title' => 'Synthetic note', 'project_id' => $project->id, 'category' => 'Laravel', 'details' => ['body' => 'Reviewed **Markdown** note', 'tags' => ['queues']], 'pinned' => true])->assertSessionHasNoErrors();
        $entry = KnowledgeEntry::firstOrFail();
        $this->get('/admin/workspace/records/knowledge/'.$entry->id)->assertOk();
        $this->assertStringNotContainsString('Reviewed', DB::table('workspace_knowledge_entries')->value('details'));
    }

    public function test_related_records_cannot_reference_another_project(): void
    {
        $project = Project::factory()->create();
        $other = Conversation::factory()->create();
        $this->actingAs(User::factory()->administrator()->create())->post('/admin/workspace/records/tasks', ['title' => 'Synthetic task', 'project_id' => $project->id, 'conversation_id' => $other->id, 'details' => [], 'status' => 'backlog', 'priority' => 'normal', 'position' => 0])->assertSessionHasErrors('conversation_id');
        $this->assertDatabaseCount('workspace_tasks', 0);
    }

    public function test_task_status_is_explicitly_updated_and_completion_date_is_cleared_when_reopened(): void
    {
        $task = Task::factory()->create();
        $this->actingAs(User::factory()->administrator()->create());
        $data = ['title' => $task->title, 'project_id' => $task->project_id, 'details' => $task->details, 'status' => 'completed', 'priority' => 'high', 'position' => 2];
        $this->put('/admin/workspace/records/tasks/'.$task->id, $data)->assertSessionHasNoErrors();
        $this->assertNotNull($task->fresh()->completed_at);
        $this->put('/admin/workspace/records/tasks/'.$task->id, [...$data, 'status' => 'blocked'])->assertSessionHasNoErrors();
        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_device_can_be_renamed_granted_rotated_and_revoked(): void
    {
        $admin = User::factory()->administrator()->create();
        $device = Device::factory()->create(['user_id' => $admin->id]);
        $project = Project::factory()->create();
        app(PairingService::class)->token($device, PairingService::ABILITIES);
        $this->actingAs($admin)->put('/admin/workspace/devices/'.$device->id, ['name' => 'Renamed test device', 'sync_enabled' => true, 'projects' => [['project_id' => $project->id, 'sync_enabled' => true, 'local_path' => 'C:\\Synthetic']]])->assertSessionHasNoErrors();
        $this->assertSame('Renamed test device', $device->fresh()->name);
        $this->assertDatabaseHas('workspace_project_devices', ['project_id' => $project->id, 'device_id' => $device->id, 'sync_enabled' => true]);
        $this->post('/admin/workspace/devices/'.$device->id.'/rotate')->assertSessionHas('workspace_pairing');
        $this->assertNotNull(DeviceToken::firstOrFail()->revoked_at);
        $this->post('/admin/workspace/devices/'.$device->id.'/revoke')->assertSessionHas('success');
        $this->assertFalse($device->fresh()->sync_enabled);
    }

    public function test_deleting_conversation_removes_bodies_and_prevents_automatic_reimport(): void
    {
        $conversation = Conversation::factory()->create();
        $message = Message::factory()->create(['conversation_id' => $conversation->id]);
        $this->actingAs(User::factory()->administrator()->create())->delete('/admin/workspace/conversations/'.$conversation->id)->assertRedirect('/admin/workspace/conversations');
        $this->assertModelMissing($message);
        $this->assertSoftDeleted($conversation);
        $this->assertSame('Deleted conversation', Conversation::withTrashed()->findOrFail($conversation->id)->title);
    }

    public function test_deleting_dev_project_cascades_private_records_but_preserves_portfolio(): void
    {
        $public = PortfolioProject::factory()->create();
        $project = Project::factory()->create(['portfolio_project_id' => $public->id]);
        $conversation = Conversation::factory()->create(['project_id' => $project->id]);
        $message = Message::factory()->create(['conversation_id' => $conversation->id]);
        $task = Task::factory()->create(['project_id' => $project->id]);
        $handoff = Handoff::factory()->create(['project_id' => $project->id]);
        $this->actingAs(User::factory()->administrator()->create())->delete('/admin/workspace/records/projects/'.$project->id)->assertRedirect('/admin/workspace/records/projects');
        foreach ([$project, $conversation, $message, $task, $handoff] as $model) {
            $this->assertModelMissing($model);
        }$this->assertModelExists($public);
    }

    public function test_retention_is_disabled_by_default_and_only_archives_when_enabled(): void
    {
        $conversation = Conversation::factory()->create(['synced_at' => now()->subDays(200)]);
        $this->artisan('workspace:archive-old')->assertSuccessful();
        $this->assertSame('active', $conversation->fresh()->status);
        Setting::factory()->create(['details' => ['retention_enabled' => true, 'retention_days' => 180]]);
        $this->artisan('workspace:archive-old', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame('active', $conversation->fresh()->status);
        $this->artisan('workspace:archive-old')->assertSuccessful();
        $this->assertSame('archived', $conversation->fresh()->status);
        $this->assertModelExists($conversation);
    }

    public function test_workspace_data_never_becomes_public_media_or_shared_inertia_props(): void
    {
        $conversation = Conversation::factory()->create(['title' => 'Private synthetic sentinel']);
        Message::factory()->create(['conversation_id' => $conversation->id, 'content' => 'Private synthetic message']);
        $this->get('/')->assertOk()->assertDontSee('Private synthetic')->assertInertia(fn (Assert $page) => $page->missing('conversations')->missing('workspace'));
        $this->get('/projects')->assertOk()->assertDontSee('Private synthetic');
        $this->get('/media/999999')->assertNotFound();
    }
}
