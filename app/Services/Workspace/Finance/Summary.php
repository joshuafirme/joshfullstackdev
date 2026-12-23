<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialSetting;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class Summary
{
    public function __construct(private Ledger $ledger) {}

    public function build(array $filters = []): array
    {
        $year = (int) ($filters['year'] ?? now()->year);
        $from = $filters['from'] ?? $year.'-01-01';
        $to = $filters['to'] ?? $year.'-12-31';
        $asOf = min($to, now()->toDateString());
        if ($from > $to || Carbon::parse($from)->diffInDays(Carbon::parse($to)) > 3660) {
            throw ValidationException::withMessages(['from' => 'Choose a valid reporting period of no more than ten years.']);
        }
        $query = Contract::query()->with(['client:id,name', 'project:id,name,status', 'payments.allocations', 'billings.allocations.payment'])->orderBy('id');
        foreach (['client_id', 'project_id'] as $key) {
            if (! empty($filters[$key])) {
                $query->where($key, $filters[$key]);
            }
        }
        if (! empty($filters['contract_id'])) {
            $query->whereKey($filters['contract_id']);
        }
        $totals = array_fill_keys(['approved', 'proposed', 'collections', 'opening', 'remaining', 'outstanding', 'overdue', 'overpayment', 'unallocated', 'planned', 'issued'], 0);
        $contracts = [];
        $payments = [];
        $billings = [];
        $projects = [];
        $clients = [];
        $monthly = [];
        $annual = [];
        $statuses = ['planned' => 0, 'cancelled' => 0, 'paid' => 0, 'partially_paid' => 0, 'unpaid' => 0];
        $cursor = Carbon::parse($from)->startOfMonth();
        while ($cursor->toDateString() <= $to) {
            $monthly[$cursor->format('Y-m')] = ['period' => $cursor->format('Y-m'), 'actual_minor' => 0, 'scheduled_minor' => 0];
            $cursor->addMonth();
        }
        $query->chunkById(100, function ($batch) use (&$totals, &$contracts, &$payments, &$billings, &$projects, &$clients, &$monthly, &$annual, &$statuses, $from, $to, $asOf): void {
            foreach ($batch as $contract) {
                $metrics = $this->ledger->contract($contract, $asOf);
                $value = $metrics['value_minor'];
                if ($metrics['approved']) {
                    $totals['approved'] += $value;
                }
                if ($contract->status === 'proposed' && (! $contract->proposal_date || $contract->proposal_date->toDateString() <= $asOf)) {
                    $totals['proposed'] += $value;
                }
                foreach (['opening', 'remaining', 'outstanding', 'overdue', 'overpayment', 'unallocated', 'planned', 'issued'] as $key) {
                    $totals[$key] += $metrics[$key.'_minor'];
                }
                $contracts[] = ['id' => $contract->id, 'reference' => $contract->reference, 'title' => $contract->title, 'client_id' => $contract->client_id, 'client' => $contract->client->name, 'project_id' => $contract->project_id, 'project' => $contract->project->name, 'status' => $contract->status, 'approved' => $metrics['approved'], 'amount' => Money::decimal($value), 'received' => Money::decimal($metrics['credits_minor']), 'cash_received' => Money::decimal($metrics['cash_minor']), 'opening' => Money::decimal($metrics['opening_minor']), 'balance' => Money::decimal($metrics['remaining_minor']), 'percentage' => $metrics['percentage']];
                $projectId = $contract->project_id;
                $projects[$projectId] ??= ['id' => $projectId, 'name' => $contract->project->name, 'status' => $contract->project->status, 'value_minor' => 0, 'received_minor' => 0, 'remaining_minor' => 0];
                if ($metrics['approved']) {
                    $projects[$projectId]['value_minor'] += $value;
                    $projects[$projectId]['received_minor'] += $metrics['credits_minor'];
                    $projects[$projectId]['remaining_minor'] += $metrics['remaining_minor'];
                }
                $clients[$contract->client_id] ??= ['id' => $contract->client_id, 'name' => $contract->client->name, 'actual_minor' => 0];
                foreach ($contract->payments as $payment) {
                    if ($payment->status !== 'confirmed' || $payment->received_date->toDateString() > $asOf) {
                        continue;
                    }
                    $date = $payment->received_date->toDateString();
                    $amount = Money::minor($payment->amount);
                    $inPeriod = $date >= $from && $date <= $to;
                    if ($payment->kind === 'receipt' && $inPeriod) {
                        $totals['collections'] += $amount;
                        $period = substr($date, 0, 7);
                        $annual[substr($date, 0, 4)] = ($annual[substr($date, 0, 4)] ?? 0) + $amount;
                        if (isset($monthly[$period])) {
                            $monthly[$period]['actual_minor'] += $amount;
                        } $clients[$contract->client_id]['actual_minor'] += $amount;
                    }
                    if ($inPeriod) {
                        $payments[] = ['id' => $payment->id, 'reference' => $payment->reference, 'client' => $contract->client->name, 'project' => $contract->project->name, 'project_id' => $contract->project_id, 'client_id' => $contract->client_id, 'contract' => $contract->reference, 'date' => $date, 'amount' => $payment->amount, 'method' => $payment->method, 'kind' => $payment->kind, 'allocated' => Money::decimal($payment->allocations->sum(fn ($a) => Money::minor($a->amount)))];
                    }
                }
                foreach ($contract->billings as $billing) {
                    $state = $this->ledger->billing($billing, $asOf);
                    $statuses[in_array($billing->status, ['planned', 'cancelled'], true) ? $billing->status : $state['settlement']]++;
                    if ($billing->status !== 'cancelled' && $billing->due_date && $billing->due_date->toDateString() >= $from && $billing->due_date->toDateString() <= $to && isset($monthly[$billing->due_date->format('Y-m')])) {
                        $monthly[$billing->due_date->format('Y-m')]['scheduled_minor'] += Money::minor($billing->amount);
                    }
                    $billings[] = ['id' => $billing->id, 'reference' => $billing->reference, 'description' => $billing->description, 'client' => $contract->client->name, 'project' => $contract->project->name, 'contract' => $contract->reference, 'contract_id' => $contract->id, 'contract_approved' => $metrics['approved'], 'status' => $billing->status, 'settlement' => $state['settlement'], 'overdue' => $state['overdue'], 'type' => $billing->type, 'date' => $billing->billing_date?->toDateString(), 'due_date' => $billing->due_date?->toDateString(), 'amount' => $billing->amount, 'received' => $state['received'], 'balance' => $state['balance']];
                }
            }
        });
        foreach ($projects as &$project) {
            $project['amount'] = Money::decimal($project['value_minor']);
            $project['received'] = Money::decimal($project['received_minor']);
            $project['balance'] = Money::decimal($project['remaining_minor']);
            $project['percentage'] = Money::rate($project['received_minor'], $project['value_minor']);
        } unset($project);
        ksort($annual);
        $days = FinancialSetting::find(1)?->details['reminder_days'] ?? [3, 7, 14];
        $maxDays = max($days ?: [14]);
        $today = now()->toDateString();
        $upTo = now()->addDays($maxDays)->toDateString();
        $upcoming = array_values(array_filter($billings, fn ($row) => $row['status'] !== 'cancelled' && $row['due_date'] && $row['due_date'] >= $today && $row['due_date'] <= $upTo && Money::minor($row['balance']) > 0));
        $periods = $days;
        sort($periods);
        foreach ($upcoming as &$row) {
            $row['days_until_due'] = (int) Carbon::parse($today)->diffInDays(Carbon::parse($row['due_date']));
            $row['reminder_window'] = collect($periods)->first(fn ($days) => $days >= $row['days_until_due']);
        } unset($row);
        usort($upcoming, fn ($a, $b) => strcmp($a['due_date'], $b['due_date']));

        return ['period' => ['from' => $from, 'to' => $to, 'as_of' => $asOf], 'totals' => collect($totals)->map(fn ($amount) => Money::decimal($amount))->all(), 'contracts' => $contracts, 'projects' => array_values($projects), 'clients' => collect($clients)->map(fn ($row) => [...$row, 'amount' => Money::decimal($row['actual_minor'])])->values()->all(), 'payments' => $payments, 'billings' => $billings, 'monthly' => collect($monthly)->map(fn ($row) => [...$row, 'actual' => Money::decimal($row['actual_minor']), 'scheduled' => Money::decimal($row['scheduled_minor'])])->values()->all(), 'annual' => collect($annual)->map(fn ($amount, $period) => ['period' => (string) $period, 'actual_minor' => $amount, 'amount' => Money::decimal($amount)])->values()->all(), 'billing_statuses' => $statuses, 'upcoming' => array_slice($upcoming, 0, 20), 'overdue' => array_values(array_filter($billings, fn ($row) => $row['overdue'] && $row['contract_approved'])), 'reminder_days' => $days];
    }
}
