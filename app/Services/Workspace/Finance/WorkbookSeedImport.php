<?php

namespace App\Services\Workspace\Finance;

use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\File;

class WorkbookSeedImport
{
    public function __construct(private XlsxReader $reader, private WorkbookImport $importer, private Registry $registry, private Ledger $ledger, private Audit $audit, private WorkbookOpeningBalances $openings) {}

    /** @return array{review_id: int, existing: bool, created: array{clients: int, projects: int, contracts: int}, pending: int, opening: array{posted: int, pending: int}} */
    public function importDrafts(string $path): array
    {
        $resolved = realpath($path);
        if (! $resolved || ! is_file($resolved) || ! is_readable($resolved) || strtolower(pathinfo($resolved, PATHINFO_EXTENSION)) !== 'xlsx') {
            throw new RuntimeException('The configured private XLSX workbook is not readable.');
        }
        $normalized = strtolower(str_replace('\\', '/', $resolved));
        $publicRoot = strtolower(str_replace('\\', '/', realpath(public_path()) ?: public_path()));
        if (str_starts_with($normalized, rtrim($publicRoot, '/').'/')) {
            throw new RuntimeException('The finance workbook must be stored outside the public directory.');
        }
        Validator::make(['file' => new File($resolved)], ['file' => 'required|file|max:8192|mimes:xlsx,zip'])->validate();
        $hash = hash_file('sha256', $resolved);
        $existing = FinancialImport::where('file_hash', $hash)->first();
        if ($existing) {
            return $this->result($existing, true);
        }
        $sheets = $this->reader->read($resolved);
        if (! hash_equals($hash, hash_file('sha256', $resolved))) {
            throw new RuntimeException('The workbook changed while being read. Retry with an unchanged file.');
        }
        $mapping = $this->importer->mapping($sheets);
        $rows = $this->importer->stage($sheets, $mapping);

        return DB::transaction(function () use ($resolved, $hash, $sheets, $mapping, $rows): array {
            $import = FinancialImport::firstOrCreate(['file_hash' => $hash], ['status' => 'review', 'user_id' => auth()->id(), 'details' => ['name' => basename($resolved), 'sheets' => $sheets, 'mapping' => $mapping, 'rows' => $rows]]);
            $new = $import->wasRecentlyCreated;
            $import = FinancialImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            if (! $new) {
                return $this->result($import, true);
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
                $name = $this->projectName($row['project_name']);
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

            return $this->result($import, false, $created);
        }, 3);
    }

    private function projectName(string $source): string
    {
        foreach (config('finance.seed_project_aliases', []) as $alias => $name) {
            if (preg_match('/(?<![a-z0-9])'.preg_quote($alias, '/').'(?![a-z0-9])/i', $source)) {
                return $name;
            }
        }

        return $source;
    }

    private function result(FinancialImport $import, bool $existing, array $created = ['clients' => 0, 'projects' => 0, 'contracts' => 0]): array
    {
        $opening = $this->openings->apply($import);

        return ['opening' => $opening, 'review_id' => $import->id, 'existing' => $existing, 'created' => $created, 'pending' => collect($import->details['rows'] ?? [])->filter(fn ($row) => empty($row['imported_id']))->count()];
    }
}
