<?php

namespace App\Console\Commands;

use App\Models\Workspace\Conversation;
use App\Models\Workspace\Setting;
use Illuminate\Console\Command;

class WorkspaceArchiveOld extends Command
{
    protected $signature = 'workspace:archive-old {--dry-run : Show eligible records without changing them}';

    protected $description = 'Reversibly archive inactive conversations when explicitly enabled in workspace settings';

    public function handle(): int
    {
        $settings = Setting::first()?->details ?? [];
        if (! ($settings['retention_enabled'] ?? false)) {
            $this->info('Automatic archiving is disabled.');

            return self::SUCCESS;
        }
        $query = Conversation::where('status', 'active')->where('synced_at', '<', now()->subDays($settings['retention_days'] ?? 180));
        $this->info($query->count().' conversations eligible for reversible archiving.');
        if (! $this->option('dry-run')) {
            $query->update(['status' => 'archived']);
        }

        return self::SUCCESS;
    }
}
