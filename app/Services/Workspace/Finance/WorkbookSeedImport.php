<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class WorkbookSeedImport
{
    public function __construct(private WorkbookImport $importer, private Registry $registry, private Ledger $ledger, private Audit $audit, private WorkbookOpeningBalances $openings) {}

    /** @return array{review_id: int, existing: bool, created: array{clients: int, projects: int, contracts: int}, pending: int, opening: array{posted: int, pending: int}} */
    public function importSnapshot(array $snapshot): array
    {
        $snapshot = Validator::make($snapshot, [
            'version' => 'required|integer|in:1',
            'source_sha256' => 'required|string|regex:/^[a-f0-9]{64}$/D',
            'sheets' => 'required|array:Projects,Billing,Payments',
            'sheets.Projects' => 'required|array|max:2030',
            'sheets.Billing' => 'sometimes|array|max:2030',
            'sheets.Payments' => 'sometimes|array|max:2030',
            'sheets.*.*.number' => 'required|integer|min:1',
            'sheets.*.*.cells' => 'required|array|max:50',
            'sheets.*.*.cells.*.value' => 'present|string',
            'sheets.*.*.cells.*.formula' => 'required|boolean',
            'project_aliases' => 'present|array',
            'project_aliases.*' => 'required|string|max:255',
            'opening' => 'present|array:enabled,date,note,fully_paid',
            'opening.enabled' => 'required|boolean',
        ])->validate();
        $hash = $snapshot['source_sha256'];
        $sheets = $snapshot['sheets'];
        $opening = $snapshot['opening'];
        $aliases = $snapshot['project_aliases'];
        $existing = FinancialImport::where('file_hash', $hash)->first();
        if ($existing) {
            return $this->result($existing, true, $opening);
        }
        $mapping = $this->importer->mapping($sheets);
        $rows = $this->importer->stage($sheets, $mapping);

        return DB::transaction(function () use ($hash, $sheets, $mapping, $rows, $opening, $aliases): array {
            $import = FinancialImport::firstOrCreate(['file_hash' => $hash], ['status' => 'review', 'user_id' => auth()->id(), 'details' => ['name' => 'Private finance seed snapshot', 'sheets' => $sheets, 'mapping' => $mapping, 'rows' => $rows]]);
            $new = $import->wasRecentlyCreated;
            $import = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            if (! $new) {
                return $this->result($import, true, $opening);
            }
            $created = ['clients' => 0, 'projects' => 0, 'contracts' => 0];
            $projects = Project::all();
            foreach ($rows as &$row) {
                $row['selected'] = false;
                if ($row['kind'] !== 'contracts') {
                    continue;
                }
                $existingContract = Contract::where('reference', $row['data']['reference'])->first();
                if ($existingContract) {
                    $row['data']['client_id'] = $existingContract->client_id;
                    $row['data']['project_id'] = $existingContract->project_id;
                    $row['warnings'][] = 'This contract reference already exists. Seeding will not overwrite it; reconcile the duplicate in this review.';

                    continue;
                }
                $names = Validator::make(['client_name' => $row['client_name'], 'project_name' => $row['project_name']], ['client_name' => 'required|string|max:255', 'project_name' => 'required|string|max:255']);
                if ($names->fails()) {
                    continue;
                }
                $client = Client::where('name_key', Money::key($row['client_name']))->first();
                if (! $client) {
                    $client = $this->ledger->save('clients', ['name' => $row['client_name'], 'status' => 'active', 'details' => []]);
                    $created['clients']++;
                }
                $name = $this->projectName($row['project_name'], $aliases);
                $project = $projects->first(fn (Project $candidate) => Money::key($candidate->name) === Money::key($name));
                if (! $project) {
                    $project = Project::create(['name' => $name, 'status' => 'active', 'priority' => 'normal', 'sync_enabled' => false, 'details' => ['storage_authorized' => false]]);
                    $projects->push($project);
                    $created['projects']++;
                    $this->audit->record('import_project_created', $project, [], 'Explicit FinanceSeeder execution; project synchronization remains disabled.');
                }
                $row['data']['client_id'] = $client->id;
                $row['data']['project_id'] = $project->id;
                $row['create_client'] = false;
                $row['create_project'] = false;
                $row['data']['status'] = 'draft';
                $row['data']['details']['notes'] = trim(($row['data']['details']['notes'] ?? '')."\nSource workbook lifecycle: ".($row['source_status'] ?: 'not supplied').'. Imported as draft pending approval verification. Private import review #'.$import->id.'.');
                $validation = Validator::make($row['data'], $this->registry->rules('contracts'));
                $row['selected'] = ! $validation->fails() && Money::minor($row['data']['amount']) > 0;
            } unset($row);
            $rows = $this->importer->preview($rows);
            $details = $import->details;
            $details['rows'] = $rows;
            $details['reference_data_authorization'] = 'Explicit FinanceSeeder execution imports reference data and validated draft contracts only. Approval, billing, and payment entries require private review.';
            $import->update(['details' => $details]);
            $edits = collect($rows)->map(fn ($row) => array_intersect_key($row, array_flip(['id', 'data', 'client_name', 'project_name', 'create_client', 'create_project', 'contract_reference', 'billing_reference', 'selected'])))->all();
            $created['contracts'] = $this->importer->commit($import, $edits, 'Explicit FinanceSeeder execution authorized importing source clients/projects and validated draft contracts. No payments, opening balances, or approvals are inferred.');
            $import->refresh();
            $this->audit->record('workbook_seeded', $import, [], 'Private workbook seeding completed; unresolved source rows remain in review.');

            return $this->result($import, false, $opening, $created);
        }, 3);
    }

    private function projectName(string $source, array $aliases): string
    {
        foreach ($aliases as $alias => $name) {
            if (preg_match('/(?<![a-z0-9])'.preg_quote($alias, '/').'(?![a-z0-9])/i', $source)) {
                return $name;
            }
        }

        return $source;
    }

    private function result(FinancialImport $import, bool $existing, array $openingSettings, array $created = ['clients' => 0, 'projects' => 0, 'contracts' => 0]): array
    {
        $opening = $this->openings->apply($import, $openingSettings);

        return ['opening' => $opening, 'review_id' => $import->id, 'existing' => $existing, 'created' => $created, 'pending' => collect($import->details['rows'] ?? [])->filter(fn ($row) => empty($row['imported_id']))->count()];
    }
}
