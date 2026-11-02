<?php

namespace App\Services\Deposit;

use InvalidArgumentException;

/**
 * Mock fiat -> USDT conversion for the deposit form. Rates live in
 * config/currency.php; swap for a live FX provider later without touching
 * DepositController.
 */
class FiatConversionService
{
    public function toUsdt(string $currency, string $amount): string
    {
        $rate = config("currency.rates.{$currency}");

        if (! $rate) {
            throw new InvalidArgumentException("Unsupported currency: {$currency}");
        }

        return bcdiv($amount, (string) $rate, 8);
    }

    /**
     * @return array<string, float|int>
     */
    public function rates(): array
    {
        return config('currency.rates');
    }

    /**
     * @return array<string, string>
     */
    public function labels(): array
    {
        return config('currency.labels');
    }
}
