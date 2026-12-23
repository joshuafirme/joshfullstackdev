<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Finance\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WorkbookOpeningBalances
{
    public function __construct(private Ledger $ledger, private Registry $registry, private Audit $audit) {}

    /** @return array{posted: int, pending: int} */
    public function apply(FinancialImport $import): array
    {
        if (! filter_var(config('finance.seed_received_balances'), FILTER_VALIDATE_BOOL)) {
            return ['posted' => 0, 'pending' => 0];
        }
        $settings = Validator::make([
            'date' => config('finance.seed_opening_date'),
            'note' => config('finance.seed_verification_note'),
            'fully_paid' => config('finance.seed_fully_paid_references', []),
        ], ['date' => 'required|date_format:Y-m-d|before_or_equal:today', 'note' => 'required|string|min:10|max:4000', 'fully_paid' => 'array', 'fully_paid.*' => 'required|string|max:100|distinct'])->validate();

        return DB::transaction(function () use ($import, $settings): array {
            $import = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            $details = $import->details;
            $rows = collect($details['rows'] ?? [])->where('kind', 'contracts');
            Validator::make(['fully_paid' => $settings['fully_paid']], ['fully_paid.*' => [Rule::in($rows->pluck('data.reference')->all())]])->validate();
            $results = $details['seed_opening_results'] ?? [];
            $posted = 0;
            $pending = 0;
            foreach ($rows as $row) {
                $full = in_array($row['data']['reference'], $settings['fully_paid'], true);
                $manual = trim((string) ($row['manual_received'] ?? ''));
                if (! $full && ($manual === '' || preg_match('/^0+(?:\.0+)?$/D', $manual))) {
                    continue;
                }
                if (isset($results[$row['id']])) {
                    continue;
                }
                if ((! $full && ! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D', $manual)) || empty($row['imported_id'])) {
                    $pending++;

                    continue;
                }
                $contract = Contract::whereKey($row['imported_id'])->lockForUpdate()->first();
                if (! $contract || ! hash_equals(Money::key($import->file_hash.'|'.$row['id']), (string) $contract->import_key)
                    || ! preg_match('/^(?:0|[1-9]\d{0,12})(?:\.\d{1,2})?$/D', (string) $row['data']['amount'])
                    || $this->ledger->value($contract) !== Money::minor($row['data']['amount'])
                    || in_array($contract->status, ['cancelled', 'rejected'], true)) {
                    $pending++;

                    continue;
                }
                $target = $full ? $this->ledger->value($contract) : Money::minor($manual);
                $key = Money::key('seed-opening|'.$import->file_hash.'|'.$row['id']);
                $existing = Payment::where('import_key', $key)->first();
                if ($existing) {
                    $results[$row['id']] = ['payment_id' => $existing->id, 'status' => 'previously_recorded'];

                    continue;
                }
                $sourceStatus = strtolower(preg_replace('/[^a-z0-9]/i', '', $row['source_status'] ?? ''));
                $status = match ($sourceStatus) {
                    'completed', 'complete' => 'completed',
                    'inprogress', 'ongoing' => 'in_progress',
                    'approved', 'active' => 'approved',
                    default => $full ? 'approved' : null,
                };
                if ($target <= 0 || ! $status || ($contract->approval_date && $contract->approval_date->toDateString() > $settings['date'])) {
                    $pending++;

                    continue;
                }
                $metrics = $this->ledger->contract($contract, $settings['date']);
                if ($metrics['credits_minor'] > $target) {
                    $pending++;

                    continue;
                }
                if (! $this->ledger->approved($contract, $settings['date'])) {
                    $data = $contract->only($contract->getFillable());
                    foreach (['proposal_date', 'approval_date', 'start_date', 'completion_date'] as $field) {
                        $data[$field] = $contract->{$field}?->toDateString();
                    }
                    $data['status'] = $status;
                    if (! $contract->approval_date) {
                        $data['details'] = [...($contract->details ?? []), 'historical_approval_verified' => true, 'historical_approval_as_of' => $settings['date'], 'historical_approval_note' => $settings['note'].' Original approval date is unknown; the as-of date records owner verification only.'];
                    }
                    $data = Validator::make($data, $this->registry->rules('contracts', $contract->id))->validate();
                    $contract = $this->ledger->save('contracts', $data, $contract);
                }
                $gap = $target - $metrics['credits_minor'];
                $result = ['target' => Money::decimal($target), 'date' => $settings['date'], 'fully_paid_confirmed' => $full, 'status' => 'reconciled_no_gap'];
                if ($gap > 0) {
                    $payment = $this->ledger->recordPayment([
                        'contract_id' => $contract->id,
                        'reference' => 'OPENING-'.strtoupper(substr($key, 0, 20)),
                        'import_key' => $key, 'idempotency_key' => (string) Str::uuid(),
                        'amount' => Money::decimal($gap), 'received_date' => $settings['date'],
                        'method' => 'other', 'kind' => 'opening_balance', 'allocations' => [],
                        'details' => ['notes' => $settings['note'].' Verified Projects received balance snapshot. '.($full ? 'Owner confirmed the full contract value as received. ' : '').'Existing confirmed credits through the snapshot were deducted. Original cash receipt dates and references are unknown. OPENING is an internal ledger reference, not a bank or official receipt reference.'],
                    ]);
                    $result['payment_id'] = $payment->id;
                    $result['status'] = 'posted';
                    $posted++;
                }
                $results[$row['id']] = $result;
            }
            if ($results !== ($details['seed_opening_results'] ?? [])) {
                $details['seed_opening_results'] = $results;
                $import->update(['details' => $details]);
                $this->audit->record('workbook_opening_balances_verified', $import, [], $settings['note']);
            }

            return ['posted' => $posted, 'pending' => $pending];
        }, 3);
    }
}
