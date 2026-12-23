<?php

namespace App\Http\Requests\Workspace\Finance;

use App\Services\Workspace\Finance\WorkbookImport;
use Illuminate\Foundation\Http\FormRequest;

class ImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-finance') ?? false;
    }

    public function rules(): array
    {
        $rules = ['mapping' => 'required|array:Projects,Billing,Payments'];
        foreach (WorkbookImport::FIELDS as $sheet => $fields) {
            $rules['mapping.'.$sheet] = 'sometimes|array:header_row,columns';
            $rules['mapping.'.$sheet.'.header_row'] = 'required_with:mapping.'.$sheet.'|integer|min:1|max:30';
            $rules['mapping.'.$sheet.'.columns'] = 'present_with:mapping.'.$sheet.'|array:'.implode(',', $fields);
            $rules['mapping.'.$sheet.'.columns.*'] = ['nullable', 'regex:/^[A-Z]{1,2}$/D'];
        }

        return $rules;
    }
}
