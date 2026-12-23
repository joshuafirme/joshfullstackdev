<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialAuditLog;
use App\Models\Workspace\Finance\FinancialSetting;
use App\Models\Workspace\Project;
use App\Services\Workspace\Finance\Audit;
use App\Services\Workspace\Finance\FinanceData;
use App\Services\Workspace\Finance\Summary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, FinanceData $data, Summary $summary): Response
    {
        Gate::authorize('viewAny', Contract::class);
        $filters = $data->filters($request);

        return Inertia::render('Admin/Finance/Dashboard', ['summary' => $summary->build($filters), 'filters' => $filters, 'options' => $data->options(), 'recent' => FinancialAuditLog::latest('id')->limit(8)->get(['id', 'record_type', 'record_id', 'action', 'created_at']), 'quotations' => $data->query('contracts', $filters)->whereIn('status', ['draft', 'proposed'])->limit(6)->get(['id', 'reference', 'title', 'status', 'amount', 'created_at'])]);
    }

    public function project(Project $project, Request $request, FinanceData $data, Summary $summary): Response
    {
        Gate::authorize('view', $project);
        $filters = [...$data->filters($request), 'project_id' => $project->id];

        return Inertia::render('Admin/Finance/Project', ['project' => $project->only('id', 'name', 'status'), 'summary' => $summary->build($filters), 'filters' => $filters, 'options' => $data->options()]);
    }

    public function reminders(Request $request, Audit $audit): RedirectResponse
    {
        Gate::authorize('manage-finance');
        $data = $request->validate(['reminder_days' => 'required|array|min:1|max:8', 'reminder_days.*' => 'required|integer|distinct|min:1|max:90']);
        DB::transaction(function () use ($data, $audit): void {
            $setting = FinancialSetting::find(1);
            $before = $setting?->toArray() ?? [];
            $setting = FinancialSetting::updateOrCreate(['id' => 1], ['details' => $data]);
            $audit->record('reminders_updated', $setting, $before, 'Updated in-app reminder lead times');
        });

        return redirect()->route('finance.dashboard')->with('success', 'In-app reminder periods saved.');
    }
}
