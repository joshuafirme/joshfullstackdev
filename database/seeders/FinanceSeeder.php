<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Workspace\Finance\FinanceSeedSnapshot;
use App\Services\Workspace\Finance\WorkbookSeedImport;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class FinanceSeeder extends Seeder
{
    public function run(WorkbookSeedImport $importer, FinanceSeedSnapshot $source): void
    {
        $snapshot = $source->load();
        $administrator = User::where('is_admin', true)->orderBy('id')->first();
        if (! $administrator) {
            throw new RuntimeException('Create an administrator with portfolio:admin before seeding finance.');
        }
        Gate::forUser($administrator)->authorize('manage-finance');
        $guard = auth()->guard();
        $previous = $guard->user();
        $guard->setUser($administrator);
        try {
            $result = $importer->importSnapshot($snapshot);
        } catch (ValidationException $exception) {
            $fields = array_map(fn (string $field): string => preg_replace('/[^a-zA-Z0-9_]/', '', explode('.', $field)[0]), array_keys($exception->errors()));
            $fields = array_values(array_unique($fields));
            throw new RuntimeException('Finance seeding failed validation for: '.implode(', ', $fields).'. Check the private seed snapshot and import review. Record values have not been printed.');
        } catch (Throwable $exception) {
            throw new RuntimeException('Finance seeding failed ('.class_basename($exception).'). Check the private seed snapshot and database configuration. Record values have not been printed.');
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
