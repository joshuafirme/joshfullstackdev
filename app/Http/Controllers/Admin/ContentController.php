<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContentRequest;
use App\Models\ActivityLog;
use App\Services\ContentRegistry;
use App\Services\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ContentController extends Controller
{
    public function index(Request $request, string $resource, ContentRegistry $registry): Response|RedirectResponse
    {
        $definition = $registry->get($resource);
        if ($definition['singleton'] ?? false) {
            return redirect()->route('admin.content.edit', [$resource, $definition['model']::firstOrFail()->id]);
        }
        $search = $request->validate(['search' => 'nullable|string|max:200'])['search'] ?? '';
        $records = $definition['model']::query()->when($search, fn ($q) => $q->where($definition['title'], 'like', "%{$search}%"))->orderBy('display_order')->orderBy('id')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Content/Index', ['resource' => $resource, 'definition' => $this->publicDefinition($definition), 'records' => $records, 'search' => $search]);
    }

    public function create(string $resource, ContentRegistry $registry): Response
    {
        $definition = $registry->get($resource);
        abort_if($definition['singleton'] ?? false, 404);

        return Inertia::render('Admin/Content/Edit', ['resource' => $resource, 'definition' => $this->publicDefinition($definition), 'record' => null, 'options' => $registry->options()]);
    }

    public function edit(string $resource, int $id, ContentRegistry $registry): Response
    {
        $definition = $registry->get($resource);

        return Inertia::render('Admin/Content/Edit', ['resource' => $resource, 'definition' => $this->publicDefinition($definition), 'record' => $definition['model']::findOrFail($id), 'options' => $registry->options()]);
    }

    public function store(ContentRequest $request, string $resource, ContentRegistry $registry, RichText $richText): RedirectResponse
    {
        $definition = $registry->get($resource);
        abort_if($definition['singleton'] ?? false, 403);
        $record = $definition['model']::create($this->clean($request->validated(), $definition, $richText));
        ActivityLog::record('Created content', $record);

        return redirect()->route('admin.content.edit', [$resource, $record->id])->with('success', 'Content created.');
    }

    public function update(ContentRequest $request, string $resource, int $id, ContentRegistry $registry, RichText $richText): RedirectResponse
    {
        $definition = $registry->get($resource);
        $record = $definition['model']::findOrFail($id);
        $record->update($this->clean($request->validated(), $definition, $richText));
        ActivityLog::record('Updated content', $record);

        return back()->with('success', 'Changes saved.');
    }

    public function destroy(string $resource, int $id, ContentRegistry $registry): RedirectResponse
    {
        $definition = $registry->get($resource);
        abort_if($definition['singleton'] ?? false, 403);
        $record = $definition['model']::findOrFail($id);
        if ($resource === 'skill-categories' && $record->skills()->exists()) {
            return back()->with('error', 'Move or delete the skills in this category first.');
        }
        DB::transaction(function () use ($record) {
            ActivityLog::record('Deleted content', $record);
            $record->delete();
        });

        return redirect()->route('admin.content.index', $resource)->with('success', 'Content deleted.');
    }

    private function clean(array $data, array $definition, RichText $richText): array
    {
        foreach ($definition['fields'] as $key => $field) {
            if ($field[1] === 'richtext' && array_key_exists($key, $data)) {
                $data[$key] = $richText->clean($data[$key]);
            }
        }

        return $data;
    }

    private function publicDefinition(array $definition): array
    {
        unset($definition['model']);
        $definition['fields'] = collect($definition['fields'])->map(fn ($field) => array_slice($field,0,2))->all();

        return $definition;
    }
}
