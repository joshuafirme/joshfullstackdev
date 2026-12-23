<?php

namespace App\Http\Controllers\Workspace\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Workspace\Finance\ImportCommitRequest;
use App\Http\Requests\Workspace\Finance\ImportMappingRequest;
use App\Models\Workspace\Finance\FinancialImport;
use App\Services\Workspace\Finance\FinanceData;
use App\Services\Workspace\Finance\Registry;
use App\Services\Workspace\Finance\WorkbookImport;
use App\Services\Workspace\Finance\XlsxReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', FinancialImport::class);

        return Inertia::render('Admin/Finance/Imports', ['imports' => FinancialImport::latest('id')->paginate(20)->through(fn ($row) => ['id' => $row->id, 'name' => $row->details['name'] ?? 'Workbook', 'status' => $row->status, 'created_at' => $row->created_at, 'confirmed_at' => $row->confirmed_at])]);
    }

    public function store(Request $request, XlsxReader $reader, WorkbookImport $service): RedirectResponse
    {
        Gate::authorize('create', FinancialImport::class);
        $request->validate(['file' => 'required|file|max:8192|extensions:xlsx|mimes:xlsx,zip']);
        $file = $request->file('file');
        $hash = hash_file('sha256', $file->getPathname());
        $existing = FinancialImport::where('file_hash', $hash)->first();
        if ($existing) {
            return redirect()->route('finance.imports.show', $existing)->with('success', 'This workbook already has a review. Existing imported rows cannot be imported again.');
        }
        $sheets = $reader->read($file->getPathname());
        $mapping = $service->mapping($sheets);
        $rows = $service->preview($service->stage($sheets, $mapping));
        $import = FinancialImport::firstOrCreate(['file_hash' => $hash], ['status' => 'review', 'user_id' => $request->user()->id, 'details' => ['name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'sheets' => $sheets, 'mapping' => $mapping, 'rows' => $rows]]);

        return redirect()->route('finance.imports.show', $import)->with('success', 'Workbook staged privately. No financial records were imported.');
    }

    public function show(FinancialImport $import, FinanceData $data, Registry $registry): Response
    {
        Gate::authorize('view', $import);
        $details = $import->details;

        return Inertia::render('Admin/Finance/Import', ['import' => $import, 'mapping_fields' => WorkbookImport::FIELDS, 'definitions' => collect(['contracts', 'billings', 'payments'])->mapWithKeys(fn ($kind) => [$kind => $registry->publicDefinition($kind)]), 'options' => $data->options(), 'headers' => collect($details['sheets'])->map(fn ($rows) => array_slice($rows, 0, 30))->all()]);
    }

    public function map(FinancialImport $import, ImportMappingRequest $request, WorkbookImport $service): RedirectResponse
    {
        Gate::authorize('update', $import);
        DB::transaction(function () use ($import, $request, $service): void {
            $locked = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            $details = $locked->details;
            abort_if(collect($details['rows'])->contains(fn ($row) => ! empty($row['imported_id'])), 409, 'Mapping is locked after any rows have been imported.');
            $details['mapping'] = $request->validated('mapping');
            $details['rows'] = $service->preview($service->stage($details['sheets'], $details['mapping']));
            $locked->update(['details' => $details]);
        });

        return redirect()->route('finance.imports.show', $import)->with('success', 'Column mapping applied. Review all staged rows.');
    }

    public function confirm(FinancialImport $import, ImportCommitRequest $request, WorkbookImport $service): RedirectResponse
    {
        Gate::authorize('update', $import);
        if ($request->boolean('review_only')) {
            DB::transaction(function () use ($import, $request, $service): void {
                $locked = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
                $details = $locked->details;
                $details['rows'] = $service->review($locked, $request->validated('rows'));
                $locked->update(['details' => $details]);
            });

            return redirect()->route('finance.imports.show', $import)->with('success', 'Review saved and validation refreshed. Nothing has been imported.');
        }
        $count = $service->commit($import, $request->validated('rows'), $request->validated('reason'));

        return redirect()->route('finance.imports.show', $import)->with('success', $count.' reviewed records imported. Unselected and previously imported rows were left unchanged.');
    }
}
