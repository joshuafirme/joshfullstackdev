<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class SyncRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->has('workspace_device');
    }

    public function rules(): array
    {
        return [
            'request_id' => 'required|uuid', 'project_id' => 'required|integer|exists:workspace_projects,id',
            'conversations' => 'required|array|min:1|max:10',
            'conversations.*' => 'required|array:thread_id,title,created_at,updated_at,messages',
            'conversations.*.thread_id' => 'required|string|max:190',
            'conversations.*.title' => 'required|string|max:255',
            'conversations.*.created_at' => 'nullable|date',
            'conversations.*.updated_at' => 'required|date',
            'conversations.*.messages' => 'present|array|max:200',
            'conversations.*.messages.*' => 'required|array:turn_id,item_id,role,content,position,updated_at',
            'conversations.*.messages.*.turn_id' => 'required|string|max:190',
            'conversations.*.messages.*.item_id' => 'required|string|max:190',
            'conversations.*.messages.*.role' => 'required|in:user,assistant',
            'conversations.*.messages.*.content' => 'required|string|max:50000',
            'conversations.*.messages.*.position' => 'required|integer|min:0|max:1000000',
            'conversations.*.messages.*.updated_at' => 'required|date',
            'git_context' => 'sometimes|array:repository,branch,commit,commit_message,working_tree',
            'git_context.repository' => 'nullable|string|max:1000', 'git_context.branch' => 'nullable|string|max:190',
            'git_context.commit' => 'nullable|regex:/^[a-f0-9]{7,64}$/i', 'git_context.commit_message' => 'nullable|string|max:2000',
            'git_context.working_tree' => 'nullable|in:clean,modified',
        ];
    }
}
