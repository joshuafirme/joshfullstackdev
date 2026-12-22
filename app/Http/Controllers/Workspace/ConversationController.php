<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Message;
use App\Models\Workspace\Project;
use App\Models\Workspace\SyncCheckpoint;
use App\Services\Workspace\Markdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ConversationController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Conversation::class);
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'project_id' => 'nullable|integer', 'device_id' => 'nullable|integer', 'status' => 'nullable|in:active,archived', 'tag' => 'nullable|string|max:100', 'from' => 'nullable|date', 'to' => 'nullable|date', 'pinned' => 'nullable|boolean']);
        $query = Conversation::with(['project:id,name', 'device:id,name'])->withCount('messages');
        foreach (['project_id', 'device_id', 'status', 'pinned'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['from'])) {
            $query->whereDate('source_updated_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('source_updated_at', '<=', $filters['to']);
        }
        $rows = $query->orderByDesc('pinned')->latest('synced_at')->limit(500)->get();
        if (! empty($filters['tag'])) {
            $rows = $rows->filter(fn ($r) => in_array($filters['tag'], $r->tags ?? [], true));
        }
        if (! empty($filters['search'])) {
            $term = $filters['search'];
            $matching = Message::whereIn('conversation_id', $rows->pluck('id'))->latest('id')->limit(3000)->get(['conversation_id', 'content'])->filter(fn ($m) => mb_stripos($m->content, $term) !== false)->pluck('conversation_id')->all();
            $rows = $rows->filter(fn ($r) => mb_stripos($r->title, $term) !== false || in_array($r->id, $matching, true));
        }
        $page = max(1, $request->integer('page', 1));
        $rows = $rows->values();
        $records = new LengthAwarePaginator($rows->slice(($page - 1) * 20, 20)->values(), $rows->count(), 20, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return Inertia::render('Admin/Workspace/Conversations', ['records' => $records, 'filters' => $filters, 'projects' => Project::latest()->limit(500)->get(['id', 'name']), 'devices' => Device::all(['id', 'name'])]);
    }

    public function show(Conversation $conversation, Markdown $markdown): Response
    {
        Gate::authorize('view', $conversation);
        $conversation->load('project', 'device');
        $messages = $conversation->messages()->orderBy('position')->orderBy('id')->paginate(50)->through(fn ($m) => [...$m->toArray(), 'html' => $markdown->render($m->content)]);

        return Inertia::render('Admin/Workspace/Conversation', ['conversation' => $conversation, 'messages' => $messages]);
    }

    public function update(Request $request, Conversation $conversation): RedirectResponse
    {
        Gate::authorize('update', $conversation);
        $conversation->update($request->validate(['title' => 'required|string|max:255', 'status' => 'required|in:active,archived', 'pinned' => 'required|boolean', 'tags' => 'nullable|array|max:30', 'tags.*' => 'string|max:100']));
        ActivityLog::record('Updated private conversation metadata', $conversation);

        return back()->with('success', 'Conversation updated.');
    }

    public function destroy(Conversation $conversation): RedirectResponse
    {
        Gate::authorize('delete', $conversation);
        DB::transaction(function () use ($conversation): void {
            $conversation->messages()->delete();
            SyncCheckpoint::where('conversation_id', $conversation->id)->delete();
            $conversation->update(['title' => 'Deleted conversation', 'source_thread_id' => 'Deleted', 'tags' => []]);
            $conversation->delete();
            ActivityLog::record('Deleted private conversation', $conversation);
        });

        return redirect()->route('workspace.conversations.index')->with('success', 'Conversation content deleted. A source tombstone prevents automatic re-import.');
    }

    public function export(Request $request, Conversation $conversation): HttpResponse
    {
        Gate::authorize('view', $conversation);
        $format = $request->validate(['format' => 'nullable|in:json,markdown'])['format'] ?? 'markdown';
        $messages = $conversation->messages()->orderBy('position')->orderBy('id')->get();
        if ($format === 'json') {
            return response()->json(['thread_id' => $conversation->source_thread_id, 'title' => $conversation->title, 'created_at' => $conversation->source_created_at, 'updated_at' => $conversation->source_updated_at, 'messages' => $messages->map(fn ($m) => ['role' => $m->role, 'content' => $m->content, 'turn_id' => $m->turn_id, 'item_id' => $m->item_id, 'position' => $m->position, 'updated_at' => $m->source_updated_at])])->header('Content-Disposition', 'attachment; filename="conversation-'.$conversation->id.'.json"');
        }
        $text = '# '.$conversation->title."\n\n".$messages->map(fn ($m) => '## '.$m->role."\n\n".$m->content)->implode("\n\n");

        return response($text,200,['Content-Type' => 'text/markdown; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="conversation-'.$conversation->id.'.md"']);
    }
}
