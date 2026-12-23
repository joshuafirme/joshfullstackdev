<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\Payment;
use App\Models\Workspace\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FinanceData
{
    public function __construct(private Ledger $ledger, private Registry $registry) {}

    public function filters(Request $request): array
    {
        return $request->validate(['search' => 'nullable|string|max:200', 'client_id' => 'nullable|integer|exists:workspace_clients,id', 'project_id' => 'nullable|integer|exists:workspace_projects,id', 'contract_id' => 'nullable|integer|exists:workspace_contracts,id', 'status' => 'nullable|string|max:40', 'year' => 'nullable|integer|min:2000|max:2100', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'sort' => 'nullable|in:reference,title,date,amount,balance,status', 'direction' => 'nullable|in:asc,desc']);
    }

    public function options(): array
    {
        return [
            'clients' => Client::orderBy('id')->get(['id', 'name']), 'projects' => Project::orderBy('id')->get(['id', 'name']),
            'contracts' => Contract::with(['client:id,name', 'project:id,name'])->orderByDesc('id')->get()->map(fn ($row) => ['id' => $row->id, 'name' => $row->reference.' / '.$row->title, 'client_id' => $row->client_id, 'project_id' => $row->project_id, 'amount' => Money::decimal($this->ledger->value($row)), 'status' => $row->status]),
            'billings' => Billing::with('allocations.payment')->where('status', 'issued')->orderBy('id')->get()->map(fn ($row) => ['id' => $row->id, 'contract_id' => $row->contract_id, 'name' => $row->reference.' / '.$row->description, 'balance' => $this->ledger->billing($row)['balance']]),
            'voided_payments' => Payment::where('status', 'void')->orderByDesc('id')->get(['id', 'reference', 'contract_id'])->map(fn ($row) => ['id' => $row->id, 'name' => $row->reference, 'contract_id' => $row->contract_id]),
        ];
    }

    public function query(string $resource, array $filters): Builder
    {
        $model = $this->registry->get($resource)['model'];
        $query = $model::query();
        if ($resource === 'clients') {
            $query->withCount('contracts');
            if (! empty($filters['project_id']) || ! empty($filters['contract_id'])) {
                $query->whereHas('contracts', function (Builder $contracts) use ($filters): void {
                    if (! empty($filters['project_id'])) {
                        $contracts->where('project_id', $filters['project_id']);
                    }
                    if (! empty($filters['contract_id'])) {
                        $contracts->whereKey($filters['contract_id']);
                    }
                });
            }
            if (! empty($filters['client_id'])) {
                $query->whereKey($filters['client_id']);
            }
        } else {
            $scope = function ($q) use ($filters): void {
                foreach (['client_id', 'project_id'] as $field) {
                    if (! empty($filters[$field])) {
                        $q->where($field, $filters[$field]);
                    }
                }
                if (! empty($filters['contract_id'])) {
                    $q->whereKey($filters['contract_id']);
                }
            };
            if ($resource === 'contracts') {
                $scope($query);
                $query->with(['client:id,name', 'project:id,name', 'billings.allocations.payment', 'payments']);
            } else {
                $query->whereHas('contract', $scope)->with(['contract.client:id,name', 'contract.project:id,name', 'allocations'.($resource === 'billings' ? '.payment' : '')]);
            }
        }
        if (! empty($filters['status']) && in_array($filters['status'], array_merge(Registry::CONTRACT_STATUSES, ['active', 'inactive', 'planned', 'issued', 'confirmed', 'void']), true)) {
            $query->where('status', $filters['status']);
        }
        $date = match ($resource) {
            'payments' => 'received_date', 'billings' => 'billing_date', 'contracts' => 'proposal_date', default => null
        };
        if ($date) {
            if (! empty($filters['year']) && empty($filters['from']) && empty($filters['to'])) {
                $query->whereYear($date, $filters['year']);
            }
            foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
                if (! empty($filters[$key])) {
                    $query->whereDate($date, $operator, $filters[$key]);
                }
            }
        }

        return $query->orderByDesc('id');
    }

    public function present(string $resource, Model $record): array
    {
        $row = $record->toArray();
        $row['title'] = $resource === 'clients' ? $record->name : ($resource === 'billings' ? $record->description : ($resource === 'contracts' ? $record->title : $record->reference));
        $row['reference'] = $record->reference ?? 'Client '.$record->id;
        $row['date'] = match ($resource) {
            'payments' => $record->received_date?->toDateString(), 'billings' => $record->due_date?->toDateString(), 'contracts' => $record->proposal_date?->toDateString(), default => $record->created_at?->toDateString()
        };
        if ($resource === 'contracts') {
            $metrics = $this->ledger->contract($record);
            $row['metrics'] = $metrics;
            $row['amount'] = Money::decimal($metrics['value_minor']);
            $row['received'] = Money::decimal($metrics['credits_minor']);
            $row['balance'] = Money::decimal($metrics['remaining_minor']);
        } elseif ($resource === 'billings') {
            $row['metrics'] = $this->ledger->billing($record);
            $row['received'] = $row['metrics']['received'];
            $row['balance'] = $row['metrics']['balance'];
        } elseif ($resource === 'payments') {
            $allocated = $record->status === 'confirmed' ? $record->allocations->sum(fn ($a) => Money::minor($a->amount)) : 0;
            $row['allocated'] = Money::decimal($allocated);
            $row['balance'] = Money::decimal($record->status === 'confirmed' ? Money::minor($record->amount) - $allocated : 0);
        }

        return $row;
    }

    public function rows(string $resource, array $filters): Collection
    {
        $rows = $this->query($resource, $filters)->get()->map(fn ($record) => $this->present($resource, $record));
        if (! empty($filters['search'])) {
            $rows = $rows->filter(fn ($row) => mb_stripos(json_encode($row, JSON_UNESCAPED_UNICODE), $filters['search']) !== false);
        }
        $sort = $filters['sort'] ?? 'date';
        $descending = ($filters['direction'] ?? 'desc') === 'desc';

        return $rows->sortBy(fn ($row) => in_array($sort, ['amount', 'balance'], true) ? Money::minor($row[$sort] ?? '0') : mb_strtolower((string) ($row[$sort] ?? '')), SORT_REGULAR, $descending)->values();
    }

    public function paginate(Collection $rows, Request $request): LengthAwarePaginator
    {
        $page = max(1, $request->integer('page', 1));

        return new LengthAwarePaginator($rows->slice(($page - 1) * 20, 20)->values(), $rows->count(), 20, $page, ['path' => $request->url(), 'query' => $request->query()]);
    }
}
