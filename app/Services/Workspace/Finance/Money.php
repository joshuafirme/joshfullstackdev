<?php

namespace App\Services\Workspace\Finance;

use Illuminate\Validation\ValidationException;

final class Money
{
    public static function minor(string|int $value): int
    {
        $value = trim((string) $value);
        if (! preg_match('/^(-?)(\d{1,13})(?:\.(\d{1,2}))?$/D', $value, $parts)) {
            throw ValidationException::withMessages(['amount' => 'Enter a decimal amount with at most two decimal places.']);
        }

        return ($parts[1] === '-' ? -1 : 1) * ((int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0'));
    }

    public static function decimal(int $minor): string
    {
        return ($minor < 0 ? '-' : '').intdiv(abs($minor), 100).'.'.str_pad((string) (abs($minor) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function percentage(int $minor, string $percentage): int
    {
        return (int) bcdiv(bcadd(bcmul((string) $minor, (string) self::minor($percentage), 0), '5000', 0), '10000', 0);
    }

    public static function rate(int $received, int $amount): string
    {
        return $amount > 0 ? bcdiv(bcmul((string) $received, '100', 0), (string) $amount, 2) : '0.00';
    }

    public static function key(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value))), (string) config('app.key'));
    }
}
