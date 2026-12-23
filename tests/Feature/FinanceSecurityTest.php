<?php

namespace Tests\Feature;

use App\Http\Controllers\Workspace\Finance\ReportController;
use App\Models\User;
use App\Models\Workspace\Device;
use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialDocument;
use App\Models\Workspace\Finance\Payment;
use App\Services\Workspace\Finance\Ledger;
use App\Services\Workspace\Finance\Summary;
use App\Services\Workspace\PairingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FinanceSecurityTest extends TestCase
{
    private function admin(): User
    {
        $user = User::factory()->administrator()->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_all_finance_pages_render_privately_and_never_load_public_analytics(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $billing = Billing::factory()->create(['contract_id' => $contract->id]);
        $payment = Payment::factory()->create(['contract_id' => $contract->id]);
        $paths = ['' => 'Dashboard', '/clients' => 'Records', '/clients/create' => 'Edit', '/clients/'.$contract->client_id => 'Show', '/clients/'.$contract->client_id.'/edit' => 'Edit', '/contracts' => 'Records', '/contracts/create' => 'Edit', '/contracts/'.$contract->id => 'Show', '/contracts/'.$contract->id.'/edit' => 'Edit', '/billings' => 'Records', '/billings/create' => 'Edit', '/billings/'.$billing->id => 'Show', '/billings/'.$billing->id.'/edit' => 'Edit', '/payments' => 'Records', '/payments/create' => 'Edit', '/payments/'.$payment->id => 'Payment', '/projects/'.$contract->project_id => 'Project', '/reports' => 'Reports', '/imports' => 'Imports'];
        foreach ($paths as $path => $component) {
            $this->get('/admin/workspace/finance'.$path)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertInertia(fn (Assert $page) => $page->component('Admin/Finance/'.$component)->etc());
        }
    }

    public function test_document_uploads_stay_private_and_untrusted_file_types_are_rejected(): void
    {
        Storage::fake('local');
        $this->admin();
        $contract = Contract::factory()->create();
        $this->post('/admin/workspace/finance/documents/contracts/'.$contract->id, ['file' => UploadedFile::fake()->image('synthetic-proof.png', 20, 20)])->assertRedirect()->assertSessionHasNoErrors();
        $document = FinancialDocument::firstOrFail();
        Storage::disk('local')->assertExists($document->path);
        $this->assertStringNotContainsString('finance/documents', DB::table('workspace_financial_documents')->value('path'));
        $this->get('/admin/workspace/finance/documents/'.$document->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/media/'.$document->id)->assertStatus(404);
        $this->post('/admin/workspace/finance/documents/contracts/'.$contract->id, ['file' => UploadedFile::fake()->createWithContent('bad.svg', '<svg/>')])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('workspace_financial_documents', 1);
        $this->actingAs(User::factory()->create())->get('/admin/workspace/finance/documents/'.$document->id)->assertForbidden();
    }

    public function test_financial_records_are_excluded_from_connector_and_public_props(): void
    {
        $contract = Contract::factory()->create(['reference' => 'SYN-PRIVATE-LEDGER']);
        $project = $contract->project;
        $project->update(['sync_enabled' => true, 'details' => ['storage_authorized' => true]]);
        $device = Device::factory()->create();
        $token = app(PairingService::class)->token($device, ['projects:read']);
        DB::table('workspace_project_devices')->insert(['project_id' => $project->id, 'device_id' => $device->id, 'sync_enabled' => true]);
        $this->withToken($token)->getJson('/api/workspace/v1/projects')->assertOk()->assertJsonMissingPath('data.0.contracts')->assertDontSee('SYN-PRIVATE-LEDGER')->assertDontSee($contract->client->name);
        $this->get('/admin/workspace/finance')->assertRedirect('/admin/login');
        $this->get('/')->assertOk()->assertDontSee('SYN-PRIVATE-LEDGER');
        $this->admin();
        $this->get('/admin/workspace/records/projects/'.$project->id)->assertOk()->assertDontSee('SYN-PRIVATE-LEDGER');
        $this->delete('/admin/workspace/records/projects/'.$project->id)->assertSessionHasErrors('record');
        $this->assertModelExists($contract);
        $this->actingAs(User::factory()->create())->post('/admin/workspace/finance/imports')->assertForbidden();
    }

    public function test_reports_filter_receipts_and_keep_planned_issued_and_opening_balances_distinct(): void
    {
        $this->admin();
        $contract = Contract::factory()->create(['approval_date' => '2026-01-01']);
        Payment::factory()->create(['contract_id' => $contract->id, 'received_date' => '2026-06-01', 'amount' => '123.45']);
        Payment::factory()->create(['contract_id' => $contract->id, 'received_date' => '2026-06-02', 'kind' => 'opening_balance', 'amount' => '50.00']);
        Payment::factory()->create(['contract_id' => $contract->id, 'received_date' => '2026-06-03', 'status' => 'void', 'amount' => '500.00']);
        Payment::factory()->create(['received_date' => '2026-06-01', 'amount' => '999.00']);
        Billing::factory()->create(['contract_id' => $contract->id, 'status' => 'planned', 'amount' => '200.00', 'billing_date' => null, 'due_date' => '2026-06-10']);
        Billing::factory()->create(['contract_id' => $contract->id, 'status' => 'issued', 'amount' => '300.00', 'billing_date' => '2026-06-01', 'due_date' => '2026-06-10']);
        $filters = ['client_id' => $contract->client_id, 'from' => '2026-06-01', 'to' => '2026-06-30'];
        $summary = app(Summary::class)->build($filters);
        $this->assertSame('123.45', $summary['totals']['collections']);
        $this->assertSame('50.00', $summary['totals']['opening']);
        $this->assertSame('300.00', $summary['totals']['outstanding']);
        $this->assertSame(50000, $summary['monthly'][0]['scheduled_minor']);
        foreach (ReportController::REPORTS as $report) {
            $this->get('/admin/workspace/finance/reports?'.http_build_query([...$filters, 'report' => $report]))->assertOk();
        }
        $csv = $this->get('/admin/workspace/finance/reports?'.http_build_query([...$filters, 'report' => 'monthly_collections', 'format' => 'csv']))->assertOk()->assertHeader('Cache-Control', 'no-store, private')->streamedContent();
        $this->assertStringContainsString('123.45', $csv);
        $this->assertStringNotContainsString('999.00', $csv);
        $this->get('/admin/workspace/finance/reports?to=2026-06-30')->assertOk();
    }

    public function test_csv_cells_cannot_be_interpreted_as_spreadsheet_formulas(): void
    {
        $this->admin();
        $client = Client::factory()->create(['name' => '=SYNTHETIC()']);
        $contract = Contract::factory()->create(['client_id' => $client->id]);
        Payment::factory()->create(['contract_id' => $contract->id]);
        $csv = $this->get('/admin/workspace/finance/reports?report=collections_by_client&format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SYNTHETIC()", $csv);
    }

    public function test_paid_billings_cannot_be_cancelled_and_corrections_preserve_the_original(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $billing = Billing::factory()->create(['contract_id' => $contract->id]);
        $ledger = app(Ledger::class);
        $payment = $ledger->recordPayment(['contract_id' => $contract->id, 'reference' => 'SYN-ORIGINAL', 'idempotency_key' => (string) Str::uuid(), 'amount' => '1000.00', 'received_date' => now()->toDateString(), 'method' => 'cash', 'kind' => 'receipt', 'details' => [], 'allocations' => [['billing_id' => $billing->id, 'amount' => '1000.00']]]);
        $this->put('/admin/workspace/finance/billings/'.$billing->id, [...$billing->only(['contract_id', 'reference', 'description', 'type', 'amount', 'amount_basis']), 'status' => 'cancelled', 'billing_date' => $billing->billing_date->toDateString(), 'due_date' => $billing->due_date->toDateString()])->assertSessionHasErrors('amount');
        $this->post('/admin/workspace/finance/payments/'.$payment->id.'/void', ['reason' => 'Synthetic incorrect receipt amount'])->assertRedirect();
        $replacement = ['contract_id' => $contract->id, 'reference' => 'SYN-CORRECTED', 'idempotency_key' => (string) Str::uuid(), 'amount' => '2000.00', 'received_date' => now()->toDateString(), 'method' => 'cash', 'kind' => 'receipt', 'corrects_payment_id' => $payment->id, 'allocations' => []];
        $this->post('/admin/workspace/finance/payments', $replacement)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_payments', 2);
        $this->assertSame('void', $payment->fresh()->status);
        $this->assertSame(200000, $ledger->contract($contract->fresh())['cash_minor']);
    }

    public function test_private_actions_and_validation_use_explicit_return_routes_without_a_referrer(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $payment = Payment::factory()->create(['contract_id' => $contract->id]);
        $this->withHeader('Referer', 'https://external.example.invalid/')->put('/admin/workspace/finance/payments/'.$payment->id.'/allocations', ['allocations' => [], 'reason' => 'Synthetic referrer-free reconciliation'])->assertRedirect('/admin/workspace/finance/payments/'.$payment->id);
        $this->post('/admin/workspace/finance/payments/'.$payment->id.'/void', ['reason' => 'short'])->assertRedirect('/admin/workspace/finance/payments/'.$payment->id)->assertSessionHasErrors('reason');
        $this->post('/admin/workspace/finance/clients', ['name' => 'Synthetic private invalid input', 'status' => 'active', 'details' => ['email' => 'invalid-email']])->assertRedirect('/admin/workspace/finance/clients/create')->assertSessionHasErrors('details.email');
        $this->assertFalse(session()->has('_old_input'));
        $this->put('/admin/workspace/finance/reminders', ['reminder_days' => [3, 7, 14]])->assertRedirect('/admin/workspace/finance');
        $this->assertDatabaseHas('workspace_financial_audit_logs', ['action' => 'reminders_updated']);
    }

    public function test_lists_honor_year_and_client_project_filters(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        Payment::factory()->create(['contract_id' => $contract->id, 'received_date' => '2026-06-01']);
        Payment::factory()->create(['contract_id' => $contract->id, 'received_date' => '2025-06-01']);
        Client::factory()->create();
        $this->get('/admin/workspace/finance/payments?year=2026')->assertOk()->assertInertia(fn (Assert $page) => $page->has('records.data', 1));
        $this->get('/admin/workspace/finance/clients?project_id='.$contract->project_id)->assertOk()->assertInertia(fn (Assert $page) => $page->has('records.data', 1)->where('records.data.0.id', $contract->client_id));
    }
}
