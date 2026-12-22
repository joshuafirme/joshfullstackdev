<?php

namespace App\Services\Workspace;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Message;
use App\Models\Workspace\Project;
use App\Models\Workspace\SyncCheckpoint;
use App\Models\Workspace\SyncRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SyncService
{
    public function allowedProject(Device $device, int $id): Project
    {
        $project = Project::findOrFail($id);
        abort_unless($project->sync_enabled && ($project->details['storage_authorized'] ?? false) && DB::table('workspace_project_devices')->where('project_id', $id)->where('device_id', $device->id)->where('sync_enabled', true)->exists(), 403, 'Synchronization is not authorized for this project and device.');

        return $project;
    }

    public function sync(Device $device, array $data): array
    {
        $this->allowedProject($device, $data['project_id']);
        $hash = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), (string) config('app.key'));

        return DB::transaction(function () use ($device, $data, $hash): array {
            $project = Project::whereKey($data['project_id'])->lockForUpdate()->firstOrFail();
            $this->allowedProject($device, $project->id);
            $run = SyncRun::where('device_id', $device->id)->where('request_id', $data['request_id'])->first();
            if ($run) {
                abort_unless(hash_equals($run->getRawOriginal('payload_hash'), $hash) && $run->status === 'completed', 409, 'Idempotency key was already used with different content.');

                return ['run_id' => $run->id, 'conversations' => $run->conversation_count, 'messages' => $run->message_count, 'replayed' => true];
            }
            $filter = app(PrivacyFilter::class);
            $terms = $project->details['redaction_terms'] ?? [];
            $count = 0;
            foreach ($data['conversations'] as $item) {
                $sourceKey = hash('sha256', $item['thread_id']);
                $conversation = Conversation::withTrashed()->where('project_id', $project->id)->where('source_key', $sourceKey)->first();
                abort_if($conversation?->trashed(), 409, 'This conversation was deleted by the administrator.');
                if (! $conversation) {
                    $conversation = Conversation::create(['project_id' => $project->id, 'device_id' => $device->id, 'source_key' => $sourceKey, 'source_thread_id' => $item['thread_id'], 'title' => $filter->clean($item['title'], $terms), 'source_created_at' => $item['created_at'] ?? null, 'source_updated_at' => $item['updated_at'], 'synced_at' => now(), 'tags' => []]);
                }
                foreach ($item['messages'] as $incoming) {
                    $key = hash('sha256', json_encode([$incoming['turn_id'], $incoming['item_id'], $incoming['role']], JSON_THROW_ON_ERROR));
                    $message = Message::where('conversation_id', $conversation->id)->where('source_key', $key)->first();
                    $content = $filter->clean($incoming['content'], $terms);
                    $contentHash = hash_hmac('sha256', $content, (string) config('app.key'));
                    if ($message && ($message->source_updated_at->gt(Carbon::parse($incoming['updated_at'])) || hash_equals($message->getRawOriginal('content_hash'), $contentHash))) {
                        continue;
                    }
                    $attributes = ['turn_id' => $incoming['turn_id'], 'item_id' => $incoming['item_id'], 'role' => $incoming['role'], 'content' => $content, 'content_hash' => $contentHash, 'position' => $incoming['position'], 'source_updated_at' => $incoming['updated_at']];
                    if ($message) {
                        $message->update($attributes);
                    } else {
                        Message::create([...$attributes, 'conversation_id' => $conversation->id, 'source_key' => $key]);
                    }
                    $count++;
                }
                $conversation->update(['synced_at' => now(), 'source_updated_at' => $conversation->source_updated_at->max(Carbon::parse($item['updated_at']))]);
                SyncCheckpoint::updateOrCreate(['device_id' => $device->id, 'conversation_id' => $conversation->id], ['content_hash' => hash_hmac('sha256', json_encode($item, JSON_THROW_ON_ERROR), (string) config('app.key')), 'last_synced_at' => now()]);
            }
            if (! empty($data['git_context'])) {
                $git = $data['git_context'];
                $git['repository'] = $filter->repository($git['repository'] ?? null);
                foreach (['branch', 'commit_message'] as $key) {
                    if (isset($git[$key])) {
                        $git[$key] = $filter->clean($git[$key], $terms);
                    }
                }
                $project->update(['details' => [...$project->details, 'git_context' => $git]]);
            }
            $run = SyncRun::create(['device_id' => $device->id, 'project_id' => $project->id, 'request_id' => $data['request_id'], 'payload_hash' => $hash, 'status' => 'completed', 'conversation_count' => count($data['conversations']), 'message_count' => $count, 'completed_at' => now()]);
            $device->update(['last_seen_at' => now(), 'last_synced_at' => now()]);

            return ['run_id' => $run->id, 'conversations' => $run->conversation_count, 'messages' => $count, 'replayed' => false];
        }, 3);
    }
}
