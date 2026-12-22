<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Workspace\Device;
use App\Models\Workspace\PairingCode;
use App\Models\Workspace\Project;
use App\Services\Workspace\PairingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Device::class);
        $devices = Device::latest()->paginate(20)->through(function ($device): array {
            $links = DB::table('workspace_project_devices')->where('device_id', $device->id)->get()->map(fn ($row) => ['project_id' => $row->project_id, 'sync_enabled' => (bool) $row->sync_enabled, 'local_path' => $row->local_path ? Crypt::decryptString($row->local_path) : '']);

            return [...$device->toArray(), 'projects' => $links, 'active_tokens' => $device->tokens()->whereNull('revoked_at')->where('expires_at', '>', now())->count()];
        });

        return Inertia::render('Admin/Workspace/Devices', ['devices' => $devices, 'projects' => Project::latest()->limit(500)->get(['id', 'name']), 'abilities' => PairingService::ABILITIES, 'pairingCode' => $request->session()->has('workspace_pairing') ? Crypt::decryptString($request->session()->get('workspace_pairing')) : null]);
    }

    public function pair(Request $request, PairingService $pairing): RedirectResponse
    {
        Gate::authorize('create', Device::class);
        $data = $request->validate(['abilities' => 'required|array|min:1', 'abilities.*' => ['required', Rule::in(PairingService::ABILITIES)]]);

        return back()->with('workspace_pairing', Crypt::encryptString($pairing->issue($request->user(), $data['abilities'])))->with('success', 'Pairing code issued. It expires in five minutes and can be used once.');
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        Gate::authorize('update', $device);
        $data = $request->validate(['name' => 'required|string|max:100', 'sync_enabled' => 'required|boolean', 'projects' => 'present|array|max:100', 'projects.*' => 'array:project_id,sync_enabled,local_path', 'projects.*.project_id' => 'required|integer|distinct|exists:workspace_projects,id', 'projects.*.sync_enabled' => 'required|boolean', 'projects.*.local_path' => 'nullable|string|max:1000']);
        DB::transaction(function () use ($device, $data): void {
            $device->update(['name' => $data['name'], 'sync_enabled' => $data['sync_enabled']]);
            DB::table('workspace_project_devices')->where('device_id', $device->id)->delete();
            foreach ($data['projects'] as $project) {
                DB::table('workspace_project_devices')->insert(['device_id' => $device->id, 'project_id' => $project['project_id'], 'sync_enabled' => $project['sync_enabled'], 'local_path' => ! empty($project['local_path']) ? Crypt::encryptString($project['local_path']) : null, 'created_at' => now(), 'updated_at' => now()]);
            }
            ActivityLog::record('Updated workspace device permissions', $device);
        });

        return back()->with('success', 'Device permissions saved.');
    }

    public function revoke(Device $device): RedirectResponse
    {
        Gate::authorize('update', $device);
        $device->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $device->update(['sync_enabled' => false]);
        ActivityLog::record('Revoked workspace device', $device);

        return back()->with('success', 'Device tokens revoked.');
    }

    public function rotate(Request $request, Device $device, PairingService $pairing): RedirectResponse
    {
        Gate::authorize('update', $device);
        $code = DB::transaction(function () use ($request, $device, $pairing): string {
            $abilities = $device->tokens()->latest('id')->first()?->abilities ?? ['projects:read'];
            $device->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            PairingCode::where('device_id', $device->id)->whereNull('used_at')->update(['used_at' => now()]);
            ActivityLog::record('Rotated workspace device credentials', $device);

            return $pairing->issue($request->user(), $abilities, $device);
        });

        return back()->with('workspace_pairing',Crypt::encryptString($code))->with('success','Old tokens revoked. Re-pair this device with the new five-minute code.');
    }
}
