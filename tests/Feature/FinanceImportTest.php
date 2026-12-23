<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Finance\Payment;
use App\Services\Workspace\Finance\XlsxReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ZipArchive;

class FinanceImportTest extends TestCase
{
    private function workbook(array $sheets, bool $unsafe = false): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'finance-test-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $book = '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        $rels = '<Relationships>';
        $index = 0;
        foreach ($sheets as $name => $rows) {
            $index++;
            $book .= '<sheet name="'.$name.'" r:id="r'.$index.'"/>';
            $rels .= '<Relationship Id="r'.$index.'" Target="worksheets/sheet'.$index.'.xml"/>';
            $xml = '<worksheet><sheetData>';
            foreach ($rows as $number => $values) {
                $xml .= '<row r="'.($number + 1).'">';
                foreach ($values as $column => $value) {
                    $ref = chr(65 + $column).($number + 1);
                    $xml .= is_array($value) ? '<c r="'.$ref.'"><f>SUM(A1)</f><v>'.$value['cached'].'</v></c>' : '<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1).'</t></is></c>';
                } $xml .= '</row>';
            }
            $xml .= '</sheetData></worksheet>';
            $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', $xml);
        }
        $zip->addFromString('xl/workbook.xml', ($unsafe ? '<!DOCTYPE workbook [<!ENTITY secret SYSTEM "file:///not-allowed">]>' : '').$book.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $rels.'</Relationships>');
        $zip->addFromString('[Content_Types].xml', '<Types/>');
        for ($entry = 0; $entry < $zip->numFiles; $entry++) {
            $zip->setMtimeName($zip->getNameIndex($entry), 1700000000);
        } $zip->close();

        return new UploadedFile($path, 'synthetic-finance.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function sheets(): array
    {
        return ['Projects' => [['Project ID', 'Project Name', 'Client', 'Contract Value', 'Received', 'Project Status'], ['SYN-C1', 'Synthetic project', 'Synthetic client', '10000.00', '9000.00', 'Completed']], 'Billing' => [['Billing ID', 'Project ID', 'Description', 'Amount Due', 'Due Date', 'Payment Status'], ['SYN-B1', 'SYN-C1', 'Synthetic milestone', '5000.00', '', 'Unpaid'], ['SYN-ZERO', 'SYN-C1', 'Synthetic inconsistent milestone', '0', '', 'Paid']], 'Payments' => [['Payment ID', 'Billing ID', 'Amount Received', 'Received Date', 'Payment Method'], ['SYN-P1', 'SYN-B1', '2500.00', '', 'Bank Transfer']]];
    }

    private function upload(): FinancialImport
    {
        $this->actingAs(User::factory()->administrator()->create());
        $this->post('/admin/workspace/finance/imports', ['file' => $this->workbook($this->sheets())])->assertRedirect()->assertSessionHasNoErrors();

        return FinancialImport::firstOrFail();
    }

    private function edits(FinancialImport $import): array
    {
        return collect($import->details['rows'])->map(fn ($row) => array_intersect_key($row, array_flip(['id', 'data', 'client_name', 'project_name', 'create_client', 'create_project', 'contract_reference', 'billing_reference', 'selected'])))->all();
    }

    private function verifiedRows(FinancialImport $import): array
    {
        $rows = $this->edits($import);
        foreach ($rows as &$row) {
            if ($row['data']['reference'] === 'SYN-ZERO') {
                continue;
            } $row['selected'] = true;
            if ($row['id'] === 'Projects:2') {
                $row['create_client'] = true;
                $row['create_project'] = true;
                $row['data']['status'] = 'approved';
                $row['data']['approval_date'] = now()->toDateString();
            }
            if ($row['id'] === 'Billing:2') {
                $row['data']['status'] = 'issued';
                $row['data']['billing_date'] = now()->toDateString();
            }
            if ($row['id'] === 'Payments:2') {
                $row['data']['received_date'] = now()->toDateString();
            }
        } unset($row);

        return $rows;
    }

    public function test_upload_only_stages_encrypted_data_and_exposes_reconciliation_issues(): void
    {
        $import = $this->upload();
        $rows = collect($import->details['rows']);
        $this->assertDatabaseCount('workspace_contracts', 0);
        $this->assertDatabaseCount('workspace_payments', 0);
        $this->assertSame('draft', $rows[0]['data']['status']);
        $this->assertStringContainsString('does not reconcile', implode(' ', $rows[0]['warnings']));
        $zero = $rows->firstWhere('data.reference', 'SYN-ZERO');
        $this->assertStringContainsString('Zero amount', implode(' ', $zero['warnings']));
        $payment = $rows->firstWhere('kind', 'payments');
        $this->assertStringContainsString('received date', strtolower(implode(' ', $payment['errors'])));
        $this->assertStringNotContainsString('Synthetic client', DB::table('workspace_financial_imports')->value('details'));
        $this->get('/admin/workspace/finance/imports/'.$import->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertInertia(fn (Assert $page) => $page->component('Admin/Finance/Import'));
    }

    public function test_repeated_uploads_and_confirmations_are_safe_and_zero_paid_rows_do_not_create_receipts(): void
    {
        $import = $this->upload();
        $rows = $this->verifiedRows($import);
        $payload = ['rows' => $rows, 'acknowledge' => true, 'reason' => 'Verified synthetic documents and historical transaction'];
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/confirm', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_clients', 1);
        $this->assertDatabaseCount('workspace_contracts', 1);
        $this->assertDatabaseCount('workspace_billings', 1);
        $this->assertDatabaseCount('workspace_payments', 1);
        $this->assertSame('2500.00', Payment::firstOrFail()->amount);
        $this->assertFalse(Contract::firstOrFail()->project->sync_enabled);
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/confirm', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_payments', 1);
        $this->post('/admin/workspace/finance/imports', ['file' => $this->workbook($this->sheets())])->assertRedirect('/admin/workspace/finance/imports/'.$import->id);
        $this->assertDatabaseCount('workspace_financial_imports', 1);
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/map', ['mapping' => $import->fresh()->details['mapping']])->assertStatus(409);
    }

