<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Finance\Payment;
use App\Models\Workspace\Project;
use App\Services\Workspace\Finance\Ledger;
use App\Services\Workspace\Finance\Summary;
use App\Services\Workspace\Finance\WorkbookSeedImport;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\FinanceSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class FinanceSeederTest extends TestCase
{
    private function source(): string
    {
        Storage::fake('local');
        Storage::disk('local')->put('source.xlsx', '');
        $path = Storage::disk('local')->path('source.xlsx');
        $sheets = [
            'Projects' => [
                ['Project ID', 'Project / Phase', 'Client', 'Contract Value', 'Received', 'Project Status'],
                ['SYN-FULL', 'Synthetic App phase 1', 'Synthetic Client', '500.00', '150.00', 'Completed'],
                ['SYN-PART', 'Synthetic App phase 2', 'Synthetic Client', '1000.00', '125.00', 'In Progress'],
                ['SYN-UNKNOWN', 'Synthetic proposal', 'Other Synthetic Client', '', '', 'Proposed'],
            ],
            'Billing' => [['Billing ID', 'Project ID', 'Description', 'Amount Due'], ['SYN-ZERO', 'SYN-FULL', '', '0']],
            'Payments' => [['Payment ID', 'Billing ID', 'Amount Received', 'Date Received'], ['', 'SYN-ZERO', '100.00', '']],
        ];
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $book = '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<Relationships>';
        foreach ($sheets as $name => $rows) {
            $index = array_search($name, array_keys($sheets), true) + 1;
            $book .= '<sheet name="'.$name.'" r:id="r'.$index.'"/>';
            $rels .= '<Relationship Id="r'.$index.'" Target="worksheets/sheet'.$index.'.xml"/>';
            $xml = '<worksheet><sheetData>';
            foreach ($rows as $number => $values) {
                $xml .= '<row r="'.($number + 1).'">';
                foreach ($values as $column => $value) {
                    $xml .= '<c r="'.chr(65 + $column).($number + 1).'" t="inlineStr"><is><t>'.htmlspecialchars($value, ENT_XML1).'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', $xml.'</sheetData></worksheet>');
        }
        $zip->addFromString('xl/workbook.xml', $book.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels.'</Relationships>');
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        $zip->close();
        config(['finance.seed_workbook' => $path, 'finance.seed_admin_id' => null, 'finance.seed_received_balances' => false, 'finance.seed_project_aliases' => ['Synthetic App' => 'Synthetic App']]);

        return $path;
    }

    private function enableBalances(): void
    {
        $this->travelTo('2026-12-23 12:00:00');
        config(['finance.seed_received_balances' => true, 'finance.seed_opening_date' => '2026-12-23', 'finance.seed_verification_note' => 'Synthetic owner verified the received totals and confirmed the identified contract is fully paid.', 'finance.seed_fully_paid_references' => ['SYN-FULL']]);
    }

    public function test_seeder_imports_private_reference_data_and_drafts_without_inventing_financial_history(): void
    {
        $this->source();
        User::factory()->administrator()->create();

        $this->seed(FinanceSeeder::class);

        $this->assertDatabaseCount('workspace_clients', 2);
        $this->assertDatabaseCount('workspace_projects', 2);
        $this->assertDatabaseCount('workspace_contracts', 2);
        $this->assertDatabaseCount('workspace_payments', 0);
        $this->assertDatabaseCount('workspace_billings', 0);
        $this->assertSame(['draft'], Contract::pluck('status')->unique()->values()->all());
        $this->assertSame(0, Contract::whereNotNull('approval_date')->count());
        $this->assertSame(0, Project::where('sync_enabled', true)->count());
        $this->assertFalse(Project::firstOrFail()->details['storage_authorized']);
        $import = FinancialImport::firstOrFail();
        $this->assertSame('partial', $import->status);
        $this->assertCount(5, $import->details['rows']);
        $this->assertSame(3, collect($import->details['rows'])->whereNull('imported_id')->count());
        $this->assertStringNotContainsString('Synthetic Client', DB::table('workspace_financial_imports')->value('details'));
        $this->assertFalse(auth()->check());
    }

    public function test_verified_received_totals_and_fully_paid_override_reduce_balances_without_cash_receipts(): void
    {
        $this->source();
        $admin = User::factory()->administrator()->create();
        $this->enableBalances();

        $this->seed(FinanceSeeder::class);

        $contract = Contract::where('reference', 'SYN-FULL')->firstOrFail();
        $metrics = app(Ledger::class)->contract($contract);
        $this->assertSame('completed', $contract->status);
        $this->assertNull($contract->approval_date);
        $this->assertTrue($contract->details['historical_approval_verified']);
        $this->assertSame('2026-12-23', $contract->details['historical_approval_as_of']);
        $this->assertSame(50000, $metrics['credits_minor']);
        $this->assertSame(0, $metrics['remaining_minor']);
        $this->assertSame('100.00', $metrics['percentage']);
        $this->assertSame('paid', $metrics['settlement']);
        $this->assertFalse(app(Ledger::class)->approved($contract, '2026-12-22'));
        $this->assertDatabaseCount('workspace_payments', 2);
        $this->assertSame(0, Payment::where('kind', 'receipt')->count());
        $this->assertSame([$admin->id], Payment::pluck('recorded_by')->unique()->all());
        $this->assertSame(['2026-12-23'], Payment::all()->map(fn ($payment) => $payment->received_date->toDateString())->unique()->values()->all());
        $this->assertArrayNotHasKey('transaction_reference', Payment::firstOrFail()->details);
        $summary = app(Summary::class)->build(['year' => 2026]);
        $this->assertSame('0.00', $summary['totals']['collections']);
        $this->assertSame('625.00', $summary['totals']['opening']);
        $this->assertSame('625.00', collect($summary['projects'])->firstWhere('name', 'Synthetic App')['received']);
        $this->assertSame('875.00', collect($summary['projects'])->firstWhere('name', 'Synthetic App')['balance']);
    }

    public function test_reseeding_existing_import_adds_only_missing_credit_and_preserves_review_edits(): void
    {
        $path = $this->source();
        $admin = User::factory()->administrator()->create();
        $this->seed(FinanceSeeder::class);
        $contract = Contract::where('reference', 'SYN-FULL')->firstOrFail();
        $contract->update(['status' => 'completed', 'approval_date' => '2026-01-01', 'details' => ['notes' => 'Synthetic manually reviewed note']]);
        Payment::factory()->create(['contract_id' => $contract->id, 'amount' => '200.00', 'received_date' => '2026-12-22', 'recorded_by' => $admin->id]);
        $import = FinancialImport::firstOrFail();
        $details = $import->details;
        $details['rows'][3]['data']['details']['notes'] = 'Synthetic saved review edit';
        $import->update(['details' => $details]);
        $this->enableBalances();

        $this->seed(FinanceSeeder::class);

        $opening = $contract->payments()->where('kind', 'opening_balance')->firstOrFail();
        $this->assertSame('300.00', $opening->amount);
        $this->assertSame('Synthetic manually reviewed note', $contract->fresh()->details['notes']);
        $this->assertSame('Synthetic saved review edit', $import->fresh()->details['rows'][3]['data']['details']['notes']);
        $this->assertSame('200.00', app(Summary::class)->build(['year' => 2026])['totals']['collections']);
        $this->assertSame(3, Payment::count());
        $this->assertSame($path, config('finance.seed_workbook'));
    }

    public function test_reruns_do_not_duplicate_or_regenerate_a_voided_opening_balance(): void
    {
        $this->source();
        $admin = User::factory()->administrator()->create();
        $this->enableBalances();
        $this->seed(FinanceSeeder::class);
        $this->actingAs($admin);
        $payment = Payment::firstOrFail();
        app(Ledger::class)->void($payment, 'Synthetic correction after review');
        $contract = Contract::findOrFail($payment->contract_id);
        $contract->update(['details' => [...$contract->details, 'notes' => 'Synthetic manual edit retained']]);

        $this->seed(FinanceSeeder::class);

        $this->assertDatabaseCount('workspace_financial_imports', 1);
        $this->assertDatabaseCount('workspace_contracts', 2);
        $this->assertDatabaseCount('workspace_payments', 2);
        $this->assertSame('void', $payment->fresh()->status);
        $this->assertSame('Synthetic manual edit retained', $contract->fresh()->details['notes']);
        $this->assertAuthenticatedAs($admin);
    }

    public static function invalidVerification(): array
    {
        return ['missing snapshot' => ['finance.seed_opening_date', null], 'future snapshot' => ['finance.seed_opening_date', '2026-12-24'], 'invalid date' => ['finance.seed_opening_date', '2026-02-30'], 'missing authorization' => ['finance.seed_verification_note', ''], 'unknown full-paid reference' => ['finance.seed_fully_paid_references', ['SYN-NOT-IN-SOURCE']]];
    }

    #[DataProvider('invalidVerification')]
    public function test_invalid_opening_authorization_rolls_back_new_import_without_printing_private_values(string $key, mixed $value): void
    {
        $this->source();
        User::factory()->administrator()->create();
        $this->enableBalances();
        config([$key => $value]);

        try {
            $this->seed(FinanceSeeder::class);
            $this->fail('Invalid opening authorization must fail.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Finance seeding failed', $exception->getMessage());
            $this->assertStringNotContainsString('Synthetic', $exception->getMessage());
            $this->assertNull($exception->getPrevious());
        }

        $this->assertDatabaseCount('workspace_contracts', 0);
        $this->assertDatabaseCount('workspace_clients', 0);
        $this->assertDatabaseCount('workspace_projects', 0);
        $this->assertDatabaseCount('workspace_payments', 0);
        $this->assertDatabaseCount('workspace_financial_imports', 0);
        $this->assertFalse(auth()->check());
    }

    public function test_seeder_requires_an_existing_administrator_and_never_creates_one(): void
    {
        $this->source();
        User::factory()->create();

        try {
            $this->seed(FinanceSeeder::class);
            $this->fail('An administrator is required.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('portfolio:admin', $exception->getMessage());
        }

        $this->assertSame(0, User::where('is_admin', true)->count());
        $this->assertDatabaseCount('workspace_financial_imports', 0);
    }

    public function test_automatic_test_seeding_never_loads_a_configured_private_workbook(): void
    {
        $this->source();
        User::factory()->administrator()->create();

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('workspace_financial_imports', 0);
        $this->assertDatabaseCount('workspace_clients', 0);
    }

    public function test_changed_and_cancelled_contracts_remain_pending_instead_of_overwriting_reviewed_terms(): void
    {
        $path = $this->source();
        $this->actingAs(User::factory()->administrator()->create());
        app(WorkbookSeedImport::class)->importDrafts($path);
        Contract::where('reference', 'SYN-FULL')->firstOrFail()->update(['amount' => '750.00']);
        Contract::where('reference', 'SYN-PART')->firstOrFail()->update(['status' => 'cancelled']);
        $this->enableBalances();

        $result = app(WorkbookSeedImport::class)->importDrafts($path);

        $this->assertSame(['posted' => 0, 'pending' => 2], $result['opening']);
        $this->assertDatabaseCount('workspace_payments', 0);
        $this->assertSame('750.00', Contract::where('reference', 'SYN-FULL')->firstOrFail()->amount);
        $this->assertSame('cancelled', Contract::where('reference', 'SYN-PART')->value('status'));
    }

    public function test_historical_approval_needs_an_explicit_flag_valid_date_and_evidence(): void
    {
        $this->travelTo('2026-12-23 12:00:00');
        $this->actingAs(User::factory()->administrator()->create());
        $contract = Contract::factory()->create(['approval_date' => null, 'status' => 'draft']);
        $data = [...$contract->toArray(), 'status' => 'approved', 'details' => ['historical_approval_verified' => true, 'historical_approval_as_of' => 'invalid', 'historical_approval_note' => 'Synthetic owner authorization']];

        $this->put('/admin/workspace/finance/contracts/'.$contract->id, $data)->assertSessionHasErrors('details.historical_approval_as_of');
        $data['details']['historical_approval_as_of'] = '2026-12-23';
        $data['details']['historical_approval_note'] = '';
        $this->put('/admin/workspace/finance/contracts/'.$contract->id, $data)->assertSessionHasErrors('approval_date');
        $this->assertSame('draft', $contract->fresh()->status);
        $data['details']['historical_approval_note'] = 'Synthetic owner authorization';
        $this->put('/admin/workspace/finance/contracts/'.$contract->id, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($contract->fresh()->approval_date);
        $this->assertTrue(app(Ledger::class)->approved($contract->fresh()));
    }
}
