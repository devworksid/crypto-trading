<?php

namespace App\Services\Wallet;

use App\Contracts\MarketDataProvider;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Values a user's wallets in USDT using the current MarketDataProvider.
 * Shared by the user dashboard and the wallet page so valuation logic
 * lives in exactly one place.
 */
class PortfolioService
{
    public function __construct(private readonly MarketDataProvider $marketData) {}

    /**
     * @return array{holdings: Collection, total_value: float, available_balance: float}
     */
    public function forUser(User $user): array
    {
        $holdings = $user->wallets()->orderBy('asset')->get()->map(function ($wallet) {
            $price = $wallet->asset === 'USDT' ? 1.0 : ($this->marketData->getPrice($wallet->asset) ?? 0.0);
            $balance = (float) $wallet->balance;
            // Decimal math on the DB's decimal(20,8) string, never float, and
            // the price written out in fixed notation (a float like 3.43E-6
            // would be rejected by bcmath). Kept at 12 decimals so a small
            // SHIB holding (1,000 SHIB ~ 0.0034 USDT) is never rounded to 0.
            $value = (float) bcmul(
                $this->decimalString($wallet->balance),
                $this->decimalString($price),
                12,
            );

            return [
                'wallet' => $wallet,
                'asset' => $wallet->asset,
                'balance' => $balance,
                'price' => $price,
                'value' => $value,
            ];
        });

        $totalValue = (float) $holdings->reduce(
            fn (string $sum, array $row) => bcadd($sum, $this->decimalString($row['value']), 12),
            '0',
        );

        $holdings = $holdings->map(function (array $row) use ($totalValue) {
            $row['allocation'] = $totalValue > 0 ? round(($row['value'] / $totalValue) * 100, 1) : 0.0;

            return $row;
        });

        $availableBalance = (float) ($holdings->firstWhere('asset', 'USDT')['balance'] ?? 0);

        return [
            'holdings' => $holdings,
            'total_value' => $totalValue,
            'available_balance' => $availableBalance,
        ];
    }

    /**
     * Fixed-notation decimal string for bcmath (no exponent, no grouping).
     */
    private function decimalString(float|int|string|null $value): string
    {
        if (is_string($value) && is_numeric($value) && ! str_contains(strtolower($value), 'e')) {
            return $value;
        }

        return number_format((float) $value, 12, '.', '');
    }
}
