<?php

namespace App\Services\Trading;

use App\Contracts\MarketDataProvider;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Market-order spot trading against the internal wallet ledger. Only
 * depends on MarketDataProvider — it doesn't know or care whether prices
 * come from Indodax or the mock provider.
 */
class TradingService
{
    public function __construct(private readonly MarketDataProvider $marketData) {}

    public function buy(User $user, string $pair, string $amountBase): Trade
    {
        return $this->execute($user, $pair, 'buy', $amountBase);
    }

    public function sell(User $user, string $pair, string $amountBase): Trade
    {
        return $this->execute($user, $pair, 'sell', $amountBase);
    }

    private function execute(User $user, string $pair, string $side, string $amountBase): Trade
    {
        [$base, $quote] = $this->parsePair($pair);

        if ($quote !== 'USDT' || ! in_array($base, $this->marketData->listSymbols(), true) || $base === 'USDT') {
            throw ValidationException::withMessages(['pair' => 'Market ini tidak tersedia atau tidak didukung.']);
        }

        if (bccomp($amountBase, '0', 8) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Jumlah harus lebih besar dari 0.']);
        }

        $quoteData = $this->marketData->getQuote($base);

        if (! $quoteData) {
            throw ValidationException::withMessages(['pair' => 'Harga pasar sedang tidak tersedia.']);
        }

        $price = decimal_string($quoteData['price']);
        $grossTotal = bcmul($amountBase, $price, 8);
        $fee = bcmul($grossTotal, (string) config('trading.fee_rate', 0), 8);

        return DB::transaction(function () use ($user, $base, $quote, $side, $amountBase, $price, $grossTotal, $fee, $pair) {
            $wallets = [];

            // Lock in a fixed (alphabetical) order across both wallets to avoid
            // deadlocking against a concurrent trade locking the same pair.
            foreach (collect([$base, $quote])->sort()->values() as $asset) {
                $wallet = Wallet::where('user_id', $user->id)->where('asset', $asset)->lockForUpdate()->first();

                if (! $wallet) {
                    $wallet = Wallet::create(['user_id' => $user->id, 'asset' => $asset, 'balance' => '0']);
                }

                $wallets[$asset] = $wallet;
            }

            $baseWallet = $wallets[$base];
            $quoteWallet = $wallets[$quote];

            if ($side === 'buy') {
                $totalDebit = bcadd($grossTotal, $fee, 8);

                if (bccomp($quoteWallet->balance, $totalDebit, 8) === -1) {
                    throw ValidationException::withMessages([
                        'amount' => "Saldo {$quote} tidak mencukupi. Saldo tersedia: ".rtrim(rtrim($quoteWallet->balance, '0'), '.')." {$quote}.",
                    ]);
                }

                $quoteWallet->update(['balance' => bcsub($quoteWallet->balance, $totalDebit, 8)]);
                $baseWallet->update(['balance' => bcadd($baseWallet->balance, $amountBase, 8)]);
            } else {
                if (bccomp($baseWallet->balance, $amountBase, 8) === -1) {
                    throw ValidationException::withMessages([
                        'amount' => "Saldo {$base} tidak mencukupi. Saldo tersedia: ".rtrim(rtrim($baseWallet->balance, '0'), '.')." {$base}.",
                    ]);
                }

                $netCredit = bcsub($grossTotal, $fee, 8);
                $baseWallet->update(['balance' => bcsub($baseWallet->balance, $amountBase, 8)]);
                $quoteWallet->update(['balance' => bcadd($quoteWallet->balance, $netCredit, 8)]);
            }

            return Trade::create([
                'user_id' => $user->id,
                'pair' => $pair,
                'side' => $side,
                'amount' => $amountBase,
                'price' => $price,
                'fee' => $fee,
                'total' => $grossTotal,
                'status' => 'completed',
            ]);
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parsePair(string $pair): array
    {
        $parts = explode('/', strtoupper($pair));

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw ValidationException::withMessages(['pair' => 'Pasangan market tidak valid.']);
        }

        return [$parts[0], $parts[1]];
    }
}
