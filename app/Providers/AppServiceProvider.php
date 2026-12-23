<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Workspace\Conversation;
use App\Models\Workspace\Device;
use App\Models\Workspace\Finance\Billing;
use App\Models\Workspace\Finance\Client;
use App\Models\Workspace\Finance\Contract;
use App\Models\Workspace\Finance\FinancialAuditLog;
use App\Models\Workspace\Finance\FinancialDocument;
use App\Models\Workspace\Finance\FinancialImport;
use App\Models\Workspace\Finance\Payment;
use App\Models\Workspace\Handoff;
use App\Models\Workspace\KnowledgeEntry;
use App\Models\Workspace\Project;
use App\Models\Workspace\Task;
use App\Policies\FinancePolicy;
use App\Policies\WorkspacePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        TrustProxies::at(config('portfolio.trusted_proxies', []));
        if (parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceHttps();
        }
        Model::preventLazyLoading(! app()->isProduction());
        Gate::define('manage-finance', fn (User $user) => $user->is_admin);
        foreach ([Client::class, Contract::class, Billing::class, Payment::class, FinancialDocument::class, FinancialImport::class, FinancialAuditLog::class] as $model) {
            Gate::policy($model, FinancePolicy::class);
        }
        Gate::define('manage-workspace', fn (User $user) => $user->is_admin);
        foreach ([Project::class, Conversation::class, Device::class, Task::class, KnowledgeEntry::class, Handoff::class] as $model) {
            Gate::policy($model, WorkspacePolicy::class);
        }
        RateLimiter::for('workspace-pairing', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('workspace-device', fn (Request $request) => Limit::perMinute(60)->by((string) $request->attributes->get('workspace_device')?->id));
        Gate::define('manage-content', fn (User $user) => $user->is_admin);
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
        RateLimiter::for('contact', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
    }
}
