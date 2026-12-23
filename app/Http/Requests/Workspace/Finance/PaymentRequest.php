<?php

namespace App\Http\Requests\Workspace\Finance;

use App\Models\Workspace\Finance\Payment;
use App\Services\Workspace\Finance\Registry;
use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-finance') ?? false;
    }

    public function rules(Registry $registry): array
    {
        $existing = is_string($this->input('idempotency_key')) ? Payment::where('idempotency_key', $this->input('idempotency_key'))->first() : null;

        return [...$registry->rules('payments', $existing?->id), 'idempotency_key' => 'required|uuid', 'allocations' => 'present|array|max:100', 'allocations.*' => 'array:billing_id,amount', 'allocations.*.billing_id' => 'required|integer|distinct|exists:workspace_billings,id', 'allocations.*.amount' => ['required', Registry::AMOUNT]];
    }
}
