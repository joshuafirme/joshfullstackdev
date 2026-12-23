<?php

namespace App\Http\Requests\Workspace\Finance;

use Illuminate\Foundation\Http\FormRequest;

class ImportCommitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-finance') ?? false;
    }

    public function rules(): array
    {
        return ['rows' => 'required|array|max:2000', 'rows.*' => 'array:id,data,client_name,project_name,create_client,create_project,contract_reference,billing_reference,selected', 'rows.*.id' => 'required|string|max:50|distinct', 'rows.*.data' => 'required|array|max:30', 'rows.*.data.*' => 'nullable', 'rows.*.data.reference' => 'nullable|string|max:100', 'rows.*.data.amount' => 'nullable|string|max:32', 'rows.*.data.client_id' => 'nullable|integer', 'rows.*.data.project_id' => 'nullable|integer', 'rows.*.data.contract_id' => 'nullable|integer', 'rows.*.data.details' => 'sometimes|array', 'rows.*.data.details.*' => 'nullable|string|max:50000', 'rows.*.client_name' => 'nullable|string|max:255', 'rows.*.project_name' => 'nullable|string|max:255', 'rows.*.create_client' => 'required|boolean', 'rows.*.create_project' => 'required|boolean', 'rows.*.contract_reference' => 'nullable|string|max:100', 'rows.*.billing_reference' => 'nullable|string|max:100', 'rows.*.selected' => 'required|boolean', 'review_only' => 'sometimes|boolean', 'acknowledge' => $this->boolean('review_only') ? 'nullable|boolean' : 'required|accepted', 'reason' => ($this->boolean('review_only') ? 'nullable' : 'required').'|string|min:10|max:2000'];
    }
}
