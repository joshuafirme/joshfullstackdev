<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\ApiHandoffRequest;
use App\Http\Requests\Workspace\HeartbeatRequest;
use App\Http\Requests\Workspace\RegisterDeviceRequest;
use App\Http\Requests\Workspace\SyncRequest;
use App\Http\Resources\WorkspaceProjectResource;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Handoff;
use App\Models\Workspace\Project;
use App\Models\Workspace\SyncRun;
use App\Services\Workspace\HandoffBuilder;
use App\Services\Workspace\PairingService;
use App\Services\Workspace\PrivacyFilter;
use App\Services\Workspace\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ApiController extends Controller
{
    public function register(RegisterDeviceRequest $request, PairingService $pairing): JsonResponse
    {
        return response()->json(['data' => $pairing->register($request->validated())]);
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->attributes->get('workspace_device')]);
    }

    public function heartbeat(HeartbeatRequest $request): JsonResponse
    {
        $device = $request->attributes->get('workspace_device');
        $data = $request->validated();
        foreach ($data['project_paths'] ?? [] as $mapping) {
            DB::table('workspace_project_devices')->where('device_id', $device->id)->where('project_id', $mapping['project_id'])->update(['local_path' => Crypt::encryptString($mapping['local_path']), 'updated_at' => now()]);
        }
        unset($data['project_paths']);
        $device->update([...$data, 'last_seen_at' => now()]);

        return response()->json(['data' => ['device_id' => $device->id, 'last_seen_at' => $device->last_seen_at]]);
    }

    public function projects(Request $request): AnonymousResourceCollection
    {
        $device = $request->attributes->get('workspace_device');
        $ids = DB::table('workspace_project_devices')->where('device_id', $device->id)->where('sync_enabled', true)->pluck('project_id');

        return WorkspaceProjectResource::collection(Project::whereIn('id', $ids)->where('sync_enabled', true)->orderBy('id')->paginate(50));
    }

    public function disconnect(Request $request): JsonResponse
    {
        $request->attributes->get('workspace_token')->update(['revoked_at' => now()]);

        return response()->json(['data' => ['disconnected' => true]]);
    }

    public function sync(SyncRequest $request, SyncService $sync): JsonResponse
    {
        try {
            return response()->json(['data' => $sync->sync($request->attributes->get('workspace_device'), $request->validated())]);
        } catch (Throwable $exception) {
            SyncRun::create(['device_id' => $request->attributes->get('workspace_device')->id, 'request_id' => (string) Str::uuid(), 'payload_hash' => str_repeat('0', 64), 'status' => 'failed', 'failure_code' => 'sync_rejected']);
            throw $exception;
        }
    }

    public function handoff(ApiHandoffRequest $request, SyncService $sync, HandoffBuilder $builder): JsonResponse
    {
        $data = $request->validated();
        $device = $request->attributes->get('workspace_device');
        $project = $sync->allowedProject($device, $data['project_id']);
        $hash = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), (string) config('app.key'));
        $handoff = DB::transaction(function () use ($data, $device, $project, $hash, $builder): Handoff {
            Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
            $record = Handoff::where('device_id', $device->id)->where('request_id', $data['request_id'])->first();
            if ($record) {
                abort_unless(hash_equals($record->getRawOriginal('payload_hash'), $hash), 409, 'Idempotency key conflict.');

                return $record;
            }
            $terms = $project->details['redaction_terms'] ?? [];
            $filter = app(PrivacyFilter::class);
            $clean = function (mixed $value) use (&$clean, $filter, $terms): mixed {
                return is_array($value) ? array_map($clean, $value) : (is_string($value) ? $filter->clean($value, $terms) : $value);
            };
            $details = $clean($data['details']);
            $ids = $details['conversation_ids'] ?? [];
            abort_if(Conversation::whereIn('id', $ids)->where('project_id', $project->id)->count() !== count(array_unique($ids)), 422, 'Conversation references must belong to this project.');

            return Handoff::create(['project_id' => $project->id, 'device_id' => $device->id, 'request_id' => $data['request_id'], 'payload_hash' => $hash, 'title' => $filter->clean($data['title'], $terms), 'details' => $details, 'body' => $builder->build($project, $filter->clean($data['title'], $terms), $details)]);
        }, 3);

        return response()->json(['data' => $handoff]);
    }
}
