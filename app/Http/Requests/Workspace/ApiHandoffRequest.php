<?php

namespace App\Http\Requests\Workspace;

use App\Services\Workspace\Registry;
use Illuminate\Foundation\Http\FormRequest;

class ApiHandoffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->has('workspace_device');
    }

    public function rules(Registry $registry): array
    {
        return ['request_id' => 'required|uuid', ...$registry->rules('handoffs')];
    }
}
