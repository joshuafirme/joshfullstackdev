<?php

namespace App\Services\Workspace;

use App\Models\Workspace\Handoff;
use App\Models\Workspace\KnowledgeEntry;
use App\Models\Workspace\Project;
use App\Models\Workspace\Task;
use Illuminate\Validation\Rule;

class Registry
{
    public function get(string $resource): array
    {
        $status = ['active', 'paused', 'completed', 'archived'];
        $priorities = ['low', 'normal', 'high', 'urgent'];
        $common = [
            'title' => ['Title', 'text', 'required|string|max:255'],
            'project_id' => ['Dev project', 'project', 'required|integer|exists:workspace_projects,id'],
        ];
        $definitions = [
            'projects' => ['model' => Project::class, 'label' => 'Dev Projects', 'title' => 'name', 'fields' => [
                'name' => ['Project name', 'text', 'required|string|max:255'],
                'details.description' => ['Description', 'textarea', 'nullable|string|max:10000'],
                'details.category' => ['Category', 'text', 'nullable|string|max:100'],
                'details.repository_url' => ['Git repository URL (HTTPS or git@host:path)', 'text', 'nullable|string|max:1000'],
                'details.default_branch' => ['Default branch', 'text', 'nullable|string|max:190'],
                'details.stack' => ['Technology stack (one per line)', 'lines', 'nullable|array|max:30'],
                'status' => ['Status', 'select', ['required', Rule::in($status)], $status],
                'priority' => ['Priority', 'select', ['required', Rule::in($priorities)], $priorities],
                'details.notes' => ['Development notes (Markdown)', 'markdown', 'nullable|string|max:50000'],
                'details.objective' => ['Current objective', 'textarea', 'nullable|string|max:5000'],
                'details.decisions' => ['Technical decisions (one per line)', 'lines', 'nullable|array|max:100'],
                'details.issues' => ['Known issues (one per line)', 'lines', 'nullable|array|max:100'],
                'details.tags' => ['Tags (one per line)', 'lines', 'nullable|array|max:30'],
                'details.redaction_terms' => ['Sensitive names / terms to redact (one per line)', 'lines', 'nullable|array|max:100'],
                'portfolio_project_id' => ['Optional portfolio project', 'portfolio', 'nullable|integer|exists:projects,id'],
                'details.storage_authorized' => ['I am authorized to store this project information', 'checkbox', 'required|boolean'],
                'sync_enabled' => ['Enable conversation synchronization', 'checkbox', 'required|boolean'],
            ]],
            'knowledge' => ['model' => KnowledgeEntry::class, 'label' => 'Knowledge Base', 'title' => 'title', 'fields' => [
                ...$common, 'project_id' => ['Dev project (optional)', 'project', 'nullable|integer|exists:workspace_projects,id'],
                'category' => ['Category', 'select', ['required', Rule::in(['API Integration', 'Payment Systems', 'Laravel', 'Vue.js', 'Docker', 'Deployment', 'Database', 'Debugging', 'Architecture', 'Security'])], ['API Integration', 'Payment Systems', 'Laravel', 'Vue.js', 'Docker', 'Deployment', 'Database', 'Debugging', 'Architecture', 'Security']],
                'details.body' => ['Knowledge (Markdown; fenced code supported)', 'markdown', 'required|string|max:100000'],
                'conversation_id' => ['Related conversation', 'conversation', 'nullable|integer|exists:workspace_conversations,id'],
                'details.tags' => ['Tags (one per line)', 'lines', 'nullable|array|max:30'],
                'pinned' => ['Bookmark entry', 'checkbox', 'required|boolean'],
            ]],
            'handoffs' => ['model' => Handoff::class, 'label' => 'Project Handoffs', 'title' => 'title', 'fields' => [
                ...$common,
                'details.objective' => ['Current development objective', 'textarea', 'required|string|max:10000'],
                'details.completed' => ['Verified completed tasks (one per line)', 'lines', 'nullable|array|max:100'],
                'details.remaining' => ['Remaining tasks (one per line)', 'lines', 'nullable|array|max:100'],
                'details.blockers' => ['Known bugs / blockers (one per line)', 'lines', 'nullable|array|max:100'],
                'details.decisions' => ['Architectural decisions (one per line)', 'lines', 'nullable|array|max:100'],
                'details.files' => ['Relevant file paths (one per line)', 'lines', 'nullable|array|max:100'],
                'details.branch' => ['Git branch (explicitly provided)', 'text', 'nullable|string|max:190'],
                'details.commit' => ['Last known commit SHA', 'text', 'nullable|regex:/^[a-f0-9]{7,64}$/i'],
                'details.working_tree' => ['Working tree (explicitly provided)', 'select', 'nullable|in:clean,modified', ['clean', 'modified']],
                'details.next_steps' => ['Recommended next steps (one per line)', 'lines', 'nullable|array|max:100'],
                'details.conversation_ids' => ['Reviewed conversation references', 'conversations', 'nullable|array|max:20'],
            ]],
            'tasks' => ['model' => Task::class, 'label' => 'Development Tasks', 'title' => 'title', 'fields' => [
                ...$common, 'details.description' => ['Description (Markdown)', 'markdown', 'nullable|string|max:20000'],
                'status' => ['Status', 'select', 'required|in:backlog,in_progress,blocked,completed', ['backlog', 'in_progress', 'blocked', 'completed']],
                'priority' => ['Priority', 'select', ['required', Rule::in($priorities)], $priorities],
                'conversation_id' => ['Reviewed source conversation', 'conversation', 'nullable|integer|exists:workspace_conversations,id'],
                'handoff_id' => ['Related handoff', 'handoff', 'nullable|integer|exists:workspace_handoffs,id'],
                'due_at' => ['Due date', 'date', 'nullable|date'],
                'position' => ['Display order', 'number', 'required|integer|min:0|max:100000'],
            ]],
        ];
        abort_unless(isset($definitions[$resource]), 404);

        return $definitions[$resource];
    }

    public function rules(string $resource): array
    {
        $rules = [];
        foreach ($this->get($resource)['fields'] as $name => $field) {
            $rules[$name] = $field[2];
            if ($field[1] === 'lines') {
                $rules[$name.'.*'] = 'string|max:2000';
            }
        }
        $rules['details.conversation_ids.*'] = 'integer|exists:workspace_conversations,id';

        return $rules;
    }
}
