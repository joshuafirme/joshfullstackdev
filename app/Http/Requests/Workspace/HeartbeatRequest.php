<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class HeartbeatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->has('workspace_device');
    }

    public function rules(): array
    {
        return ['connector_version' => 'sometimes|string|max:40', 'codex_version' => 'sometimes|string|max:100', 'project_paths' => 'sometimes|array|max:100', 'project_paths.*' => 'array:project_id,local_path', 'project_paths.*.project_id' => 'required|integer', 'project_paths.*.local_path' => 'required|string|max:1000'];
    }
}
