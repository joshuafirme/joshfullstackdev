<?php

namespace App\Services;

use App\Models\Certification;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\ProjectCategory;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Validation\Rule;

class ContentRegistry
{
    public function all(): array
    {
        return [
            'profile' => ['model' => Profile::class, 'label' => 'Profile', 'singleton' => true, 'title' => 'name', 'fields' => [
                'name' => ['Full name', 'text', 'required|string|max:255'],
                'headline' => ['Professional headline', 'text', 'required|string|max:255'],
                'hero_heading' => ['Hero heading', 'textarea', 'required|string|max:500'],
                'hero_description' => ['Hero description', 'textarea', 'required|string|max:2000'],
                'about' => ['About me', 'richtext', 'required|string|max:50000'],
                'email' => ['Contact email', 'email', 'required|email|max:255'],
                'location' => ['Location', 'text', 'required|string|max:255'],
                'photo_id' => ['Profile photograph', 'image', 'nullable|exists:media,id'],
                'cv_id' => ['Downloadable CV (PDF)', 'document', 'nullable|exists:media,id'],
                'social_links' => ['Social links', 'social', 'nullable|array:github,linkedin,makopa'],
                'highlights' => ['Professional highlights', 'lines', 'nullable|array|max:15'],
                'ai_heading' => ['AI workflow heading', 'text', 'nullable|string|max:500'],
                'ai_description' => ['AI workflow description', 'textarea', 'nullable|string|max:5000'],
            ]],
            'project-categories' => ['model' => ProjectCategory::class, 'label' => 'Project categories', 'title' => 'name', 'fields' => $this->categoryFields()],
            'skill-categories' => ['model' => SkillCategory::class, 'label' => 'Skill categories', 'title' => 'name', 'fields' => $this->categoryFields()],
            'skills' => ['model' => Skill::class, 'label' => 'Skills', 'title' => 'name', 'fields' => [
                'name' => ['Technology name', 'text', 'required|string|max:255'],
                'skill_category_id' => ['Category', 'skillCategory', 'required|exists:skill_categories,id'],
                'icon' => ['Icon', 'icon', 'nullable|string|max:50'],
                'description' => ['Description', 'textarea', 'nullable|string|max:2000'],
                'is_featured' => ['Featured skill', 'checkbox', 'required|boolean'],
                'display_order' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
            ]],
            'experiences' => ['model' => Experience::class, 'label' => 'Experience', 'title' => 'position', 'fields' => [
                'company' => ['Company', 'text', 'required|string|max:255'],
                'position' => ['Position', 'text', 'required|string|max:255'],
                'employment_type' => ['Employment type', 'text', 'nullable|string|max:255'],
                'location' => ['Location', 'text', 'nullable|string|max:255'],
                'start_date' => ['Start date', 'date', 'required|date'],
                'end_date' => ['End date (blank for present)', 'date', 'nullable|date|after_or_equal:start_date'],
                'responsibilities' => ['Responsibilities', 'richtext', 'nullable|string|max:50000'],
                'achievements' => ['Verified achievements', 'richtext', 'nullable|string|max:50000'],
                'website' => ['Company website', 'url', 'nullable|url:http,https|max:255'],
                'display_order' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
            ]],
            'educations' => ['model' => Education::class, 'label' => 'Education', 'title' => 'institution', 'fields' => [
                'institution' => ['Institution', 'text', 'required|string|max:255'],
                'degree' => ['Degree or course', 'text', 'required|string|max:255'],
                'period' => ['Educational period', 'text', 'required|string|max:255'],
                'achievements' => ['Achievements', 'richtext', 'nullable|string|max:50000'],
                'display_order' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
            ]],
            'certifications' => ['model' => Certification::class, 'label' => 'Certifications', 'title' => 'title', 'fields' => [
                'title' => ['Certification title', 'text', 'required|string|max:255'],
                'issuer' => ['Issuing organization', 'text', 'required|string|max:255'],
                'credential_url' => ['Credential verification URL', 'url', 'nullable|url:http,https|max:255'],
                'image_id' => ['Certificate image', 'image', 'nullable|exists:media,id'],
                'issued_at' => ['Date issued', 'date', 'nullable|date'],
                'display_order' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
            ]],
            'settings' => ['model' => Setting::class, 'label' => 'Website settings', 'singleton' => true, 'title' => 'site_name', 'fields' => [
                'site_name' => ['Website name', 'text', 'required|string|max:255'],
                'seo_title' => ['Default SEO title', 'text', 'required|string|max:255'],
                'seo_description' => ['Default SEO description', 'textarea', 'required|string|max:500'],
                'logo_id' => ['Logo', 'image', 'nullable|exists:media,id'],
                'favicon_id' => ['Favicon', 'image', 'nullable|exists:media,id'],
                'og_image_id' => ['Open Graph image', 'image', 'nullable|exists:media,id'],
                'footer_content' => ['Footer content', 'textarea', 'nullable|string|max:2000'],
                'hidden_sections' => ['Hide public sections', 'sections', 'nullable|array|max:10'],
                'maintenance_mode' => ['Maintenance mode', 'checkbox', 'required|boolean'],
                'analytics_domain' => ['Plausible site domain (optional)', 'text', 'nullable|regex:/^[a-zA-Z0-9.-]+$/|max:255'],
                'analytics_url' => ['Plausible script URL (optional)', 'url', 'nullable|url:https|max:255'],
            ]],
        ];
    }

    private function categoryFields(): array
    {
        return [
            'name' => ['Name', 'text', 'required|string|max:255'],
            'slug' => ['URL slug', 'text', 'required|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/|max:200'],
            'icon' => ['Icon', 'icon', 'nullable|string|max:50'],
            'description' => ['Description', 'textarea', 'nullable|string|max:2000'],
            'display_order' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
        ];
    }

    public function get(string $resource): array
    {
        return $this->all()[$resource] ?? abort(404);
    }

    public function options(): array
    {
        return [
            'projectCategories' => ProjectCategory::orderBy('display_order')->orderBy('id')->get(['id', 'name']),
            'skillCategories' => SkillCategory::orderBy('display_order')->orderBy('id')->get(['id', 'name']),
            'skills' => Skill::orderBy('name')->get(['id', 'name']),
        ];
    }

    public function rules(string $resource, ?int $id): array
    {
        $definition = $this->get($resource);
        $rules = [];
        foreach ($definition['fields'] as $key => $field) {
            $rules[$key] = explode('|', $field[2]);
        }
        if (in_array($resource, ['project-categories', 'skill-categories'])) {
            $table = (new $definition['model'])->getTable();
            $rules['slug'][] = Rule::unique($table, 'slug')->ignore($id);
            $rules['name'][] = Rule::unique($table, 'name')->ignore($id);
        }
        if ($resource === 'profile') {
            $rules['social_links.*'] = ['nullable', 'url:http,https', 'max:255'];
            $rules['highlights.*'] = ['string', 'max:255'];
            $rules['cv_id'][] = Rule::exists('media', 'id')->where('mime_type', 'application/pdf');
        }
        foreach ($definition['fields'] as $key => $field) {
            if ($field[1] === 'image') {
                $rules[$key][] = Rule::exists('media', 'id')->where(fn ($q) => $q->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/webp']));
            }
        }
        if ($resource === 'settings') {
            $rules['hidden_sections.*'] = [Rule::in(['about', 'projects', 'expertise', 'experience', 'education', 'ai', 'contact'])];
        }

        return $rules;
    }

    public function navigation(): array
    {
        return collect($this->all())->map(fn ($definition, $key) => ['key' => $key, 'label' => $definition['label']])->values()->all();
    }
}