    public function test_failed_selection_rolls_back_all_created_records_and_requires_explicit_approval(): void
    {
        $import = $this->upload();
        $rows = $this->verifiedRows($import);
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/confirm', ['rows' => $rows, 'reason' => 'Verified synthetic source documents'])->assertSessionHasErrors('acknowledge');
        foreach ($rows as &$row) {
            if ($row['id'] === 'Payments:2') {
                $row['data']['received_date'] = '';
            }
        } unset($row);
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/confirm', ['rows' => $rows, 'acknowledge' => true, 'reason' => 'Verified synthetic source documents'])->assertSessionHasErrors('rows');
        foreach (['workspace_clients', 'workspace_contracts', 'workspace_billings', 'workspace_payments'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_review_refreshes_validation_without_importing_and_mapping_is_editable(): void
    {
        $import = $this->upload();
        $rows = $this->verifiedRows($import);
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/confirm', ['rows' => $rows, 'review_only' => true])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_contracts', 0);
        $this->assertEmpty(collect($import->fresh()->details['rows'])->firstWhere('id', 'Payments:2')['errors']);
        $mapping = $import->details['mapping'];
        $this->post('/admin/workspace/finance/imports/'.$import->id.'/map', ['mapping' => $mapping])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_reader_ignores_formula_only_rows_and_never_evaluates_formulas(): void
    {
        $file = $this->workbook(['Projects' => [['Project ID', 'Contract Value'], ['SYN-CACHED', ['cached' => '100.00']], [['cached' => '42'], ['cached' => '500']]]]);
        $sheets = app(XlsxReader::class)->read($file->getPathname());
        $this->assertCount(2, $sheets['Projects']);
        $this->assertTrue($sheets['Projects'][1]['cells']['B']['formula']);
        $this->assertSame('100.00', $sheets['Projects'][1]['cells']['B']['value']);
    }

    public function test_reader_rejects_external_entities_and_untrusted_workbooks(): void
    {
        $this->actingAs(User::factory()->administrator()->create());
        $this->post('/admin/workspace/finance/imports', ['file' => $this->workbook($this->sheets(), true)])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('workspace_financial_imports', 0);
        $this->post('/admin/workspace/finance/imports', ['file' => UploadedFile::fake()->createWithContent('bad.xlsx', 'not a workbook')])->assertSessionHasErrors('file');
    }
}
