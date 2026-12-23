<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Models\Workspace\Finance\Contract;
use App\Services\Workspace\Finance\FinanceData;
use App\Services\Workspace\Finance\Money;
use App\Services\Workspace\Finance\Summary;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = ['monthly_collections', 'annual_collections', 'collections_by_client', 'collections_by_project', 'contract_receivables', 'outstanding_billings', 'overdue_billings', 'proposed_contracts', 'payment_history'];

    public function index(Request $request, FinanceData $data, Summary $summary): Response|StreamedResponse
    {
        Gate::authorize('viewAny', Contract::class);
        $filters = $data->filters($request);
        $request->validate(['report' => 'nullable|in:'.implode(',', self::REPORTS), 'format' => 'nullable|in:csv']);
        $report = $request->input('report', 'monthly_collections');
        $snapshot = $summary->build($filters);
        $rows = $this->rows($report, $snapshot, $filters, $data);
        if (! empty($filters['search'])) {
            $rows = $rows->filter(fn ($row) => mb_stripos(json_encode($row, JSON_UNESCAPED_UNICODE), $filters['search']) !== false)->values();
        }
        if (! empty($filters['sort'])) {
            $sort = $filters['sort'];
            $rows = $rows->sortBy(fn ($row) => in_array($sort, ['amount', 'balance'], true) ? Money::minor($row[$sort] ?? '0') : ($row[$sort] ?? ''), SORT_REGULAR, ($filters['direction'] ?? 'asc') === 'desc')->values();
        }
        $columns = array_keys($rows->first() ?? $this->emptyColumns($report));
        if ($request->input('format') === 'csv') {
            return response()->streamDownload(function () use ($rows, $columns): void {
                $stream = fopen('php://output', 'w');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, $columns, ',', '"', '');
                foreach ($rows as $row) {
                    fputcsv($stream, array_map(function ($value) {
                        $text = is_bool($value) ? ($value ? 'yes' : 'no') : (string) ($value ?? '');

                        return preg_match('/^[=+@\-\t\r\n]/', $text) ? "'".$text : $text;
                    }, array_values($row)), ',', '"', '');
                }
                fclose($stream);
            }, $report.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return Inertia::render('Admin/Finance/Reports', ['report' => $report, 'reports' => self::REPORTS, 'records' => $data->paginate($rows, $request), 'columns' => $columns, 'filters' => $filters, 'options' => $data->options(), 'period' => $snapshot['period'], 'totals' => $snapshot['totals']]);
    }

    private function rows(string $report, array $snapshot, array $filters, FinanceData $data): Collection
    {
        if ($report === 'monthly_collections') {
            return collect($snapshot['monthly'])->map(fn ($row) => ['period' => $row['period'], 'amount' => Money::decimal($row['actual_minor']), 'scheduled' => Money::decimal($row['scheduled_minor'])]);
        }
        if ($report === 'annual_collections') {
            return collect($snapshot['annual'])->map(fn ($row) => ['period' => $row['period'], 'amount' => Money::decimal($row['actual_minor'])]);
        }
        if ($report === 'collections_by_client') {
            return collect($snapshot['clients'])->map(fn ($row) => ['client' => $row['name'], 'amount' => Money::decimal($row['actual_minor'])]);
        }
        if ($report === 'collections_by_project') {
            return collect($snapshot['payments'])->where('kind', 'receipt')->groupBy('project_id')->map(fn ($rows) => ['project' => $rows->first()['project'], 'amount' => Money::decimal($rows->sum(fn ($row) => Money::minor($row['amount'])))])->values();
        }
        if ($report === 'payment_history') {
            $periodFilters = [...$filters, 'from' => $snapshot['period']['from'], 'to' => $snapshot['period']['to']];

            return $data->rows('payments', $periodFilters)->map(fn ($row) => ['reference' => $row['reference'], 'date' => $row['date'], 'client' => $row['contract']['client']['name'], 'project' => $row['contract']['project']['name'], 'contract' => $row['contract']['reference'], 'kind' => $row['kind'], 'status' => $row['status'], 'method' => $row['method'], 'amount' => $row['amount'], 'unallocated' => $row['balance']]);
        }
        if (in_array($report, ['contract_receivables', 'proposed_contracts'], true)) {
            return collect($snapshot['contracts'])->filter(fn ($row) => $report === 'proposed_contracts' ? $row['status'] === 'proposed' : $row['approved'])->map(fn ($row) => array_intersect_key($row, array_flip(['reference', 'title', 'client', 'project', 'status', 'amount', 'cash_received', 'opening', 'received', 'balance'])))->values();
        }

        return collect($snapshot['billings'])->filter(fn ($row) => $report === 'overdue_billings' ? ($row['overdue'] && $row['contract_approved']) : ($row['status'] === 'issued' && $row['contract_approved'] && Money::minor($row['balance']) > 0 && (! $row['date'] || $row['date'] <= $snapshot['period']['as_of'])))->map(fn ($row) => array_intersect_key($row, array_flip(['reference', 'description', 'client', 'project', 'contract', 'status', 'settlement', 'date', 'due_date', 'amount', 'received', 'balance'])))->values();
    }

    private function emptyColumns(string $report): array
    {
        return in_array($report, ['monthly_collections', 'annual_collections'], true) ? ['period' => '', 'amount' => ''] : ['reference' => '', 'amount' => ''];
    }
}
