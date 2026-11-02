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
            $value = $balance * $price;

            return [
                'wallet' => $wallet,
                'asset' => $wallet->asset,
                'balance' => $balance,
                'price' => $price,
                'value' => $value,
            ];
        });

        $totalValue = (float) $holdings->sum('value');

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
}
