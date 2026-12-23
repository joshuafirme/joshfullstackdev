<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\Payment;
use Illuminate\Validation\Rule;

class Registry
{
    public const APPROVED = ['approved', 'in_progress', 'completed'];

    public const CONTRACT_STATUSES = ['draft', 'proposed', 'approved', 'in_progress', 'completed', 'rejected', 'cancelled'];

    public const CONTRACT_TYPES = ['software_development', 'project_enhancement', 'maintenance', 'api_integration', 'consultation', 'other'];

    public const BILLING_TYPES = ['down_payment', 'progress_billing', 'milestone_payment', 'final_payment', 'maintenance_fee', 'additional_feature', 'other'];

    public const METHODS = ['bank_transfer', 'cash', 'gcash', 'maya', 'check', 'other'];

    public const AMOUNT = 'regex:/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D';

    public function get(string $resource): array
    {
        $definitions = [
            'clients' => ['model' => Client::class, 'label' => 'Clients', 'title' => 'name', 'fields' => [
                'name' => ['Client / company name', 'text', 'required|string|max:255'],
                'details.contact_person' => ['Contact person', 'text', 'nullable|string|max:255'],
                'details.email' => ['Email', 'email', 'nullable|email|max:255'],
                'details.phone' => ['Contact number', 'text', 'nullable|string|max:60'],
                'details.address' => ['Billing address', 'textarea', 'nullable|string|max:2000'],
                'status' => ['Status', 'select', 'required|in:active,inactive', ['active', 'inactive']],
                'details.notes' => ['Notes', 'textarea', 'nullable|string|max:10000'],
            ]],
            'contracts' => ['model' => Contract::class, 'label' => 'Contracts & Quotations', 'title' => 'title', 'fields' => [
                'reference' => ['Contract reference', 'text', 'required|string|max:100'],
                'title' => ['Contract title', 'text', 'required|string|max:255'],
                'client_id' => ['Client', 'client', 'required|integer|exists:workspace_clients,id'],
                'project_id' => ['Workspace project', 'project', 'required|integer|exists:workspace_projects,id'],
                'details.scope' => ['Description and scope', 'textarea', 'nullable|string|max:50000'],
                'amount' => ['Contract amount (PHP)', 'money', ['required', self::AMOUNT]],
                'type' => ['Contract type', 'select', ['required', Rule::in(self::CONTRACT_TYPES)], self::CONTRACT_TYPES],
                'status' => ['Lifecycle status', 'select', ['required', Rule::in(self::CONTRACT_STATUSES)], self::CONTRACT_STATUSES],
                'proposal_date' => ['Proposal date', 'date', 'nullable|date_format:Y-m-d'],
                'approval_date' => ['Original approval date (leave blank if unknown)', 'date', 'nullable|date_format:Y-m-d|before_or_equal:today'],
                'details.historical_approval_verified' => ['Verified historical contract; original approval date unknown', 'checkbox', 'sometimes|boolean'],
                'details.historical_approval_as_of' => ['Historical verification as of', 'date', 'nullable|date_format:Y-m-d|before_or_equal:today'],
                'details.historical_approval_note' => ['Historical verification evidence / owner authorization', 'textarea', 'nullable|string|max:5000'],
                'start_date' => ['Expected start', 'date', 'nullable|date_format:Y-m-d'],
                'completion_date' => ['Expected completion', 'date', 'nullable|date_format:Y-m-d'],
                'adjustment_amount' => ['Authorized additional contract value (PHP)', 'money', ['required', self::AMOUNT]],
                'details.adjustment_reason' => ['Adjustment authorization / reason', 'textarea', 'nullable|string|max:5000'],
                'details.notes' => ['Notes', 'textarea', 'nullable|string|max:10000'],
            ]],
            'billings' => ['model' => Billing::class, 'label' => 'Billing & Invoices', 'title' => 'description', 'fields' => [
                'reference' => ['Unique billing reference', 'text', 'required|string|max:100'],
                'contract_id' => ['Contract', 'contract', 'required|integer|exists:workspace_contracts,id'],
                'description' => ['Billing description', 'text', 'required|string|max:255'],
                'type' => ['Billing type', 'select', ['required', Rule::in(self::BILLING_TYPES)], self::BILLING_TYPES],
                'status' => ['Issuance status', 'select', 'required|in:planned,issued,cancelled', ['planned', 'issued', 'cancelled']],
                'amount_basis' => ['Amount calculation', 'select', 'required|in:fixed,percentage', ['fixed', 'percentage']],
                'amount' => ['Fixed amount (PHP)', 'money', ['nullable', self::AMOUNT]],
                'percentage' => ['Percentage of authorized contract value', 'percentage', 'nullable|decimal:0,2|gt:0|lte:100'],
                'billing_date' => ['Billing date', 'date', 'nullable|date_format:Y-m-d'],
                'due_date' => ['Due date (leave blank if unknown)', 'date', 'nullable|date_format:Y-m-d'],
                'details.invoice_reference' => ['Invoice reference', 'text', 'nullable|string|max:100'],
                'details.notes' => ['Notes', 'textarea', 'nullable|string|max:10000'],
            ]],
            'payments' => ['model' => Payment::class, 'label' => 'Collections', 'title' => 'reference', 'fields' => [
                'reference' => ['Unique payment reference', 'text', 'required|string|max:100'],
                'contract_id' => ['Contract', 'contract', 'required|integer|exists:workspace_contracts,id'],
                'kind' => ['Entry type', 'select', 'required|in:receipt,opening_balance', ['receipt', 'opening_balance']],
                'received_date' => ['Received date / opening balance as of date', 'date', 'required|date_format:Y-m-d|before_or_equal:today'],
                'amount' => ['Amount (PHP)', 'money', ['required', self::AMOUNT]],
                'method' => ['Payment method', 'select', ['required', Rule::in(self::METHODS)], self::METHODS],
                'details.transaction_reference' => ['Bank / transaction reference', 'text', 'nullable|string|max:255'],
                'details.receipt_reference' => ['Official receipt reference', 'text', 'nullable|string|max:100'],
                'details.notes' => ['Notes / opening balance authorization', 'textarea', 'nullable|string|max:10000'],
                'details.duplicate_reason' => ['If a matching receipt is legitimate, explain why', 'textarea', 'nullable|string|min:10|max:2000'],
                'corrects_payment_id' => ['Voided payment being corrected (optional)', 'voided_payment', 'nullable|integer|exists:workspace_payments,id'],
            ]],
        ];
        abort_unless(isset($definitions[$resource]), 404);

        return $definitions[$resource];
    }

    public function rules(string $resource, ?int $id = null): array
    {
        $definition = $this->get($resource);
        $rules = [];
        foreach ($definition['fields'] as $name => $field) {
            $rules[$name] = $field[2];
        }
        if ($resource !== 'clients') {
            $rules['reference'] = ['required', 'string', 'max:100', Rule::unique((new $definition['model'])->getTable(), 'reference')->ignore($id)];
        }

        return $rules;
    }

    public function publicDefinition(string $resource): array
    {
        $definition = $this->get($resource);
        unset($definition['model']);
        $definition['fields'] = collect($definition['fields'])->map(fn ($field) => [$field[0], $field[1], $field[3] ?? []])->all();

        return $definition;
    }
}
