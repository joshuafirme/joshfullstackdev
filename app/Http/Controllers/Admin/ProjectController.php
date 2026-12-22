<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectRequest;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Services\ContentRegistry;
use App\Services\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Project::class);
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'status' => 'nullable|in:draft,published,trash', 'category' => 'nullable|integer', 'sort' => 'nullable|in:order,updated,title']);
        $filters['sort'] ??= 'order';
        $query = Project::with('category', 'featuredImage');
        if (($filters['status'] ?? '') === 'trash') {
            $query->onlyTrashed();
        } elseif ($filters['status'] ?? null) {
            $query->where('publication_status', $filters['status']);
        }
        $query->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('client', 'like', "%{$search}%")));
        $query->when($filters['category'] ?? null, fn ($q, $id) => $q->where('project_category_id', $id));
        match ($filters['sort'] ?? 'order') {
            'updated' => $query->orderByDesc('updated_at'),
            'title' => $query->orderBy('title'),
            default => $query->orderBy('display_order')
        };

        return Inertia::render('Admin/Projects/Index', ['projects' => $query->orderBy('id')->paginate(20)->withQueryString(), 'filters' => $filters, 'categories' => ProjectCategory::orderBy('display_order')->get(['id', 'name'])]);
    }

    public function create(ContentRegistry $registry): Response
    {
        Gate::authorize('create', Project::class);

        return Inertia::render('Admin/Projects/Edit', ['project' => null, 'options' => $registry->options()]);
    }

    public function edit(Project $project, ContentRegistry $registry): Response
    {
        Gate::authorize('update', $project);

        return Inertia::render('Admin/Projects/Edit', ['project' => $project->load('skills', 'gallery', 'featuredImage'), 'options' => $registry->options()]);
    }

    public function store(ProjectRequest $request, RichText $richText): RedirectResponse
    {
        $project = $this->save(new Project, $request->validated(), $richText);

        return redirect()->route('admin.projects.edit', $project)->with('success', 'Project created.');
    }

    public function update(ProjectRequest $request, Project $project, RichText $richText): RedirectResponse
    {
        $this->save($project, $request->validated(), $richText);

        return back()->with('success', 'Project saved.');
    }

    private function save(Project $project, array $data, RichText $richText): Project
    {
        return DB::transaction(function () use ($project, $data, $richText) {
            $skillIds = $data['skill_ids'] ?? [];
            $galleryIds = $data['gallery_ids'] ?? [];
            unset($data['skill_ids'],$data['gallery_ids']);
            foreach (['overview', 'business_problem', 'solution', 'role', 'architecture', 'challenges', 'results'] as $key) {
                if (array_key_exists($key, $data)) {
                    $data[$key] = $richText->clean($data[$key]);
                }
            }
            $project->fill($data)->save();
            $project->skills()->sync($skillIds);
            $project->gallery()->sync(collect($galleryIds)->mapWithKeys(fn ($id, $order) => [$id => ['display_order' => $order]])->all());
            ActivityLog::record('Saved project', $project);

            return $project;
        });
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $project->delete();
        ActivityLog::record('Moved project to trash', $project);

        return redirect()->route('admin.projects.index')->with('success', 'Project moved to trash.');
    }

    public function restore(int $id): RedirectResponse
    {
        $project = Project::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $project);
        $project->restore();
        ActivityLog::record('Restored project', $project);

        return back()->with('success', 'Project restored.');
    }

    public function publish(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $data = $request->validate(['publication_status' => 'required|in:draft,published']);
        $project->update($data);
        ActivityLog::record('Changed project publication', $project);

        return back()->with('success', 'Publication updated.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        Gate::authorize('viewAny', Project::class);
        $data = $request->validate(['ids' => 'required|array|max:1000', 'ids.*' => 'required|integer|distinct|exists:projects,id', 'offset' => 'sometimes|integer|min:0|max:100000']);
        DB::transaction(function () use ($data) {
            foreach ($data['ids'] as $order => $id) {
                Project::whereKey($id)->update(['display_order' => $order + ($data['offset'] ?? 0)]);
            }
        });

        return back()->with('success', 'Project order saved.');
    }
}
