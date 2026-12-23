<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialAuditLog;
use App\Models\Workspace\Finance\Payment;
use App\Services\Workspace\Finance\Ledger;
use App\Services\Workspace\Finance\Money;
use App\Services\Workspace\Finance\Summary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    private function admin(): User
    {
        $admin = User::factory()->administrator()->create();
        $this->actingAs($admin);

        return $admin;
    }

    private function receipt(Contract $contract, array $replace = []): array
    {
        return array_replace_recursive(['reference' => 'SYN-PAY-'.Str::uuid(), 'contract_id' => $contract->id, 'kind' => 'receipt', 'received_date' => now()->toDateString(), 'amount' => '2500.00', 'method' => 'bank_transfer', 'details' => [], 'idempotency_key' => (string) Str::uuid(), 'allocations' => []], $replace);
    }

    public function test_money_uses_exact_cents_and_percentage_rounding(): void
    {
        $this->assertSame(30, Money::minor('0.10') + Money::minor('0.20'));
        $this->assertSame('1234567890123.45', Money::decimal(Money::minor('1234567890123.45')));
        $this->assertSame(3, Money::percentage(10, '25'));
    }

    public function test_finance_rejects_guests_regular_users_and_device_credentials(): void
    {
        $this->get('/admin/workspace/finance')->assertRedirect('/admin/login')->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(User::factory()->create())->get('/admin/workspace/finance')->assertForbidden();
        $this->post('/admin/workspace/finance/clients', ['name' => 'Synthetic'])->assertForbidden();
    }

    public function test_clients_are_private_encrypted_and_duplicate_names_are_rejected(): void
    {
        $this->admin();
        $payload = ['name' => 'Synthetic private finance client', 'status' => 'active', 'details' => ['email' => 'private@example.invalid']];
        $this->post('/admin/workspace/finance/clients', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $client = Client::firstOrFail();
        $this->assertSame('private@example.invalid', $client->details['email']);
        $this->assertStringNotContainsString('Synthetic', DB::table('workspace_clients')->value('name'));
        $this->post('/admin/workspace/finance/clients', $payload)->assertSessionHasErrors('name');
        $this->assertDatabaseCount('workspace_clients', 1);
        $this->get('/')->assertOk()->assertDontSee('Synthetic private finance client');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/finance');
    }

    public function test_partial_payment_across_billings_is_counted_once(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $first = Billing::factory()->create(['contract_id' => $contract->id]);
        $second = Billing::factory()->create(['contract_id' => $contract->id]);
        $payload = $this->receipt($contract, ['amount' => '7500.00', 'allocations' => [['billing_id' => $first->id, 'amount' => '4000.00'], ['billing_id' => $second->id, 'amount' => '3500.00']]]);
        $this->post('/admin/workspace/finance/payments', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_payments', 1);
        $this->assertDatabaseCount('workspace_payment_allocations', 2);
        $metrics = app(Ledger::class)->contract($contract->fresh());
        $this->assertSame(750000, $metrics['cash_minor']);
        $this->assertSame(250000, $metrics['remaining_minor']);
        $this->assertSame(250000, $metrics['outstanding_minor']);
        $this->assertSame('partially_paid', app(Ledger::class)->billing($first->fresh())['settlement']);
    }

    public function test_submission_retries_are_idempotent_and_distinct_duplicate_receipts_are_blocked(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $payload = $this->receipt($contract);
        $this->post('/admin/workspace/finance/payments', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/workspace/finance/payments', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('workspace_payments', 1);
        $duplicate = [...$payload, 'reference' => 'SYN-OTHER', 'idempotency_key' => (string) Str::uuid()];
        $this->post('/admin/workspace/finance/payments', $duplicate)->assertSessionHasErrors('reference');
        $this->assertDatabaseCount('workspace_payments', 1);
        $this->post('/admin/workspace/finance/payments', [...$payload, 'amount' => '3000.00'])->assertSessionHasErrors('reference');
    }

    public function test_allocations_cannot_exceed_receipts_or_cross_contracts(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $own = Billing::factory()->create(['contract_id' => $contract->id]);
        $other = Billing::factory()->create();
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['allocations' => [['billing_id' => $other->id, 'amount' => '1000.00']]]))->assertSessionHasErrors('allocations');
        $this->assertDatabaseCount('workspace_payments', 0);
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['allocations' => [['billing_id' => $own->id, 'amount' => '3000.00']]]))->assertSessionHasErrors('allocations');
        $this->assertDatabaseCount('workspace_payments', 0);
    }

    public function test_billings_cannot_be_overscheduled_and_percentage_is_derived(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $payload = ['reference' => 'SYN-BILL-PERCENT', 'contract_id' => $contract->id, 'description' => 'Synthetic percentage', 'type' => 'down_payment', 'status' => 'issued', 'amount_basis' => 'percentage', 'percentage' => '30.00', 'billing_date' => now()->toDateString(), 'details' => []];
        $this->post('/admin/workspace/finance/billings', $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('3000.00', Billing::firstOrFail()->amount);
        $this->post('/admin/workspace/finance/billings', [...$payload, 'reference' => 'SYN-OVER', 'percentage' => '80.00'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('workspace_billings', 1);
    }

    public function test_completed_is_not_paid_and_proposed_cancelled_rejected_are_not_receivables(): void
    {
        $this->admin();
        Contract::factory()->create(['status' => 'completed']);
        foreach (['proposed', 'cancelled', 'rejected'] as $status) {
            Contract::factory()->create(['status' => $status, 'approval_date' => null]);
        }
        $summary = app(Summary::class)->build();
        $this->assertSame('10000.00', $summary['totals']['approved']);
        $this->assertSame('10000.00', $summary['totals']['remaining']);
        $this->assertSame('10000.00', $summary['totals']['proposed']);
    }

    public function test_void_preserves_history_and_removes_its_financial_effect(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $billing = Billing::factory()->create(['contract_id' => $contract->id]);
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['allocations' => [['billing_id' => $billing->id, 'amount' => '2500.00']]]))->assertRedirect()->assertSessionHasNoErrors();
        $payment = Payment::firstOrFail();
        $this->post('/admin/workspace/finance/payments/'.$payment->id.'/void', ['reason' => 'Synthetic receipt entered in error'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('void', $payment->fresh()->status);
        $this->assertDatabaseCount('workspace_payment_allocations', 1);
        $this->assertSame('5000.00', app(Ledger::class)->billing($billing->fresh())['balance']);
        $this->assertDatabaseHas('workspace_financial_audit_logs', ['action' => 'receipt_voided']);
        $this->assertStringNotContainsString('Synthetic receipt', FinancialAuditLog::where('action', 'receipt_voided')->firstOrFail()->getRawOriginal('details'));
    }

    public function test_opening_balances_are_explicit_and_never_cash_receipts(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['kind' => 'opening_balance']))->assertSessionHasErrors('details.notes');
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['kind' => 'opening_balance', 'details' => ['notes' => 'Verified synthetic opening balance authorization']]))->assertRedirect()->assertSessionHasNoErrors();
        $summary = app(Summary::class)->build();
        $this->assertSame('0.00', $summary['totals']['collections']);
        $this->assertSame('2500.00', $summary['totals']['opening']);
        $this->assertSame('7500.00', $summary['totals']['remaining']);
    }

    public function test_overpayments_remain_unallocated_and_overdue_is_independent(): void
    {
        $this->admin();
        $contract = Contract::factory()->create();
        $billing = Billing::factory()->create(['contract_id' => $contract->id]);
        $this->post('/admin/workspace/finance/payments', $this->receipt($contract, ['amount' => '12000.00', 'allocations' => [['billing_id' => $billing->id, 'amount' => '5000.00']]]))->assertRedirect()->assertSessionHasNoErrors();
        $summary = app(Ledger::class)->contract($contract->fresh());
        $this->assertSame(200000, $summary['overpayment_minor']);
        $this->assertSame(700000, $summary['unallocated_minor']);
        $this->assertFalse(app(Ledger::class)->billing($billing->fresh())['overdue']);
    }

    public function test_contract_approval_and_schedule_adjustments_require_verified_authorization(): void
    {
        $this->admin();
        $contract = Contract::factory()->create(['status' => 'proposed', 'approval_date' => null]);
        $payload = [...$contract->only(['reference', 'title', 'client_id', 'project_id', 'amount', 'type', 'adjustment_amount']), 'status' => 'approved'];
        $this->put('/admin/workspace/finance/contracts/'.$contract->id, $payload)->assertSessionHasErrors('approval_date');
        $this->put('/admin/workspace/finance/contracts/'.$contract->id, [...$payload, 'approval_date' => now()->toDateString(), 'adjustment_amount' => '1000.00'])->assertSessionHasErrors('details.adjustment_reason');
        $this->put('/admin/workspace/finance/contracts/'.$contract->id, [...$payload, 'approval_date' => now()->toDateString(), 'adjustment_amount' => '1000.00', 'details' => ['adjustment_reason' => 'Synthetic additional scope authorization']])->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/admin/workspace/finance/billings', ['reference' => 'SYN-AUTHORIZED-BILL', 'contract_id' => $contract->id, 'description' => 'Synthetic authorized billing', 'type' => 'milestone_payment', 'status' => 'planned', 'amount_basis' => 'fixed', 'amount' => '11000.00'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('11000.00', Billing::firstOrFail()->amount);
    }

    public function test_only_unused_drafts_and_planned_billings_can_be_deleted(): void
    {
        $this->admin();
        $contract = Contract::factory()->create(['status' => 'draft', 'approval_date' => null]);
        $client = $contract->client;
        $this->delete('/admin/workspace/finance/clients/'.$client->id)->assertSessionHasErrors('record');
        $this->delete('/admin/workspace/finance/contracts/'.$contract->id)->assertRedirect('/admin/workspace/finance/contracts');
        $this->assertModelMissing($contract);
        $this->delete('/admin/workspace/finance/clients/'.$client->id)->assertRedirect('/admin/workspace/finance/clients');
        $this->assertModelMissing($client);
        $planned = Billing::factory()->create(['status' => 'planned']);
        $this->delete('/admin/workspace/finance/billings/'.$planned->id)->assertRedirect('/admin/workspace/finance/billings');
        $this->assertModelMissing($planned);
        $issued = Billing::factory()->create();
        $this->delete('/admin/workspace/finance/billings/'.$issued->id)->assertSessionHasErrors('record');
        $this->assertModelExists($issued);
        $this->assertSame(3, FinancialAuditLog::where('action', 'deleted')->count());
    }
}
