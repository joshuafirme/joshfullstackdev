<?php

namespace App\Http\Requests\Workspace\Finance;

use App\Services\Workspace\Finance\Registry;
use Illuminate\Foundation\Http\FormRequest;

class FinanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-finance') ?? false;
    }

    public function rules(Registry $registry): array
    {
        return $registry->rules($this->segment(4), $this->route('record')?->id ?? ($this->route('id') ? (int) $this->route('id') : null));
    }
}
