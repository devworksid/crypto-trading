<?php

namespace App\Services\Trading;

use App\Contracts\MarketDataProvider;
use App\Models\FastTrade;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\AdminEventNotification;
use App\Notifications\FastTradePayoutUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Fast (binary-option style) trading: stake is debited when the position
 * opens, and the win/lose/draw outcome is decided purely by comparing the
 * entry price to the market price at expiry — never chosen by an admin,
 * and never random. `side` is a directional prediction ('up'/'down'), not
 * a spot buy/sell.
 *
 * Payout confirmation: a 'lose' forfeits the stake already debited at open
 * (nothing further to move) and a 'draw' just refunds that same stake
 * (never more) — both finalize automatically. A 'win' creates new profit,
 * so it lands in `payout_status = 'pending'` and the wallet is only
 * credited once an admin confirms via confirmPayout(). The admin cannot
 * change who won — only authorize releasing an already-determined payout.
 */
class FastTradingService
{
    public function __construct(private readonly MarketDataProvider $marketData) {}

    public function open(User $user, string $pair, string $side, string $amount, int $durationSeconds): FastTrade
    {
        [$base, $quote] = $this->parsePair($pair);

        if ($quote !== 'USDT' || ! in_array($base, $this->marketData->listSymbols(), true) || $base === 'USDT') {
            throw ValidationException::withMessages(['pair' => 'Market ini tidak tersedia atau tidak didukung.']);
        }

        if (! in_array($side, ['up', 'down'], true)) {
            throw ValidationException::withMessages(['side' => 'Arah prediksi tidak valid.']);
        }

        if (! array_key_exists($durationSeconds, config('fast_trading.durations'))) {
            throw ValidationException::withMessages(['duration' => 'Durasi tidak valid.']);
        }

        if (bccomp($amount, (string) config('fast_trading.min_amount'), 8) === -1
            || bccomp($amount, (string) config('fast_trading.max_amount'), 8) === 1) {
            throw ValidationException::withMessages(['amount' => 'Jumlah di luar batas yang diizinkan.']);
        }

        $quoteData = $this->marketData->getQuote($base);

        if (! $quoteData) {
            throw ValidationException::withMessages(['pair' => 'Harga pasar sedang tidak tersedia.']);
        }

        $entryPrice = decimal_string($quoteData['price']);
        
        // Get payout multiplier based on selected duration
        $payoutMultipliers = config('fast_trading.payout_multipliers');
        $payoutMultiplier = (string) ($payoutMultipliers[$durationSeconds] ?? config('fast_trading.payout_multiplier'));

        $trade = DB::transaction(function () use ($user, $pair, $side, $amount, $durationSeconds, $entryPrice, $payoutMultiplier) {
            $wallet = Wallet::where('user_id', $user->id)->where('asset', 'USDT')->lockForUpdate()->first();

            if (! $wallet || bccomp($wallet->balance, $amount, 8) === -1) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo USDT tidak mencukupi. Saldo tersedia: '.rtrim(rtrim($wallet->balance ?? '0', '0'), '.').' USDT.',
                ]);
            }

            $wallet->update(['balance' => bcsub($wallet->balance, $amount, 8)]);

            return FastTrade::create([
                'user_id' => $user->id,
                'pair' => $pair,
                'side' => $side,
                'amount' => $amount,
                'entry_price' => $entryPrice,
                'duration_seconds' => $durationSeconds,
                'payout_multiplier' => $payoutMultiplier,
                'status' => 'active',
                'expires_at' => now()->addSeconds($durationSeconds),
            ]);
        });

        User::where('role', 'admin')->each(
            fn (User $admin) => $admin->notify(new AdminEventNotification(
                'Trade Cepat Baru',
                "{$user->name} membuka posisi {$pair} (".($side === 'up' ? 'naik' : 'turun').') sebesar '.rtrim(rtrim($amount, '0'), '.').' USDT.',
                route('admin.fast-trades.show', $trade),
            )),
        );

        return $trade;
    }

/**
 * Settle one fast trade if it has expired. Safe to call redundantly
 * (e.g. from both a scheduled command and a page load) — locks the row
 * and re-checks status before doing anything.
 *
 * Returns true only when the trade was actually settled. It stays 'active'
 * (and this returns false) while the exit price is still unreadable and the
 * grace window has not passed, so a caller counting settlements does not
 * report deferred positions as finished.
 */
