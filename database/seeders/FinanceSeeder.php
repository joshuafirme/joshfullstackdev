<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Workspace\Finance\WorkbookSeedImport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FinanceSeeder extends Seeder
{
    public function run(WorkbookSeedImport $importer): void
    {
        $path = config('finance.seed_workbook');
        if (! is_string($path) || trim($path) === '') {
            throw new RuntimeException('Set FINANCE_SEED_WORKBOOK to the private XLSX file path before running FinanceSeeder.');
        }
        $id = config('finance.seed_admin_id');
        $administrators = User::where('is_admin', true)->when($id, fn ($query) => $query->whereKey($id))->limit(2)->get();
        if ($administrators->count() !== 1) {
            throw new RuntimeException('FinanceSeeder requires an administrator. Create one with portfolio:admin, or set FINANCE_SEED_ADMIN_ID when there are multiple administrators.');
        }
        $administrator = $administrators->first();
        Gate::forUser($administrator)->authorize('manage-finance');
        $guard = auth()->guard();
        $previous = $guard->user();
        $guard->setUser($administrator);
        try {
            $result = $importer->importDrafts($path);
        } catch (ValidationException $exception) {
            $fields = array_map(fn (string $field): string => preg_replace('/[^a-zA-Z0-9_.]/', '', $field), array_keys($exception->errors()));
            throw new RuntimeException('Finance seeding failed validation for: '.implode(', ', $fields).'. Check the private review and FINANCE_SEED configuration. Record values have not been printed.');
        } catch (Throwable $exception) {
            throw new RuntimeException('Finance seeding failed ('.class_basename($exception).'). Check the private workbook path, file format, and database configuration. Record values have not been printed.');
        } finally {
            if ($previous) {
                $guard->setUser($previous);
            } else {
                $guard->forgetUser();
            }
        }
        if ($result['existing']) {
            $this->command?->info('Finance workbook already has import review #'.$result['review_id'].'. Imported rows and saved review edits are preserved; explicitly authorized opening balances are handled separately.');
        }
        $this->command?->info('Finance import #'.$result['review_id'].': '.$result['created']['clients'].' clients, '.$result['created']['projects'].' workspace projects, '.$result['created']['contracts'].' contracts created; '.$result['pending'].' rows remain for private review.');
        $this->command?->info($result['opening']['posted'].' verified opening balances posted; '.$result['opening']['pending'].' opening balances require private review. Cash receipts are not inferred.');
    }
}
