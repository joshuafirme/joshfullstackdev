<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\RecordRequest;
use App\Models\ActivityLog;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Handoff;
use App\Models\Workspace\Project;
use App\Services\Workspace\HandoffBuilder;
use App\Services\Workspace\Markdown;
use App\Services\Workspace\PrivacyFilter;
use App\Services\Workspace\Registry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class RecordsController extends Controller
{
    public function index(Request $request, string $resource, Registry $registry): Response
    {
        $definition = $registry->get($resource);
        Gate::authorize('viewAny', $definition['model']);
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'project_id' => 'nullable|integer', 'status' => 'nullable|string|max:40', 'category' => 'nullable|string|max:100', 'pinned' => 'nullable|boolean']);
        $query = $definition['model']::query();
        foreach (['project_id', 'status', 'category', 'pinned'] as $key) {
            if (isset($filters[$key]) && in_array($key, (new $definition['model'])->getFillable(), true)) {
                $query->where($key, $filters[$key]);
            }
        }
        $records = ($resource === 'tasks' ? $query->orderBy('position')->orderBy('id') : $query->latest('updated_at'))->limit(1000)->get();
        if (! empty($filters['search'])) {
            $records = $records->filter(fn ($row) => mb_stripos(json_encode($row->toArray()), $filters['search']) !== false)->values();
        }
        $page = max(1, $request->integer('page', 1));
        $records = new LengthAwarePaginator($records->slice(($page - 1) * 20, 20)->values(), $records->count(), 20, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return Inertia::render('Admin/Workspace/Records', ['resource' => $resource, 'definition' => $this->definition($definition), 'records' => $records, 'filters' => $filters, 'options' => $this->options(), 'searchLimit' => 1000]);
    }

    public function create(Request $request, string $resource, Registry $registry): Response
    {
        $definition = $registry->get($resource);
        Gate::authorize('create', $definition['model']);
        $prefill = [];
        if ($request->integer('project_id')) {
            $project = Project::findOrFail($request->integer('project_id'));
            $prefill['project_id'] = $project->id;
        }
        if ($request->integer('conversation_id')) {
            $conversation = Conversation::findOrFail($request->integer('conversation_id'));
            $prefill['project_id'] = $conversation->project_id;
            $prefill['conversation_id'] = $conversation->id;
            if ($resource === 'knowledge') {
                $prefill['title'] = $conversation->title;
                $prefill['details'] = ['body' => $conversation->messages()->orderBy('position')->limit(10)->get()->map(fn ($m) => $m->role.":\n".$m->content)->implode("\n\n")];
            }
            if ($resource === 'handoffs') {
                $prefill['details'] = ['conversation_ids' => [$conversation->id]];
            }
        }

        return Inertia::render('Admin/Workspace/Edit', ['resource' => $resource, 'definition' => $this->definition($definition), 'record' => null, 'prefill' => $prefill, 'options' => $this->options()]);
    }

    public function edit(string $resource, int $id, Registry $registry): Response
    {
        $definition = $registry->get($resource);
        $record = $definition['model']::findOrFail($id);
        Gate::authorize('update', $record);

        return Inertia::render('Admin/Workspace/Edit', ['resource' => $resource, 'definition' => $this->definition($definition), 'record' => $record, 'options' => $this->options()]);
    }

    public function show(string $resource, int $id, Registry $registry, Markdown $markdown): Response
    {
        $definition = $registry->get($resource);
        $record = $definition['model']::findOrFail($id);
        Gate::authorize('view', $record);
        $context = [];
        if ($resource === 'projects') {
            $context = ['conversations' => $record->conversations()->withCount('messages')->latest('synced_at')->limit(12)->get(), 'tasks' => $record->tasks()->orderBy('position')->limit(100)->get(), 'handoffs' => $record->handoffs()->latest()->limit(10)->get(), 'devices' => DB::table('workspace_project_devices')->where('project_id', $id)->pluck('device_id')->map(fn ($deviceId) => Device::find($deviceId)?->only('id', 'name'))];
        }
        $body = $resource === 'handoffs' ? $record->body : ($record->details['body'] ?? $record->details['notes'] ?? $record->details['description'] ?? '');

        return Inertia::render('Admin/Workspace/Show', ['resource' => $resource, 'definition' => $this->definition($definition), 'record' => $record, 'context' => $context, 'bodyHtml' => $markdown->render($body)]);
    }

    public function store(RecordRequest $request, string $resource, Registry $registry, HandoffBuilder $builder): RedirectResponse
    {
        $definition = $registry->get($resource);
        Gate::authorize('create', $definition['model']);
        $record = $definition['model']::create($this->prepare($request->validated(), $resource, $builder));
        ActivityLog::record('Created private workspace record', $record);

        return redirect()->route('workspace.records.show', [$resource, $record->id])->with('success', 'Private record created.');
    }

    public function update(RecordRequest $request, string $resource, int $id, Registry $registry, HandoffBuilder $builder): RedirectResponse
    {
        $definition = $registry->get($resource);
        $record = $definition['model']::findOrFail($id);
        Gate::authorize('update', $record);
        $record->update($this->prepare($request->validated(), $resource, $builder));
        ActivityLog::record('Updated private workspace record', $record);

        return back()->with('success', 'Private changes saved.');
    }

    public function destroy(string $resource, int $id, Registry $registry): RedirectResponse
    {
        $definition = $registry->get($resource);
        $record = $definition['model']::findOrFail($id);
        Gate::authorize('delete', $record);
        if ($record instanceof Project && $record->contracts()->exists()) {
            throw ValidationException::withMessages(['record' => 'This project has a financial ledger. Archive it instead of deleting its contracts and receipts.']);
        }
        DB::transaction(function () use ($record): void {
            ActivityLog::record('Deleted private workspace record', $record);
            $record->delete();
        });

        return redirect()->route('workspace.records.index', $resource)->with('success', 'Private record deleted.');
    }

    public function export(string $resource, int $id, Registry $registry): HttpResponse
    {
        abort_unless($resource === 'handoffs', 404);
        $handoff = Handoff::findOrFail($id);
        Gate::authorize('view', $handoff);

        return response($handoff->body, 200, ['Content-Type' => 'text/markdown; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="handoff-'.$handoff->id.'.md"']);
    }

    private function prepare(array $data, string $resource, HandoffBuilder $builder): array
    {
        $data['details'] ??= [];
        if ($resource === 'projects') {
            $data['details']['repository_url'] = app(PrivacyFilter::class)->repository($data['details']['repository_url'] ?? null);
        }
        if ($resource === 'tasks') {
            $data['completed_at'] = ($data['status'] === 'completed') ? now() : null;
        }
        if ($resource === 'handoffs') {
            $data['body'] = $builder->build(Project::findOrFail($data['project_id']), $data['title'], $data['details']);
        }

        return $data;
    }

    private function definition(array $definition): array
    {
        unset($definition['model']);
        $definition['fields'] = collect($definition['fields'])->map(fn ($f) => [$f[0], $f[1], $f[3] ?? []])->all();

        return $definition;
    }

    private function options(): array
    {
        return ['projects' => Project::latest('id')->limit(500)->get(['id', 'name']), 'portfolio' => \App\Models\Project::orderBy('title')->get(['id', 'title']), 'conversations' => Conversation::latest('id')->limit(500)->get(['id', 'title', 'project_id']), 'handoffs' => Handoff::latest('id')->limit(500)->get(['id', 'title', 'project_id'])];
    }
}