public function settle(int $fastTradeId): bool
{
    $result = DB::transaction(function () use ($fastTradeId) {
            $trade = FastTrade::query()->lockForUpdate()->find($fastTradeId);

            if (! $trade || $trade->status !== 'active' || now()->lt($trade->expires_at)) {
                return null;
            }

            $quoteData = $this->marketData->getQuote($this->baseAsset($trade->pair));

            if (! $quoteData) {
                // No exit price. Substituting the entry price here would make
                // exit === entry, which resolves to 'draw' and silently refunds
                // the stake — so the outcome of a real-money position would be
                // decided by a network hiccup rather than by the market.
                //
                // Instead: keep retrying while the outage might still be short,
                // then refund once the grace window is well past. Refunding is
                // the safe direction — it never costs the user their stake, and
                // it is auditable, whereas a guessed 'lose' would not be.
                $grace = (int) config('fast_trading.settle_grace_seconds', 300);

                if (now()->lt($trade->expires_at->copy()->addSeconds($grace))) {
                    Log::warning('Fast trade settlement deferred: no market price available.', [
                        'fast_trade_id' => $trade->id,
                        'pair' => $trade->pair,
                        'grace_seconds' => $grace,
                    ]);

                    return null;
                }

                Log::error('Fast trade settled as a draw: still no market price after the grace window.', [
                    'fast_trade_id' => $trade->id,
                    'pair' => $trade->pair,
                    'expired_minutes_ago' => $trade->expires_at->diffInMinutes(now()),
                ]);

                $exitPrice = (string) $trade->entry_price;
            } else {
                $exitPrice = decimal_string($quoteData['price']);
            }

            $comparison = bccomp($exitPrice, (string) $trade->entry_price, 8);
            $payoutStatus = null;

            if ($comparison === 0) {
                $result = 'draw';
                $payout = (string) $trade->amount;
            } elseif (($comparison === 1 && $trade->side === 'up') || ($comparison === -1 && $trade->side === 'down')) {
                $result = 'win';
                $payout = bcmul((string) $trade->amount, (string) $trade->payout_multiplier, 8);
                $payoutStatus = 'pending';
            } else {
                $result = 'lose';
                $payout = '0';
            }

            // A draw just returns the stake already debited at open — no new
            // profit, so it's refunded immediately like a loss finalizes
            // immediately. Only a 'win' (new profit) waits on admin confirmation.
            if ($result === 'draw' && bccomp($payout, '0', 8) === 1) {
                $wallet = Wallet::where('user_id', $trade->user_id)->where('asset', 'USDT')->lockForUpdate()->first();

                if (! $wallet) {
                    $wallet = Wallet::create(['user_id' => $trade->user_id, 'asset' => 'USDT', 'balance' => '0']);
                }

                $wallet->update(['balance' => bcadd($wallet->balance, $payout, 8)]);
            }

            $trade->update([
                'exit_price' => $exitPrice,
                'result' => $result,
                'payout_amount' => $payout,
                'payout_status' => $payoutStatus,
                'status' => 'settled',
                'settled_at' => now(),
            ]);

            return $result;
        });

        if ($result === 'win') {
            $trade = FastTrade::findOrFail($fastTradeId);
            $user = $trade->user;
            $summary = rtrim(rtrim((string) $trade->payout_amount, '0'), '.');

            User::where('role', 'admin')->each(
                fn (User $admin) => $admin->notify(new AdminEventNotification(
                    'Menunggu Konfirmasi Payout',
                    "{$user->name} menang pada {$trade->pair} — payout {$summary} USDT menunggu konfirmasi Anda.",
                    route('admin.fast-trades.show', $trade),
                )),
            );
        }

        return $result !== null;
    }

    /**
     * Admin confirms a win and releases the payout to the user's USDT
     * wallet. Cannot change the result — only ever operates on a trade
     * already determined as 'win' by settle().
     */
    public function confirmPayout(FastTrade $trade, User $admin): void
    {
        DB::transaction(function () use ($trade, $admin) {
            $locked = FastTrade::query()->lockForUpdate()->find($trade->id);

            if (! $locked || $locked->result !== 'win' || $locked->payout_status !== 'pending') {
                throw ValidationException::withMessages(['payout' => 'This payout is not pending confirmation.']);
            }

            $wallet = Wallet::where('user_id', $locked->user_id)->where('asset', 'USDT')->lockForUpdate()->first();

            if (! $wallet) {
                $wallet = Wallet::create(['user_id' => $locked->user_id, 'asset' => 'USDT', 'balance' => '0']);
            }

            $wallet->update(['balance' => bcadd($wallet->balance, $locked->payout_amount, 8)]);

            $locked->update([
                'payout_status' => 'completed',
                'payout_confirmed_by' => $admin->id,
                'payout_confirmed_at' => now(),
            ]);
        });

        $trade->refresh();
        $trade->user->notify(new FastTradePayoutUpdated($trade, 'completed'));
    }

    /**
     * Admin denies a pending win payout (e.g. suspected exploit/dispute).
     * No wallet credit happens — the stake stays forfeited as debited at
     * open, same as a genuine loss, but the decision is logged and
     * auditable via the reason.
     */
    public function rejectPayout(FastTrade $trade, User $admin, string $reason): void
    {
        if ($trade->result !== 'win' || $trade->payout_status !== 'pending') {
            throw ValidationException::withMessages(['payout' => 'This payout is not pending confirmation.']);
        }

        $trade->update([
            'payout_status' => 'rejected',
            'payout_confirmed_by' => $admin->id,
            'payout_confirmed_at' => now(),
            'payout_rejection_reason' => $reason,
        ]);

        $trade->user->notify(new FastTradePayoutUpdated($trade, 'rejected'));
    }

    public function settleExpiredForUser(User $user): void
    {
        FastTrade::where('user_id', $user->id)
            ->where('status', 'active')
            ->where('expires_at', '<=', now())
            ->pluck('id')
            ->each(fn ($id) => $this->settle($id));
    }

/**
 * @return array{0: int, 1: int} [settled, deferred]
 */
public function settleAllExpired(): array
{
    $ids = FastTrade::where('status', 'active')->where('expires_at', '<=', now())->pluck('id');
    $settled = 0;

    foreach ($ids as $id) {
        if ($this->settle($id)) {
            $settled++;
        }
    }

    // Surfaced separately so a stalled settlement loop is visible in the
    // scheduler output instead of looking like a quiet, healthy no-op.
    return [$settled, $ids->count() - $settled];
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

    private function baseAsset(string $pair): string
    {
        return explode('/', strtoupper($pair))[0] ?? '';
    }
}
