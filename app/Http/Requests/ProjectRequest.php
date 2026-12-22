<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project ? $this->user()->can('update', $project) : $this->user()->can('create', Project::class);
    }

    public function rules(): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:200', Rule::unique('projects')->ignore($this->route('project'))],
            'client' => ['nullable', 'string', 'max:255'],
            'short_description' => ['required', 'string', 'max:1500'],
            'features' => ['nullable', 'array', 'max:40'],
            'features.*' => ['string', 'max:1000'],
            'hidden_sections' => ['nullable', 'array'],
            'hidden_sections.*' => [Rule::in(['overview', 'business_problem', 'solution', 'role', 'features', 'skills', 'architecture', 'challenges', 'results', 'gallery'])],
            'project_category_id' => ['nullable', 'exists:project_categories,id'],
            'featured_image_id' => ['nullable', Rule::exists('media', 'id')->where(fn ($q) => $q->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp']))],
            'gallery_ids' => ['nullable', 'array', 'max:30'],
            'gallery_ids.*' => ['integer', 'distinct', Rule::exists('media', 'id')->where(fn ($q) => $q->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp']))],
            'skill_ids' => ['nullable', 'array', 'max:100'],
            'skill_ids.*' => ['integer', 'distinct', 'exists:skills,id'],
            'status' => ['required', Rule::in(['Ongoing', 'Completed', 'Maintained', 'Not specified'])],
            'publication_status' => ['required', Rule::in(['draft', 'published'])],
            'illustration' => ['required', Rule::in(['network', 'transit', 'billing', 'middleware', 'map', 'services', 'maintenance'])],
            'external_url' => ['nullable', 'url:http,https', 'max:255'],
            'is_featured' => ['required', 'boolean'],
            'display_order' => ['required', 'integer', 'min:0', 'max:100000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
        ];
        foreach (['overview', 'business_problem', 'solution', 'role', 'architecture', 'challenges', 'results'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:100000'];
        }

        return $rules;
    }
}
