<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Handoff;
use App\Models\Workspace\Project;
use App\Models\Workspace\Setting;
use App\Models\Workspace\SyncRun;
use App\Models\Workspace\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Workspace/Overview', ['counts' => ['active_projects' => Project::where('status', 'active')->count(), 'conversations' => Conversation::count(), 'devices' => Device::where('sync_enabled', true)->count(), 'pending_tasks' => Task::where('status', '!=', 'completed')->count()], 'lastSync' => SyncRun::where('status', 'completed')->latest('completed_at')->value('completed_at'), 'recentRuns' => SyncRun::with('device:id,name')->latest()->limit(8)->get(), 'recentHandoffs' => Handoff::latest()->limit(5)->get(['id', 'title', 'project_id', 'created_at']), 'recentConversations' => Conversation::latest('synced_at')->limit(5)->get(['id', 'title', 'project_id', 'synced_at']), 'projects' => Project::withCount('conversations', 'tasks')->latest()->limit(8)->get()]);
    }

    public function logs(Request $request): Response
    {
        $filters = $request->validate(['status' => 'nullable|in:completed,failed', 'device_id' => 'nullable|integer']);
        $runs = SyncRun::with('device:id,name')->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->when($filters['device_id'] ?? null, fn ($q, $id) => $q->where('device_id', $id))->latest()->paginate(30)->withQueryString();

        return Inertia::render('Admin/Workspace/Logs', ['runs' => $runs, 'filters' => $filters, 'devices' => Device::all(['id', 'name'])]);
    }

    public function instructions(): Response
    {
        return Inertia::render('Admin/Workspace/Instructions');
    }

    public function settings(): Response
    {
        $settings = Setting::firstOrCreate(['id' => 1], ['details' => ['retention_enabled' => false, 'retention_days' => 180]]);

        return Inertia::render('Admin/Workspace/Settings', ['settings' => $settings->details]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate(['retention_enabled' => 'required|boolean', 'retention_days' => 'required|integer|min:7|max:3650']);
        Setting::updateOrCreate(['id' => 1], ['details' => $data]);

        return back()->with('success','Workspace archive settings saved.');
    }
}
