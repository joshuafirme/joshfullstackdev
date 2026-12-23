<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\Finance\FinanceRecordRequest;
use App\Models\Workspace\Finance\FinancialAuditLog;
use App\Services\Workspace\Finance\FinanceData;
use App\Services\Workspace\Finance\Ledger;
use App\Services\Workspace\Finance\Registry;
use App\Services\Workspace\Finance\Summary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

abstract class RecordsController extends Controller
{
    protected string $resource;

    public function index(Request $request, Registry $registry, FinanceData $data): Response
    {
        Gate::authorize('viewAny', $registry->get($this->resource)['model']);
        $filters = $data->filters($request);

        return Inertia::render('Admin/Finance/Records', ['resource' => $this->resource, 'definition' => $registry->publicDefinition($this->resource), 'records' => $data->paginate($data->rows($this->resource, $filters), $request), 'filters' => $filters, 'options' => $data->options()]);
    }

    public function create(Request $request, Registry $registry, FinanceData $data): Response
    {
        Gate::authorize('create', $registry->get($this->resource)['model']);

        return Inertia::render('Admin/Finance/Edit', ['resource' => $this->resource, 'definition' => $registry->publicDefinition($this->resource), 'record' => null, 'prefill' => $request->only(['client_id', 'project_id', 'contract_id']), 'options' => $data->options()]);
    }

    public function edit(int $id, Registry $registry, FinanceData $data): Response
    {
        $record = $registry->get($this->resource)['model']::findOrFail($id);
        Gate::authorize('update', $record);

        return Inertia::render('Admin/Finance/Edit', ['resource' => $this->resource, 'definition' => $registry->publicDefinition($this->resource), 'record' => $record, 'prefill' => [], 'options' => $data->options()]);
    }

    public function store(FinanceRecordRequest $request, Registry $registry, Ledger $ledger): RedirectResponse
    {
        Gate::authorize('create', $registry->get($this->resource)['model']);
        $record = $ledger->save($this->resource, $request->validated());

        return redirect()->route('finance.'.$this->resource.'.show', $record->id)->with('success', 'Financial record created.');
    }

    public function update(FinanceRecordRequest $request, int $id, Registry $registry, Ledger $ledger): RedirectResponse
    {
        $record = $registry->get($this->resource)['model']::findOrFail($id);
        Gate::authorize('update', $record);
        $ledger->save($this->resource, $request->validated(), $record);

        return redirect()->route('finance.'.$this->resource.'.show', $record->id)->with('success', 'Financial record updated.');
    }

    public function destroy(int $id, Registry $registry, Ledger $ledger): RedirectResponse
    {
        $record = $registry->get($this->resource)['model']::findOrFail($id);
        Gate::authorize('delete', $record);
        $ledger->delete($record);

        return redirect()->route('finance.'.$this->resource.'.index')->with('success', 'Unused financial record deleted.');
    }

    public function show(int $id, Registry $registry, FinanceData $data, Summary $summary): Response
    {
        $record = $registry->get($this->resource)['model']::findOrFail($id);
        Gate::authorize('view', $record);
        if ($this->resource === 'contracts') {
            $record->load(['client:id,name', 'project:id,name', 'billings.allocations.payment', 'payments', 'documents']);
        }
        if ($this->resource === 'billings') {
            $record->load(['contract.client:id,name', 'contract.project:id,name', 'allocations.payment', 'documents']);
        }
        $filters = $this->resource === 'clients' ? ['client_id' => $id] : ['contract_id' => $this->resource === 'contracts' ? $id : $record->contract_id];
        $context = ['contracts' => $data->rows('contracts', $filters), 'billings' => $data->rows('billings', $filters), 'payments' => $data->rows('payments', $filters)];

        return Inertia::render('Admin/Finance/Show', ['resource' => $this->resource, 'definition' => $registry->publicDefinition($this->resource), 'record' => $data->present($this->resource, $record), 'context' => $context, 'summary' => $summary->build($filters), 'audit' => FinancialAuditLog::with('user:id,name')->where('record_type', $record->getMorphClass())->where('record_id', $record->id)->latest('id')->limit(30)->get()]);
    }
}
