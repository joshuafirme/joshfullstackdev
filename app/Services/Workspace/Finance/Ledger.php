<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Ledger
{
    public function __construct(private Audit $audit) {}

    private function reject(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    public function value(Contract $contract): int
    {
        return Money::minor($contract->amount) + Money::minor($contract->adjustment_amount);
    }

    private function historicalApproval(array $details, string $asOf): bool
    {
        $date = $details['historical_approval_as_of'] ?? '';
        $parsed = is_string($date) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;

        return filter_var($details['historical_approval_verified'] ?? false, FILTER_VALIDATE_BOOL)
            && mb_strlen(trim($details['historical_approval_note'] ?? '')) >= 10
            && is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) === 1
            && $parsed !== false && $parsed->format('Y-m-d') === $date
            && $date <= $asOf;
    }

    public function approved(Contract $contract, ?string $asOf = null): bool
    {
        $asOf ??= now()->toDateString();

        return in_array($contract->status, Registry::APPROVED, true)
            && ($contract->approval_date ? $contract->approval_date->toDateString() <= $asOf : $this->historicalApproval($contract->details ?? [], $asOf));
    }

    public function save(string $resource, array $data, ?Model $record = null): Model
    {
        return DB::transaction(function () use ($resource, $data, $record): Model {
            $before = $record?->toArray() ?? [];
            $data['details'] ??= [];
            if ($resource === 'clients') {
                $data['name_key'] = Money::key($data['name']);
                if (Client::where('name_key', $data['name_key'])->when($record, fn ($q) => $q->where('id', '!=', $record->id))->exists()) {
                    $this->reject('name', 'A client with this name already exists.');
                }
                $record ??= new Client;
            } elseif ($resource === 'contracts') {
                if ($record) {
                    $record = Contract::whereKey($record->id)->lockForUpdate()->firstOrFail();
                    $before = $record->toArray();
                    if (($record->billings()->exists() || $record->payments()->exists()) && ($record->client_id !== (int) $data['client_id'] || $record->project_id !== (int) $data['project_id'])) {
                        $this->reject('project_id', 'Contracts with financial activity cannot be moved to another client or project.');
                    }
                }
                if (in_array($data['status'], Registry::APPROVED, true) && empty($data['approval_date']) && ! $this->historicalApproval($data['details'], now()->toDateString())) {
                    $this->reject('approval_date', 'Enter the verified approval date, or explicitly verify the historical contract with an as-of date and authorization note.');
                }
                $value = Money::minor($data['amount']) + Money::minor($data['adjustment_amount']);
                if ($value <= 0) {
                    $this->reject('amount', 'Contract value must be greater than zero.');
                }
                if (Money::minor($data['adjustment_amount']) > 0 && mb_strlen(trim($data['details']['adjustment_reason'] ?? '')) < 10) {
                    $this->reject('details.adjustment_reason', 'Describe the authorization for the additional contract value.');
                }
                if ($record && in_array($record->status, Registry::APPROVED, true) && (Money::minor($data['amount']) !== Money::minor($record->amount) || Money::minor($data['adjustment_amount']) !== Money::minor($record->adjustment_amount)) && mb_strlen(trim($data['details']['adjustment_reason'] ?? '')) < 10) {
                    $this->reject('details.adjustment_reason', 'Changes to an approved contract value require a verified authorization reason.');
                }
                if ($record && $record->billings()->where('status', '!=', 'cancelled')->get()->sum(fn ($billing) => Money::minor($billing->amount)) > $value) {
                    $this->reject('amount', 'Contract value cannot be reduced below its non-cancelled billing schedule.');
                }
                $record ??= new Contract;
            } elseif ($resource === 'billings') {
                $contract = Contract::whereKey($data['contract_id'])->lockForUpdate()->firstOrFail();
                if ($record && $record->contract_id !== $contract->id) {
                    $this->reject('contract_id', 'An existing billing cannot be moved to another contract. Cancel it and create the correct billing.');
                }
                if ($record) {
                    $record = Billing::whereKey($record->id)->lockForUpdate()->firstOrFail();
                    $before = $record->toArray();
                }
                $amount = $data['amount_basis'] === 'percentage' ? (! empty($data['percentage']) ? Money::percentage($this->value($contract), $data['percentage']) : 0) : Money::minor($data['amount'] ?? '0');
                if ($amount <= 0) {
                    $this->reject('amount', 'A billing must have a positive fixed amount or percentage.');
                }
                if ($data['status'] === 'issued' && (! $this->approved($contract) || empty($data['billing_date']))) {
                    $this->reject('status', 'Issue billing only against an approved contract and provide a billing date.');
                }
                if (! empty($data['billing_date']) && ! empty($data['due_date']) && $data['due_date'] < $data['billing_date']) {
                    $this->reject('due_date', 'The due date cannot precede the billing date.');
                }
                $allocated = $record ? $this->billing($record)['received_minor'] : 0;
                if ($allocated > $amount || ($allocated > 0 && $data['status'] !== 'issued')) {
                    $this->reject('amount', 'Reconcile or remove payment allocations before reducing, cancelling, or reverting this billing.');
                }
                $scheduled = $contract->billings()->where('status', '!=', 'cancelled')->when($record, fn ($q) => $q->where('id', '!=', $record->id))->get()->sum(fn ($row) => Money::minor($row->amount));
                if ($data['status'] !== 'cancelled' && $scheduled + $amount > $this->value($contract)) {
                    $this->reject('amount', 'This schedule exceeds the authorized contract value. Record an authorized contract adjustment first.');
                }
                $data['amount'] = Money::decimal($amount);
                $data['percentage'] = $data['amount_basis'] === 'percentage' ? $data['percentage'] : null;
                $record ??= new Billing;
            } else {
                abort(404);
            }
            $record->fill($data)->save();
            $this->audit->record($before ? 'updated' : 'created', $record, $before);

            return $record;
        }, 3);
    }

    public function delete(Model $record): void
    {
        DB::transaction(function () use ($record): void {
            if ($record instanceof Billing) {
                Contract::whereKey($record->contract_id)->lockForUpdate()->firstOrFail();
            }
            $record = $record->newQuery()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            if ($record instanceof Client && $record->contracts()->exists()) {
                $this->reject('record', 'Archive a client with contracts instead of deleting its financial history.');
            }
            if ($record instanceof Contract && (! in_array($record->status, ['draft', 'proposed'], true) || $record->billings()->exists() || $record->payments()->exists() || $record->documents()->exists())) {
                $this->reject('record', 'Only unused drafts or proposals can be deleted. Cancel this contract to retain its ledger.');
            }
            if ($record instanceof Billing && ($record->status !== 'planned' || $record->allocations()->exists() || $record->documents()->exists())) {
                $this->reject('record', 'Only unused planned billing can be deleted. Cancel issued billing through Edit.');
            }
            $this->audit->record('deleted', $record, $record->toArray());
            $record->delete();
        });
    }

    public function recordPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $data['details'] ??= [];
            $contract = Contract::whereKey($data['contract_id'])->lockForUpdate()->firstOrFail();
            $payloadHash = hash_hmac('sha256', json_encode($data, JSON_THROW_ON_ERROR), (string) config('app.key'));
            $existing = Payment::where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                if (! hash_equals($existing->payload_hash, $payloadHash)) {
                    $this->reject('reference', 'This submission key was already used for different payment details.');
                }

                return $existing;
            }
            if (! $this->approved($contract)) {
                $this->reject('contract_id', 'Payments require a verified approved contract.');
            }
            if (Money::minor($data['amount']) <= 0) {
                $this->reject('amount', 'A receipt or opening balance must be greater than zero.');
            }
            if ($data['kind'] === 'opening_balance' && mb_strlen(trim($data['details']['notes'] ?? '')) < 10) {
                $this->reject('details.notes', 'Opening balances require an explicit verification and authorization note. They are not cash receipts.');
            }
            if (! empty($data['corrects_payment_id'])) {
                $original = Payment::whereKey($data['corrects_payment_id'])->lockForUpdate()->firstOrFail();
                if ($original->status !== 'void' || $original->contract_id !== $contract->id || Payment::where('corrects_payment_id', $original->id)->exists()) {
                    $this->reject('corrects_payment_id', 'Choose an uncorrected voided receipt in this contract.');
                }
            }
            $fingerprint = Money::key(json_encode([$contract->id, Money::decimal(Money::minor($data['amount'])), $data['received_date'], $data['method'], $data['kind'], trim($data['details']['transaction_reference'] ?? ''), trim($data['details']['receipt_reference'] ?? '')]));
            if (Payment::where('duplicate_key', $fingerprint)->exists()) {
                if (mb_strlen(trim($data['details']['duplicate_reason'] ?? '')) < 10) {
                    $this->reject('reference', 'A matching payment already exists. Review it, or provide a reason if this is a separate legitimate receipt.');
                }
                $fingerprint = Money::key($fingerprint.$data['idempotency_key']);
            }
            $allocations = $data['allocations'] ?? [];
            unset($data['allocations']);
            $payment = Payment::create([...$data, 'amount' => Money::decimal(Money::minor($data['amount'])), 'duplicate_key' => $fingerprint, 'payload_hash' => $payloadHash, 'status' => 'confirmed', 'recorded_by' => auth()->id()]);
            $this->allocate($payment, $allocations, 'Initial reviewed allocations');
            $this->audit->record('receipt_recorded', $payment);

            return $payment;
        }, 3);
    }

    public function allocate(Payment $payment, array $allocations, string $reason): void
    {
        DB::transaction(function () use ($payment, $allocations, $reason): void {
            Contract::whereKey($payment->contract_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'confirmed') {
                $this->reject('allocations', 'Voided receipts cannot be allocated.');
            }
            $before = $payment->load('allocations')->toArray();
            $total = 0;
            $seen = [];
            foreach ($allocations as $allocation) {
                if (isset($seen[$allocation['billing_id']])) {
                    $this->reject('allocations', 'Each billing may appear only once in an allocation.');
                } $seen[$allocation['billing_id']] = true;
                $billing = Billing::whereKey($allocation['billing_id'])->lockForUpdate()->firstOrFail();
                if ($billing->contract_id !== $payment->contract_id || $billing->status !== 'issued') {
                    $this->reject('allocations', 'Allocate only to issued billings in the same contract.');
                }
                $amount = Money::minor($allocation['amount']);
                $other = $billing->allocations()->where('payment_id', '!=', $payment->id)->whereHas('payment', fn ($q) => $q->where('status', 'confirmed'))->get()->sum(fn ($row) => Money::minor($row->amount));
                if ($amount <= 0 || $amount + $other > Money::minor($billing->amount)) {
                    $this->reject('allocations', 'An allocation must be positive and cannot exceed the billing balance.');
                }
                $total += $amount;
            }
            if ($total > Money::minor($payment->amount)) {
                $this->reject('allocations', 'Allocations cannot exceed the actual payment amount.');
            }
            $payment->allocations()->delete();
            foreach ($allocations as $allocation) {
                $payment->allocations()->create(['billing_id' => $allocation['billing_id'], 'amount' => Money::decimal(Money::minor($allocation['amount']))]);
            }
            $this->audit->record('allocations_reconciled', $payment, $before, $reason);
        }, 3);
    }

    public function void(Payment $payment, string $reason): void
    {
        DB::transaction(function () use ($payment, $reason): void {
            Contract::whereKey($payment->contract_id)->lockForUpdate()->firstOrFail();
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'confirmed') {
                $this->reject('reason', 'This receipt has already been voided.');
            }
            $before = $payment->toArray();
            $payment->update(['status' => 'void', 'duplicate_key' => null]);
            $this->audit->record('receipt_voided', $payment, $before, $reason);
        }, 3);
    }

    public function billing(Billing $billing, ?string $asOf = null): array
    {
        $asOf ??= now()->toDateString();
        $billing->loadMissing('allocations.payment');
        $received = $billing->allocations->filter(fn ($a) => $a->payment->status === 'confirmed' && $a->payment->received_date->toDateString() <= $asOf)->sum(fn ($a) => Money::minor($a->amount));
        $amount = Money::minor($billing->amount);
        $balance = $billing->status === 'cancelled' ? 0 : max(0, $amount - $received);
        $cutoff = min($asOf, now()->toDateString());

        return ['received_minor' => $received, 'balance_minor' => $balance, 'received' => Money::decimal($received), 'balance' => Money::decimal($balance), 'settlement' => $received >= $amount ? 'paid' : ($received > 0 ? 'partially_paid' : 'unpaid'), 'overdue' => $billing->status === 'issued' && $balance > 0 && $billing->due_date && $billing->due_date->toDateString() < $cutoff];
    }

    public function contract(Contract $contract, ?string $asOf = null): array
    {
        $asOf ??= now()->toDateString();
        $contract->loadMissing(['payments', 'billings.allocations.payment']);
        $payments = $contract->payments->filter(fn ($payment) => $payment->status === 'confirmed' && $payment->received_date->toDateString() <= $asOf);
        $cash = $payments->where('kind', 'receipt')->sum(fn ($row) => Money::minor($row->amount));
        $opening = $payments->where('kind', 'opening_balance')->sum(fn ($row) => Money::minor($row->amount));
        $approved = $this->approved($contract, $asOf);
        $billings = $contract->billings->filter(fn ($row) => $row->status !== 'cancelled' && (! $row->billing_date || $row->billing_date->toDateString() <= $asOf));
        $issued = $billings->where('status', 'issued');
        $outstanding = 0;
        $overdue = 0;
        $allocated = 0;
        foreach ($issued as $billing) {
            $summary = $this->billing($billing, $asOf);
            $outstanding += $summary['balance_minor'];
            $allocated += $summary['received_minor'];
            if ($summary['overdue']) {
                $overdue += $summary['balance_minor'];
            }
        }
        $value = $this->value($contract);
        $credits = $cash + $opening;

        return ['approved' => $approved, 'value_minor' => $value, 'cash_minor' => $cash, 'opening_minor' => $opening, 'credits_minor' => $credits, 'remaining_minor' => $approved ? max(0, $value - $credits) : 0, 'overpayment_minor' => max(0, $credits - $value), 'unallocated_minor' => max(0, $credits - $allocated), 'scheduled_minor' => $billings->sum(fn ($b) => Money::minor($b->amount)), 'issued_minor' => $issued->sum(fn ($b) => Money::minor($b->amount)), 'planned_minor' => $billings->where('status', 'planned')->sum(fn ($b) => Money::minor($b->amount)), 'outstanding_minor' => $approved ? $outstanding : 0, 'overdue_minor' => $approved ? $overdue : 0, 'settlement' => $value > 0 && $credits >= $value ? 'paid' : ($credits > 0 ? 'partially_paid' : 'unpaid'), 'percentage' => Money::rate($credits, $value)];
    }
}
