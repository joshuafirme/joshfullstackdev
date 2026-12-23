<?php

namespace App\Http\Requests\Workspace\Finance;

use App\Services\Workspace\Finance\Registry;
use Illuminate\Foundation\Http\FormRequest;

class AllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-finance') ?? false;
    }

    public function rules(): array
    {
        return ['reason' => 'required|string|min:5|max:2000', 'allocations' => 'present|array|max:100', 'allocations.*' => 'array:billing_id,amount', 'allocations.*.billing_id' => 'required|integer|distinct|exists:workspace_billings,id', 'allocations.*.amount' => ['required', Registry::AMOUNT]];
    }
}
