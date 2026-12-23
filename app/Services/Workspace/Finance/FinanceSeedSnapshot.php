<?php

namespace App\Services\Workspace\Finance;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

class FinanceSeedSnapshot
{
    public function load(): array
    {
        $disk = Storage::disk('local');
        $path = 'finance/seed.json';
        if (! $disk->exists($path) || $disk->size($path) > 8 * 1024 * 1024) {
            throw new RuntimeException('Copy the private finance seed snapshot to storage/app/private/finance/seed.json, then rerun FinanceSeeder. No finance environment variables are required.');
        }
        $snapshot = json_decode($disk->get($path), true, 64, JSON_THROW_ON_ERROR);
        if (! is_array($snapshot)) {
            throw new RuntimeException('The private finance seed snapshot must contain a JSON object.');
        }

        return $snapshot;
    }
}
