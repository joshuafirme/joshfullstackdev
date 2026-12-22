<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Setting;
use App\Models\SkillCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PortfolioController extends Controller
{
    public function home(): Response
    {
        $settings = Setting::firstOrFail();

        return Inertia::render('Public/Home', [
            'projects' => Project::published()->select(Project::CARD_COLUMNS)->with('category', 'featuredImage', 'skills')->orderBy('display_order')->orderBy('id')->get(),
            'skillCategories' => SkillCategory::with('skills')->orderBy('display_order')->orderBy('id')->get(),
            'experiences' => Experience::orderBy('display_order')->orderBy('id')->get(),
            'educations' => Education::orderBy('display_order')->orderBy('id')->get(),
            'certifications' => Certification::with('image')->orderBy('display_order')->orderBy('id')->get(),
            'seo' => $this->seo($settings->seo_title, $settings->seo_description, route('home')),
            'contactStartedAt' => now()->timestamp,
        ]);
    }

    public function projects(Request $request): Response
    {
        $filters = $request->validate(['search' => 'nullable|string|max:200', 'category' => 'nullable|string|max:200']);
        $query = Project::published()->select(Project::CARD_COLUMNS)->with('category', 'featuredImage', 'skills')
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('short_description', 'like', "%{$search}%")->orWhere('client', 'like', "%{$search}%")))
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($q) => $q->where('slug', $slug)));

        return Inertia::render('Public/Projects', [
            'projects' => $query->orderBy('display_order')->orderBy('id')->paginate(9)->withQueryString(),
            'categories' => ProjectCategory::whereHas('projects', fn ($q) => $q->published())->orderBy('display_order')->get(['name', 'slug']),
            'filters' => $filters,
            'seo' => $this->seo('Projects — '.Setting::value('site_name'), 'Selected software engineering work across enterprise payments, transportation, SaaS and service platforms.', route('projects.index')),
        ]);
    }

    public function show(Project $project): Response
    {
        abort_unless($project->publication_status === 'published', 404);

        return $this->caseStudy($project);
    }

    public function preview(Project $project): Response
    {
        Gate::authorize('view', $project);

        return $this->caseStudy($project, true);
    }

    private function caseStudy(Project $project, bool $preview = false): Response
    {
        $project->load('category', 'featuredImage', 'skills', 'gallery');
        $publicProject = $project->toArray();
        foreach ($project->hidden_sections ?? [] as $section) {
            $publicProject[$section] = in_array($section, ['gallery', 'skills', 'features']) ? [] : null;
        }

        return Inertia::render('Public/Project', [
            'project' => $publicProject,
            'preview' => $preview,
            'related' => Project::published()->select(Project::CARD_COLUMNS)->whereKeyNot($project->id)->with('category', 'featuredImage', 'skills')->orderByRaw('CASE WHEN project_category_id = ? THEN 0 ELSE 1 END', [$project->project_category_id])->orderBy('display_order')->limit(2)->get(),
            'seo' => $this->seo($project->seo_title ?: $project->title.' — '.Setting::value('site_name'), $project->seo_description ?: $project->short_description, route('projects.show', $project->slug), $project->featuredImage?->url, $preview),
        ]);
    }

    private function seo(string $title, string $description, string $canonical, ?string $image = null, bool $noindex = false): array
    {
        $settings = Setting::first();

        return ['title' => $title, 'description' => $description, 'canonical' => $canonical, 'image' => $image ?: ($settings?->og_image_id ? route('media.show', $settings->og_image_id) : url('/og-default.png')), 'noindex' => $noindex];
    }

    public function sitemap(): \Illuminate\Http\Response
    {
        $projects = Project::published()->orderBy('id')->get(['slug', 'updated_at']);

        return response()->view('sitemap', ['projects' => $projects])->header('Content-Type', 'application/xml');
    }

    public function robots(): \Illuminate\Http\Response
    {
        return response("User-agent: *\nAllow: /\nDisallow: /admin\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
