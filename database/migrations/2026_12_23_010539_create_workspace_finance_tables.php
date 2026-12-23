<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_clients', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->string('name_key', 64)->unique();
            $table->longText('details');
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });
        Schema::create('workspace_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('workspace_clients')->restrictOnDelete();
            $table->foreignId('project_id')->constrained('workspace_projects')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->text('title');
            $table->longText('details');
            $table->decimal('amount', 15, 2);
            $table->decimal('adjustment_amount', 15, 2)->default(0);
            $table->string('type');
            $table->string('status')->default('draft');
            foreach (['proposal_date', 'approval_date', 'start_date', 'completion_date'] as $column) {
                $table->date($column)->nullable();
            }
            $table->string('import_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['status', 'approval_date']);
        });
        Schema::create('workspace_billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('workspace_contracts')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->text('description');
            $table->string('type');
            $table->string('status')->default('planned');
            $table->decimal('amount', 15, 2);
            $table->string('amount_basis')->default('fixed');
            $table->decimal('percentage', 5, 2)->nullable();
            $table->date('billing_date')->nullable();
            $table->date('due_date')->nullable();
            $table->longText('details');
            $table->string('import_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['status', 'due_date']);
        });
        Schema::create('workspace_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('workspace_contracts')->restrictOnDelete();
            $table->string('reference', 100)->unique();
            $table->uuid('idempotency_key')->unique();
            $table->string('payload_hash', 64);
            $table->string('duplicate_key', 64)->nullable()->unique();
            $table->decimal('amount', 15, 2);
            $table->date('received_date');
            $table->string('kind')->default('receipt');
            $table->string('method');
            $table->string('status')->default('confirmed');
            $table->longText('details');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('corrects_payment_id')->nullable()->unique()->constrained('workspace_payments')->restrictOnDelete();
            $table->string('import_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->index(['status', 'received_date']);
        });
        Schema::create('workspace_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('workspace_payments')->restrictOnDelete();
            $table->foreignId('billing_id')->constrained('workspace_billings')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->timestamps();
            $table->unique(['payment_id', 'billing_id'], 'ws_payment_billing_unique');
        });
        Schema::create('workspace_financial_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('record_type');
            $table->unsignedBigInteger('record_id');
            $table->longText('details');
            $table->timestamps();
            $table->index(['record_type', 'record_id'], 'ws_financial_audit_record');
        });
        Schema::create('workspace_financial_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_hash', 64)->unique();
            $table->string('status')->default('uploaded');
            $table->longText('details');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('workspace_financial_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->nullable()->constrained('workspace_contracts')->restrictOnDelete();
            $table->foreignId('billing_id')->nullable()->constrained('workspace_billings')->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('workspace_payments')->restrictOnDelete();
            $table->text('name');
            $table->text('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
        Schema::create('workspace_financial_settings', function (Blueprint $table) {
            $table->id();
            $table->longText('details');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['workspace_financial_settings', 'workspace_financial_documents', 'workspace_financial_imports', 'workspace_financial_audit_logs', 'workspace_payment_allocations', 'workspace_payments', 'workspace_billings', 'workspace_contracts', 'workspace_clients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
