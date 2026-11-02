<?php

namespace App\Services\Wallet;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Merges deposits, withdrawals, trades, and admin balance adjustments into a
 * single chronological ledger for a user. Used by the Wallet page; the
 * dashboard keeps its own lightweight "recent 10" preview since that's a
 * different (smaller, deposit/withdrawal/trade-only) use case.
 */
class TransactionHistoryService
{
    public function forUser(User $user, ?string $asset = null, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        $entries = $this->deposits($user, $asset)
            ->concat($this->withdrawals($user, $asset))
            ->concat($this->trades($user, $asset))
            ->concat($this->adjustments($user, $asset))
            ->sortByDesc('date')
            ->values();

        $page = max($page, 1);

        return new LengthAwarePaginator(
            $entries->slice(($page - 1) * $perPage, $perPage)->values(),
            $entries->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }

    private function deposits(User $user, ?string $asset): Collection
    {
        return $user->deposits()
            ->when($asset, fn ($q) => $q->where('asset', $asset))
            ->get()
            ->map(fn ($d) => [
                'type' => 'Deposit',
                'asset' => $d->asset,
                'amount' => $d->amount,
                'direction' => 'in',
                'status' => $d->status,
                'date' => $d->created_at,
            ]);
    }

    private function withdrawals(User $user, ?string $asset): Collection
    {
        return $user->withdrawals()
            ->when($asset, fn ($q) => $q->where('asset', $asset))
            ->get()
            ->map(fn ($w) => [
                'type' => 'Withdrawal',
                'asset' => $w->asset,
                'amount' => $w->amount,
                'direction' => 'out',
                'status' => $w->status,
                'date' => $w->created_at,
            ]);
    }

    private function trades(User $user, ?string $asset): Collection
    {
        return $user->trades()
            ->when($asset, fn ($q) => $q->where('pair', 'like', "{$asset}%"))
            ->get()
            ->map(fn ($t) => [
                'type' => ucfirst($t->side).' ('.$t->pair.')',
                'asset' => $t->pair,
                'amount' => $t->amount,
                'direction' => $t->side === 'buy' ? 'in' : 'out',
                'status' => $t->status,
                'date' => $t->created_at,
            ]);
    }

    private function adjustments(User $user, ?string $asset): Collection
    {
        return $user->adjustmentHistories()
            ->when($asset, fn ($q) => $q->where('asset', $asset))
            ->get()
            ->map(fn ($a) => [
                'type' => 'Admin '.ucfirst($a->type),
                'asset' => $a->asset,
                'amount' => $a->amount,
                'direction' => $a->type === 'add' ? 'in' : 'out',
                'status' => 'completed',
                'date' => $a->created_at,
            ]);
    }
}
