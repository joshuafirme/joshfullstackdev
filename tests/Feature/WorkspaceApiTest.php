<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\DeviceToken;
use App\Models\Workspace\Message;
use App\Models\Workspace\PairingCode;
use App\Models\Workspace\Project;
use App\Services\Workspace\PairingService;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkspaceApiTest extends TestCase
{
    private function device(array $abilities = ['projects:read', 'sync:write', 'handoffs:write']): array
    {
        $device = Device::factory()->create();
        $token = app(PairingService::class)->token($device, $abilities);
        $this->withToken($token);

        return [$device, $token];
    }

    private function project(Device $device): Project
    {
        $project = Project::factory()->create(['sync_enabled' => true, 'details' => ['storage_authorized' => true, 'redaction_terms' => ['Synthetic Customer']]]);
        DB::table('workspace_project_devices')->insert(['project_id' => $project->id, 'device_id' => $device->id, 'sync_enabled' => true]);

        return $project;
    }

    private function payload(Project $project): array
    {
        return ['request_id' => (string) Str::uuid(), 'project_id' => $project->id, 'conversations' => [['thread_id' => 'synthetic-thread-1', 'title' => 'Synthetic integration discussion', 'updated_at' => '2026-12-01T10:00:00Z', 'messages' => [['turn_id' => 'turn-1', 'item_id' => 'item-1', 'role' => 'assistant', 'content' => 'Use an asynchronous job.', 'position' => 0, 'updated_at' => '2026-12-01T10:00:00Z']]]]];
    }

    public function test_pairing_code_is_hashed_single_use_and_tokens_are_hashed(): void
    {
        $user = User::factory()->administrator()->create();
        $code = app(PairingService::class)->issue($user, PairingService::ABILITIES);
        $this->assertDatabaseMissing('workspace_pairing_codes', ['code_hash' => $code]);
        $body = ['pairing_code' => $code, 'name' => 'Desktop', 'os' => 'Windows', 'connector_version' => '1.0.0', 'codex_version' => '0.146.1'];
        $response = $this->postJson('/api/workspace/v1/devices/register', $body)->assertOk();
        $token = $response->json('data.token');
        $this->assertDatabaseHas('workspace_device_tokens', ['token_hash' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('workspace_device_tokens', ['token_hash' => $token]);
        $this->postJson('/api/workspace/v1/devices/register', $body)->assertConflict();
        $this->withToken($token)->getJson('/api/workspace/v1/devices/status')->assertOk()->assertJsonMissingPath('data.tokens');
    }

    public function test_expired_pairing_and_invalid_token_are_rejected_with_private_headers(): void
    {
        $code = app(PairingService::class)->issue(User::factory()->administrator()->create(), PairingService::ABILITIES);
        PairingCode::query()->update(['expires_at' => now()->subMinute()]);
        $this->postJson('/api/workspace/v1/devices/register', ['pairing_code' => $code, 'name' => 'Laptop', 'os' => 'Windows', 'connector_version' => '1.0.0', 'codex_version' => '0.146.1'])->assertConflict();
        $this->getJson('/api/workspace/v1/devices/status')->assertUnauthorized()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_token_revocation_expiration_and_disabled_device_are_enforced(): void
    {
        [$device,$token] = $this->device();
        $this->getJson('/api/workspace/v1/devices/status')->assertOk();
        DeviceToken::query()->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/workspace/v1/devices/status')->assertUnauthorized();
        DeviceToken::query()->update(['expires_at' => now()->addDay(), 'revoked_at' => now()]);
        $this->getJson('/api/workspace/v1/devices/status')->assertUnauthorized();
        DeviceToken::query()->update(['revoked_at' => null]);
        $device->update(['sync_enabled' => false]);
        $this->getJson('/api/workspace/v1/devices/status')->assertUnauthorized();
    }

    public function test_device_token_cannot_use_browser_admin_routes_or_ungranted_endpoints(): void
    {
        [$device] = $this->device(['projects:read']);
        $project = $this->project($device);
        $this->get('/admin/workspace')->assertRedirect('/admin/login');
        $this->postJson('/api/workspace/v1/conversations/sync', $this->payload($project))->assertForbidden();
        $this->assertDatabaseCount('workspace_messages', 0);
    }

    public function test_only_assigned_enabled_projects_are_listed_and_synced(): void
    {
        [$device] = $this->device();
        $allowed = $this->project($device);
        $other = Project::factory()->create(['sync_enabled' => true, 'details' => ['storage_authorized' => true]]);
        $this->getJson('/api/workspace/v1/projects')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $allowed->id);
        $this->postJson('/api/workspace/v1/conversations/sync', $this->payload($other))->assertForbidden();
        $allowed->update(['sync_enabled' => false]);
        $this->postJson('/api/workspace/v1/conversations/sync', $this->payload($allowed))->assertForbidden();
        $this->assertDatabaseCount('workspace_conversations', 0);
    }

    public function test_sync_is_encrypted_filtered_deduplicated_and_retry_safe(): void
    {
        [$device] = $this->device();
        $project = $this->project($device);
        $payload = $this->payload($project);
        $payload['conversations'][0]['messages'][0]['content'] = "Synthetic Customer\nAPI_TOKEN=synthetic-secret-value\ncontact@example.invalid\n4111 1111 1111 1111\nSafe engineering decision.";
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertOk()->assertJsonPath('data.messages', 1)->assertJsonPath('data.replayed', false);
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->assertDatabaseCount('workspace_messages', 1);
        $this->assertDatabaseCount('workspace_sync_runs', 1);
        $message = Message::firstOrFail();
        $this->assertStringContainsString('Safe engineering decision.', $message->content);
        foreach (['Synthetic Customer', 'synthetic-secret-value', 'contact@example.invalid', '4111'] as $secret) {
            $this->assertStringNotContainsString($secret, $message->content);
        }
        $this->assertStringNotContainsString('Safe engineering decision.', DB::table('workspace_messages')->value('content'));
        $this->assertDatabaseHas('workspace_sync_checkpoints', ['device_id' => $device->id, 'conversation_id' => $message->conversation_id]);
        $payload['conversations'][0]['title'] = 'Different retry';
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertConflict();
        $this->assertDatabaseCount('workspace_messages', 1);
    }

    public function test_incremental_updates_preserve_stable_ids_and_ignore_older_messages(): void
    {
        [$device] = $this->device();
        $project = $this->project($device);
        $payload = $this->payload($project);
        $this->postJson('/api/workspace/v1/conversations/sync', $payload)->assertOk();
        $id = Message::firstOrFail()->id;
        $payload['request_id'] = (string) Str::uuid();
        $payload['conversations'][0]['updated_at'] = '2026-12-02T10:00:00Z';
        $payload['conversations'][0]['messages'][0]['updated_at'] = '2026-12-02T10:00:00Z';
        $payload['conversations'][0]['messages'][0]['content'] = 'Reviewed updated engineering decision.';
        $this->postJson('/api/workspace/v1/conversations/sync', $payload)->assertOk();
        $this->assertDatabaseCount('workspace_messages', 1);
        $this->assertSame($id, Message::firstOrFail()->id);
        $this->assertSame('Reviewed updated engineering decision.', Message::firstOrFail()->content);
        $payload['request_id'] = (string) Str::uuid();
        $payload['conversations'][0]['messages'][0]['content'] = 'Stale edit';
        $payload['conversations'][0]['messages'][0]['updated_at'] = '2026-12-01T10:00:00Z';
        $this->postJson('/api/workspace/v1/conversations/sync', $payload)->assertOk()->assertJsonPath('data.messages', 0);
        $this->assertSame('Reviewed updated engineering decision.', Message::firstOrFail()->content);
    }

    public function test_interrupted_batch_rolls_back_and_can_retry_without_duplicates(): void
    {
        [$device] = $this->device();
        $project = $this->project($device);
        $payload = $this->payload($project);
        $deleted = Conversation::factory()->create(['project_id' => $project->id, 'source_key' => hash('sha256', 'deleted-source')]);
        $deleted->delete();
        $payload['conversations'][] = [...$payload['conversations'][0], 'thread_id' => 'deleted-source'];
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertConflict();
        $this->assertDatabaseCount('workspace_messages', 0);
        array_pop($payload['conversations']);
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertOk();
        $this->assertDatabaseCount('workspace_messages', 1);
        $this->postJson('/api/workspace/v1/conversations/batch', $payload)->assertOk()->assertJsonPath('data.replayed', true);
    }

    public function test_message_roles_unknown_tool_fields_and_oversized_payloads_are_rejected(): void
    {
        [$device] = $this->device();
        $payload = $this->payload($this->project($device));
        $payload['conversations'][0]['messages'][0]['role'] = 'tool';
        $this->postJson('/api/workspace/v1/conversations/sync', $payload)->assertUnprocessable()->assertJsonValidationErrors('conversations.0.messages.0.role');
        $payload['conversations'][0]['messages'][0]['role'] = 'assistant';
        $payload['conversations'][0]['messages'][0]['tool_output'] = 'forbidden';
        $this->postJson('/api/workspace/v1/conversations/sync', $payload)->assertUnprocessable();
        $this->postJson('/api/workspace/v1/conversations/sync', ['padding' => str_repeat('a', 1048577)])->assertStatus(413);
        $this->assertDatabaseCount('workspace_messages', 0);
    }

    public function test_production_requires_tls_and_only_honors_a_trusted_proxy(): void
    {
        $this->app->instance('env', 'production');
        TrustProxies::at(['10.42.0.8']);
        try {
            $this->withServerVariables(['REMOTE_ADDR' => '10.42.0.8'])
                ->withHeader('X-Forwarded-Proto', 'https')
                ->postJson('http://localhost/api/workspace/v1/devices/register', [])
                ->assertUnprocessable()->assertHeader('Cache-Control', 'no-store, private');
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.50'])
                ->postJson('http://localhost/api/workspace/v1/devices/register', [])
                ->assertStatus(426);
            $this->withoutHeader('X-Forwarded-Proto')
                ->postJson('http://localhost/api/workspace/v1/devices/register', [])
                ->assertStatus(426);
            $this->postJson('https://localhost/api/workspace/v1/devices/register', [])
                ->assertUnprocessable();
        } finally {
            TrustProxies::at([]);
            Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_PROTO);
        }
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/workspace/v1/devices/register', [])->assertUnprocessable();
        }
        $this->postJson('/api/workspace/v1/devices/register', [])->assertTooManyRequests();
    }

    public function test_heartbeat_only_updates_the_authenticated_device_and_assigned_paths(): void
    {
        [$device] = $this->device();
        $project = $this->project($device);
        $other = Device::factory()->create();
        $this->postJson('/api/workspace/v1/devices/heartbeat', ['connector_version' => '1.0.1', 'project_paths' => [['project_id' => $project->id, 'local_path' => 'C:\\Synthetic\\Project']]])->assertOk();
        $this->assertSame('1.0.1', $device->fresh()->connector_version);
        $this->assertSame('1.0.0', $other->fresh()->connector_version);
        $this->assertNotSame('C:\\Synthetic\\Project', DB::table('workspace_project_devices')->value('local_path'));
    }

    public function test_device_handoff_is_reviewed_retry_safe_and_scoped(): void
    {
        [$device] = $this->device();
        $project = $this->project($device);
        $payload = ['request_id' => (string) Str::uuid(), 'project_id' => $project->id, 'title' => 'Reviewed handoff', 'details' => ['objective' => 'Finish the synthetic integration', 'completed' => ['Validated the synthetic schema'], 'remaining' => ['Write the adapter']]];
        $this->postJson('/api/workspace/v1/handoffs', $payload)->assertOk()->assertJsonPath('data.details.remaining.0', 'Write the adapter');
        $this->postJson('/api/workspace/v1/handoffs', $payload)->assertOk();
        $this->assertDatabaseCount('workspace_handoffs', 1);
        $payload['title'] = 'Conflicting request';
        $this->postJson('/api/workspace/v1/handoffs', $payload)->assertConflict();
    }
}
