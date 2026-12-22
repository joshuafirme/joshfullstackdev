<?php

namespace App\Http\Requests;

use App\Services\ContentRegistry;
use Illuminate\Foundation\Http\FormRequest;

class ContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-content') ?? false;
    }

    public function rules(ContentRegistry $registry): array
    {
        return $registry->rules($this->route('resource'), $this->route('id') ? (int) $this->route('id') : null);
    }
}
