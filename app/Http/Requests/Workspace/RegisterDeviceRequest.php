<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['pairing_code' => 'required|string|size:24', 'name' => 'required|string|max:100', 'os' => 'required|string|max:100', 'connector_version' => 'required|string|max:40', 'codex_version' => 'required|string|max:100'];
    }
}
