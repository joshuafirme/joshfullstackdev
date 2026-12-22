<?php

namespace App\Http\Requests\Workspace;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Handoff;
use App\Services\Workspace\PrivacyFilter;
use App\Services\Workspace\Registry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-workspace') ?? false;
    }

    public function rules(Registry $registry): array
    {
        return $registry->rules($this->route('resource'));
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            $projectId = $this->integer('project_id');
            foreach (['conversation_id' => Conversation::class, 'handoff_id' => Handoff::class] as $key => $model) {
                if ($this->filled($key) && ! $model::whereKey($this->input($key))->where('project_id', $projectId)->exists()) {
                    $validator->errors()->add($key, 'Select a record in the same development project.');
                }
            }
            foreach ($this->input('details.conversation_ids', []) as $id) {
                if (! Conversation::whereKey($id)->where('project_id', $projectId)->exists()) {
                    $validator->errors()->add('details.conversation_ids', 'Select conversations in the same development project.');
                }
            }
            if ($this->boolean('sync_enabled') && ! $this->boolean('details.storage_authorized')) {
                $validator->errors()->add('sync_enabled', 'Confirm your authorization before enabling synchronization.');
            }
            if ($this->filled('details.repository_url') && ! app(PrivacyFilter::class)->repository($this->input('details.repository_url'))) {
                $validator->errors()->add('details.repository_url', 'Use an HTTPS repository URL or git@host:path.');
            }
        }];
    }
}
