<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\Finance\AllocationRequest;
use App\Http\Requests\Workspace\Finance\PaymentRequest;
use App\Models\Workspace\Finance\FinancialAuditLog;
use App\Models\Workspace\Finance\Payment;
use App\Services\Workspace\Finance\FinanceData;
use App\Services\Workspace\Finance\Ledger;
use App\Services\Workspace\Finance\Registry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request, Registry $registry, FinanceData $data): Response
    {
        Gate::authorize('viewAny', Payment::class);
        $filters = $data->filters($request);

        return Inertia::render('Admin/Finance/Records', ['resource' => 'payments', 'definition' => $registry->publicDefinition('payments'), 'records' => $data->paginate($data->rows('payments', $filters), $request), 'filters' => $filters, 'options' => $data->options()]);
    }

    public function create(Request $request, Registry $registry, FinanceData $data): Response
    {
        Gate::authorize('create', Payment::class);
        $prefill = [...$request->only(['contract_id', 'corrects_payment_id']), 'idempotency_key' => (string) Str::uuid()];

        return Inertia::render('Admin/Finance/Edit', ['resource' => 'payments', 'definition' => $registry->publicDefinition('payments'), 'record' => null, 'prefill' => $prefill, 'options' => $data->options()]);
    }

    public function store(PaymentRequest $request, Ledger $ledger): RedirectResponse
    {
        Gate::authorize('create', Payment::class);
        $payment = $ledger->recordPayment($request->validated());

        return redirect()->route('finance.payments.show', $payment->id)->with('success', 'Payment recorded. Cash and opening balances are reported separately.');
    }

    public function show(Payment $payment, Registry $registry, FinanceData $data): Response
    {
        Gate::authorize('view', $payment);
        $payment->load(['contract.client:id,name', 'contract.project:id,name', 'allocations.billing', 'documents', 'recorder:id,name']);

        return Inertia::render('Admin/Finance/Payment', ['payment' => $data->present('payments', $payment), 'options' => $data->options(), 'audit' => FinancialAuditLog::with('user:id,name')->where('record_type', $payment->getMorphClass())->where('record_id', $payment->id)->latest('id')->get()]);
    }

    public function allocate(Payment $payment, AllocationRequest $request, Ledger $ledger): RedirectResponse
    {
        Gate::authorize('reconcile', $payment);
        $ledger->allocate($payment, $request->validated('allocations'), $request->validated('reason'));

        return redirect()->route('finance.payments.show', $payment->id)->with('success', 'Payment allocations reconciled.');
    }

    public function void(Payment $payment, Request $request, Ledger $ledger): RedirectResponse
    {
        Gate::authorize('update', $payment);
        $data = $request->validate(['reason' => 'required|string|min:10|max:2000']);
        $ledger->void($payment, $data['reason']);

        return redirect()->route('finance.payments.show', $payment->id)->with('success', 'Receipt voided. Its original record and allocations remain in the audit history.');
    }
}
