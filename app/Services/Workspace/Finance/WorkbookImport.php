<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorkbookImport
{
    public const FIELDS = [
        'Projects' => ['reference', 'project_name', 'client_name', 'title', 'amount', 'manual_received', 'status', 'proposal_date', 'approval_date', 'start_date', 'completion_date', 'notes'],
        'Billing' => ['reference', 'contract_reference', 'description', 'amount', 'manual_received', 'status', 'billing_date', 'due_date', 'invoice_reference', 'notes'],
        'Payments' => ['reference', 'billing_reference', 'contract_reference', 'amount', 'received_date', 'method', 'transaction_reference', 'receipt_reference', 'notes'],
    ];

    private const ALIASES = [
        'reference' => ['projectid', 'billingid', 'paymentid', 'contractreference', 'reference'],
        'project_name' => ['project', 'projectname', 'projectphase', 'projectcontract', 'projectquotation', 'projectdescription', 'projectnamephase'], 'client_name' => ['client', 'clientname', 'company'],
        'title' => ['contracttitle', 'projectname', 'project', 'projectphase', 'projectcontract', 'projectquotation', 'projectdescription', 'projectnamephase'], 'amount' => ['contractvalue', 'amountdue', 'amountreceived', 'contractamount', 'amount'],
        'manual_received' => ['received', 'totalreceived'], 'status' => ['projectstatus', 'paymentstatus', 'status'],
        'contract_reference' => ['projectid', 'contractreference', 'contractid'], 'billing_reference' => ['billingid', 'billingreference'],
        'description' => ['billingdescription', 'description', 'billingmilestone', 'milestone', 'milestonedeliverable', 'billingitem', 'billingname', 'billingdetails', 'billingtype', 'milestonetype'],
        'received_date' => ['receiveddate', 'datereceived', 'paymentdate', 'datepaid', 'date'], 'billing_date' => ['billingdate', 'invoicedate'], 'due_date' => ['duedate'],
        'proposal_date' => ['proposaldate'], 'approval_date' => ['approvaldate'], 'start_date' => ['startdate'], 'completion_date' => ['completiondate', 'expectedcompletion'],
        'method' => ['paymentmethod', 'method'], 'transaction_reference' => ['transactionreference', 'bankreference'], 'receipt_reference' => ['receiptreference', 'officialreceipt'], 'invoice_reference' => ['invoicereference', 'invoicenumber'], 'notes' => ['notes', 'remarks'],
    ];

    public function __construct(private Registry $registry, private Ledger $ledger, private Audit $audit) {}

    private function canonical(string $value): string
    {
        return strtolower(preg_replace('/[^a-z0-9]/i', '', $value));
    }

    public function mapping(array $sheets): array
    {
        $mapping = [];
        foreach ($sheets as $name => $rows) {
            $best = 0;
            $header = $rows[0]['number'] ?? 1;
            $columns = [];
            foreach (array_slice($rows, 0, 30) as $row) {
                $found = [];
                foreach (self::FIELDS[$name] as $field) {
                    foreach ($row['cells'] as $column => $cell) {
                        if (in_array($this->canonical($cell['value']), self::ALIASES[$field] ?? [], true)) {
                            $found[$field] = $column;
                            break;
                        }
                    }
                }
                if (count($found) > $best) {
                    $best = count($found);
                    $header = $row['number'];
                    $columns = $found;
                }
            }
            $mapping[$name] = ['header_row' => $header, 'columns' => $columns];
        }

        return $mapping;
    }

    public function stage(array $sheets, array $mapping): array
    {
        $rows = [];
        $projects = Project::all(['id', 'name']);
        foreach ($sheets as $sheet => $sourceRows) {
            $map = $mapping[$sheet] ?? ['header_row' => 4, 'columns' => []];
            foreach ($sourceRows as $source) {
                if ($source['number'] <= $map['header_row']) {
                    continue;
                } $values = [];
                $warnings = [];
                foreach (self::FIELDS[$sheet] as $field) {
                    $cell = $source['cells'][$map['columns'][$field] ?? ''] ?? ['value' => '', 'formula' => false];
                    $values[$field] = $cell['value'];
                    if ($cell['formula'] && $cell['value'] !== '') {
                        $warnings[] = 'The '.$field.' field uses a cached formula value. Verify it against source documents.';
                    }
                }
                if (! array_filter($values, fn ($v) => $v !== '')) {
                    continue;
                }
                $kind = match ($sheet) {
                    'Projects' => 'contracts', 'Billing' => 'billings', default => 'payments'
                };
                $data = ['reference' => $values['reference'], 'details' => ['notes' => $values['notes']]];
                if ($kind === 'contracts') {
                    $data += ['title' => $values['title'] ?: $values['project_name'], 'amount' => $values['amount'], 'adjustment_amount' => '0.00', 'type' => 'software_development', 'status' => 'draft', 'proposal_date' => $values['proposal_date'], 'approval_date' => $values['approval_date'], 'start_date' => $values['start_date'], 'completion_date' => $values['completion_date']];
                    $client = Client::where('name_key', Money::key($values['client_name']))->first();
                    $project = $projects->first(fn ($p) => Money::key($p->name) === Money::key($values['project_name']));
                    $data['client_id'] = $client?->id;
                    $data['project_id'] = $project?->id;
                    $warnings[] = 'Imported contract lifecycle starts as Draft. Select an approved lifecycle only after verifying its approval date.';
                } elseif ($kind === 'billings') {
                    $data += ['description' => $values['description'], 'amount' => $values['amount'], 'amount_basis' => 'fixed', 'percentage' => null, 'type' => 'milestone_payment', 'status' => 'planned', 'billing_date' => $values['billing_date'], 'due_date' => $values['due_date'], 'contract_id' => null];
                    $data['details']['invoice_reference'] = $values['invoice_reference'];
                    if (preg_match('/^0+(?:\.0+)?$/D', $values['amount']) && str_contains(strtolower($values['status']), 'paid')) {
                        $warnings[] = 'Zero amount due with a paid marker: no receipt or settlement will be inferred. Verify or exclude this row.';
                    }
                    $warnings[] = 'A workbook paid marker is not evidence of a receipt. Billing starts as Planned.';
                } else {
                    $method = $this->canonical($values['method']);
                    $method = ['banktransfer' => 'bank_transfer', 'cash' => 'cash', 'gcash' => 'gcash', 'maya' => 'maya', 'check' => 'check', 'cheque' => 'check', 'other' => 'other'][$method] ?? '';
                    $data += ['contract_id' => null, 'amount' => $values['amount'], 'received_date' => $values['received_date'], 'method' => $method, 'kind' => 'receipt'];
                    $data['details'] += ['transaction_reference' => $values['transaction_reference'], 'receipt_reference' => $values['receipt_reference']];
                    $warnings[] = 'Confirm this is an actual receipt. Supply a verified received date, reference, method, and approved contract; no missing history is inferred.';
                }
                $rows[] = ['id' => $sheet.':'.$source['number'], 'sheet' => $sheet, 'number' => $source['number'], 'kind' => $kind, 'data' => $data, 'client_name' => $values['client_name'] ?? '', 'project_name' => $values['project_name'] ?? '', 'create_client' => false, 'create_project' => false, 'contract_reference' => $values['contract_reference'] ?? '', 'billing_reference' => $values['billing_reference'] ?? '', 'manual_received' => $values['manual_received'] ?? '', 'source_status' => $values['status'] ?? '', 'warnings' => array_values(array_unique($warnings)), 'selected' => false, 'imported_id' => null];
            }
        }

        if (count($rows) > 2000) {
            throw ValidationException::withMessages(['file' => 'Stage no more than 2,000 financial records per workbook. Split larger workbooks before uploading.']);
        }

        return $rows;
    }

    private function nullable(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->nullable($value);
            } elseif ($value === '') {
                $data[$key] = null;
            }
        }

        return $data;
    }

    private function validateData(string $kind, array $data, bool $preview = false): array
    {
        $rules = $this->registry->rules($kind);
        if ($preview) {
            foreach (['client_id', 'project_id', 'contract_id'] as $field) {
                unset($rules[$field]);
            }
        }

        return Validator::make($this->nullable($data), $rules)->validate();
    }

    public function preview(array $rows): array
    {
        $references = [];
        foreach ($rows as $row) {
            $ref = $row['data']['reference'] ?? '';
            if ($ref !== '') {
                $references[$row['kind']][$ref] = ($references[$row['kind']][$ref] ?? 0) + 1;
            }
        }
        $billingContracts = [];
        $paymentTotals = [];
        foreach ($rows as $candidate) {
            if ($candidate['kind'] === 'billings') {
                $billingContracts[$candidate['data']['reference'] ?? ''] = $candidate['contract_reference'];
            }
        }
        foreach ($rows as $candidate) {
            if ($candidate['kind'] !== 'payments' || ! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D', $candidate['data']['amount'] ?? '')) {
                continue;
            }
            $reference = $candidate['contract_reference'] ?: ($billingContracts[$candidate['billing_reference']] ?? '');
            if ($reference !== '') {
                $paymentTotals[$reference] = ($paymentTotals[$reference] ?? 0) + Money::minor($candidate['data']['amount']);
            }
        }
        foreach ($rows as &$row) {
            $row['errors'] = [];
            if ($row['imported_id']) {
                continue;
            }
            try {
                $this->validateData($row['kind'], $row['data'], true);
            } catch (ValidationException $e) {
                $row['errors'] = array_values($e->validator->errors()->all());
            }
            if (($references[$row['kind']][$row['data']['reference'] ?? ''] ?? 0) > 1) {
                $row['errors'][] = 'The same reference occurs more than once in this workbook.';
            }
            if ($row['kind'] === 'contracts') {
                if (empty($row['data']['client_id']) && (! $row['create_client'] || trim($row['client_name']) === '')) {
                    $row['errors'][] = 'Match a client or explicitly authorize creating the named client.';
                }
                if (empty($row['data']['project_id']) && (! $row['create_project'] || trim($row['project_name']) === '')) {
                    $row['errors'][] = 'Match a workspace project or explicitly authorize creating the named project.';
                }
                $actual = $paymentTotals[$row['data']['reference'] ?? ''] ?? 0;
                $manual = $row['manual_received'];
                if ($manual !== '') {
                    if (! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D', $manual) || Money::minor($manual) !== $actual) {
                        $row['warnings'][] = 'Manual received total does not reconcile with linked Payments rows. No balancing receipt is created. Verify historical receipts or record an authorized opening balance separately.';
                    }
                }
            } else {
                $hasContract = ! empty($row['data']['contract_id']) && Contract::whereKey($row['data']['contract_id'])->exists();
                $reference = $row['contract_reference'];
                if ($reference === '' && $row['kind'] === 'payments' && $row['billing_reference'] !== '') {
                    $reference = $billingContracts[$row['billing_reference']] ?? '';
                    $hasContract = $hasContract || Billing::where('reference', $row['billing_reference'])->exists();
                }
                $hasContract = $hasContract || ($reference !== '' && (isset($references['contracts'][$reference]) || Contract::where('reference', $reference)->exists()));
                if (! $hasContract) {
                    $row['errors'][] = 'Choose an accessible contract or link a matching contract / billing reference from the workbook.';
                }
                if ($row['kind'] === 'payments' && $row['billing_reference'] !== '' && ! isset($billingContracts[$row['billing_reference']]) && ! Billing::where('reference', $row['billing_reference'])->exists()) {
                    $row['errors'][] = 'The allocation billing reference has no matching staged or existing billing.';
                }
            }
            $row['warnings'] = array_values(array_unique($row['warnings']));
        } unset($row);

        return $rows;
    }

    public function review(FinancialImport $import, array $edits): array
    {
        $rows = $import->details['rows'] ?? [];
        $edits = collect($edits)->keyBy('id');
        foreach ($rows as &$row) {
            if ($row['imported_id'] || ! isset($edits[$row['id']])) {
                continue;
            } $edit = $edits[$row['id']];
            foreach (['data', 'client_name', 'project_name', 'create_client', 'create_project', 'contract_reference', 'billing_reference', 'selected'] as $key) {
                if (array_key_exists($key, $edit)) {
                    $row[$key] = $edit[$key] ?? (in_array($key, ['client_name', 'project_name', 'contract_reference', 'billing_reference'], true) ? '' : $edit[$key]);
                }
            }
        } unset($row);

        return $this->preview($rows);
    }

    private function contractFor(array $row, array $contracts, array $billings): Contract
    {
        if (! empty($row['data']['contract_id'])) {
            return Contract::findOrFail($row['data']['contract_id']);
        }
        $ref = $row['contract_reference'];
        if ($ref !== '') {
            $contract = isset($contracts[$ref]) ? Contract::find($contracts[$ref]) : Contract::where('reference', $ref)->first();
            if ($contract) {
                return $contract;
            }
        }
        if ($row['kind'] === 'payments' && $row['billing_reference'] !== '') {
            $billing = isset($billings[$row['billing_reference']]) ? Billing::find($billings[$row['billing_reference']]) : Billing::where('reference', $row['billing_reference'])->first();
            if ($billing) {
                return $billing->contract;
            }
        }
        throw ValidationException::withMessages(['rows' => 'A selected row has no accessible contract. Include its contract first or select an existing contract.']);
    }

    public function commit(FinancialImport $import, array $edits, string $reason): int
    {
        return DB::transaction(function () use ($import, $edits, $reason): int {
            $import = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            $rows = $this->review($import, $edits);
            $count = 0;
            $contracts = [];
            $billings = [];
            foreach (['contracts', 'billings', 'payments'] as $kind) {
                foreach ($rows as &$row) {
                    if ($row['kind'] !== $kind || ! $row['selected'] || $row['imported_id']) {
                        continue;
                    }
                    if ($row['errors']) {
                        throw ValidationException::withMessages(['rows' => $row['id'].': '.implode(' ', $row['errors'])]);
                    }
                    $data = $row['data'];
                    $key = Money::key($import->file_hash.'|'.$row['id']);
                    if ($kind === 'contracts') {
                        if (empty($data['client_id']) && $row['create_client']) {
                            $client = Client::where('name_key', Money::key($row['client_name']))->first() ?? $this->ledger->save('clients', ['name' => $row['client_name'], 'status' => 'active', 'details' => []]);
                            $data['client_id'] = $client->id;
                        }
                        if (empty($data['project_id']) && $row['create_project']) {
                            $project = Project::all(['id', 'name'])->first(fn ($p) => Money::key($p->name) === Money::key($row['project_name']));
                            if (! $project) {
                                $project = Project::create(['name' => $row['project_name'], 'status' => 'active', 'priority' => 'normal', 'sync_enabled' => false, 'details' => []]);
                                $this->audit->record('import_project_created', $project, [], $reason);
                            } $data['project_id'] = $project->id;
                        }
                    } else {
                        $contract = $this->contractFor($row, $contracts, $billings);
                        $data['contract_id'] = $contract->id;
                    }
                    $data = $this->validateData($kind, $data);
                    $data['import_key'] = $key;
                    if ($kind === 'payments') {
                        $data['idempotency_key'] = (string) Str::uuid();
                        $data['allocations'] = [];
                        if ($row['billing_reference'] !== '') {
                            $billing = isset($billings[$row['billing_reference']]) ? Billing::find($billings[$row['billing_reference']]) : Billing::where('reference', $row['billing_reference'])->first();
                            if (! $billing || $billing->contract_id !== $data['contract_id']) {
                                throw ValidationException::withMessages(['rows' => 'A payment billing reference is missing or belongs to another contract.']);
                            }
                            $data['allocations'][] = ['billing_id' => $billing->id, 'amount' => $data['amount']];
                        }
                        $record = $this->ledger->recordPayment($data);
                    } else {
                        $record = $this->ledger->save($kind, $data);
                        if ($kind === 'contracts') {
                            $contracts[$record->reference] = $record->id;
                        } else {
                            $billings[$record->reference] = $record->id;
                        }
                    }
                    $row['imported_id'] = $record->id;
                    $row['selected'] = false;
                    $count++;
                } unset($row);
            }
            if ($count === 0) {
                return 0;
            }
            $details = $import->details;
            $details['rows'] = $rows;
            $details['confirmation_note'] = $reason;
            $remaining = collect($rows)->contains(fn ($row) => ! $row['imported_id']);
            $import->update(['details' => $details, 'status' => $remaining ? 'partial' : 'completed', 'confirmed_at' => now()]);
            $this->audit->record('workbook_rows_imported', $import, [], $reason);

            return $count;
        }, 3);
    }
}
