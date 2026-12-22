<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workspace_projects', function (Blueprint $table) {
            $table->id();
            $table->text('name');
            $table->longText('details');
            $table->string('status')->default('active')->index();
            $table->string('priority')->default('normal');
            $table->boolean('sync_enabled')->default(false);
            $table->foreignId('portfolio_project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('workspace_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('name');
            $table->string('os');
            $table->string('connector_version');
            $table->string('codex_version');
            $table->boolean('sync_enabled')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
        Schema::create('workspace_project_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('workspace_projects')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('workspace_devices')->cascadeOnDelete();
            $table->text('local_path')->nullable();
            $table->boolean('sync_enabled')->default(false);
            $table->timestamps();
            $table->unique(['project_id', 'device_id']);
        });
        Schema::create('workspace_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('workspace_devices')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->json('abilities');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('workspace_pairing_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('workspace_devices')->cascadeOnDelete();
            $table->string('code_hash', 64)->unique();
            $table->json('abilities');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
        Schema::create('workspace_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('workspace_projects')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('workspace_devices')->nullOnDelete();
            $table->string('source_key', 64);
            $table->text('source_thread_id');
            $table->text('title');
            $table->string('status')->default('active');
            $table->boolean('pinned')->default(false);
            $table->longText('tags')->nullable();
            $table->timestamp('source_created_at')->nullable();
            $table->timestamp('source_updated_at');
            $table->timestamp('synced_at');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['project_id', 'source_key']);
            $table->index(['project_id', 'status', 'synced_at'], 'ws_conversation_listing');
        });
        Schema::create('workspace_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('workspace_conversations')->cascadeOnDelete();
            $table->string('source_key', 64);
            $table->text('turn_id');
            $table->text('item_id');
            $table->string('role');
            $table->longText('content');
            $table->string('content_hash', 64);
            $table->unsignedInteger('position');
            $table->timestamp('source_updated_at');
            $table->timestamps();
            $table->unique(['conversation_id', 'source_key']);
            $table->index(['conversation_id', 'position']);
        });
        Schema::create('workspace_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('workspace_devices')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('workspace_projects')->nullOnDelete();
            $table->uuid('request_id');
            $table->string('payload_hash', 64);
            $table->string('status');
            $table->unsignedInteger('conversation_count')->default(0);
            $table->unsignedInteger('message_count')->default(0);
            $table->string('failure_code')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['device_id', 'request_id']);
            $table->index(['status', 'created_at']);
        });
        Schema::create('workspace_sync_checkpoints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('workspace_devices')->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('workspace_conversations')->cascadeOnDelete();
            $table->string('content_hash', 64);
            $table->timestamp('last_synced_at');
            $table->timestamps();
            $table->unique(['device_id', 'conversation_id'], 'ws_checkpoint_device_conversation');
        });
        Schema::create('workspace_handoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('workspace_projects')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained('workspace_devices')->nullOnDelete();
            $table->uuid('request_id')->nullable();
            $table->string('payload_hash', 64)->nullable();
            $table->text('title');
            $table->longText('details');
            $table->longText('body');
            $table->timestamps();
            $table->unique(['device_id', 'request_id']);
        });
        Schema::create('workspace_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('workspace_projects')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('workspace_conversations')->nullOnDelete();
            $table->foreignId('handoff_id')->nullable()->constrained('workspace_handoffs')->nullOnDelete();
            $table->text('title');
            $table->longText('details');
            $table->string('status')->default('backlog');
            $table->string('priority')->default('normal');
            $table->unsignedInteger('position')->default(0);
            $table->date('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['project_id', 'status', 'position']);
        });
        Schema::create('workspace_knowledge_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('workspace_projects')->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('workspace_conversations')->nullOnDelete();
            $table->text('title');
            $table->longText('details');
            $table->string('category')->default('Architecture');
            $table->boolean('pinned')->default(false);
            $table->timestamps();
            $table->index(['project_id', 'category']);
        });
        Schema::create('workspace_settings', function (Blueprint $table) {
            $table->id();
            $table->longText('details');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['workspace_settings', 'workspace_knowledge_entries', 'workspace_tasks', 'workspace_handoffs', 'workspace_sync_checkpoints', 'workspace_sync_runs', 'workspace_messages', 'workspace_conversations', 'workspace_pairing_codes', 'workspace_device_tokens', 'workspace_project_devices', 'workspace_devices', 'workspace_projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
