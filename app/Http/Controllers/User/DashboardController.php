<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Trading\FastTradingService;
use App\Services\Wallet\PortfolioService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PortfolioService $portfolioService, FastTradingService $fastTradingService): View
    {
        $user = $request->user();
        $portfolio = $portfolioService->forUser($user);

        // Settle any fast trades that expired since the user's last visit so
        // "active" here never shows something that has actually finished.
        $fastTradingService->settleExpiredForUser($user);

        $pendingDeposits = $user->deposits()->where('status', 'pending')->latest()->get();
        $pendingWithdrawals = $user->withdrawals()->where('status', 'pending')->latest()->get();

        // Spot market orders settle instantly, so "active" trades in practice
        // means open Fast Trading positions; both sources are merged here so
        // the dashboard reflects a single, real trading-activity feed.
        $activeSpot = $user->trades()
            ->whereNotIn('status', ['completed', 'settled', 'cancelled', 'rejected'])
            ->latest()
            ->get()
            ->map(fn ($t) => ['pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'price' => $t->price, 'status' => $t->status, 'date' => $t->created_at]);

        $activeFast = $user->fastTrades()->where('status', 'active')->latest()->get()
            ->map(fn ($t) => ['pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'price' => $t->entry_price, 'status' => 'active', 'date' => $t->created_at]);

        $activeTrades = $activeSpot->concat($activeFast)->sortByDesc('date')->values();

        $settledSpot = $user->trades()
            ->whereIn('status', ['completed', 'settled'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($t) => ['pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'price' => $t->price, 'status' => $t->status, 'date' => $t->created_at]);

        // A win's status here reflects payout_status (pending admin confirmation
        // vs actually credited), not just the price-determined result — the
        // profit isn't in the wallet until an admin confirms it.
        $settledFast = $user->fastTrades()->where('status', 'settled')->latest()->limit(5)->get()
            ->map(fn ($t) => ['pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'price' => $t->entry_price, 'status' => match (true) {
                $t->result === 'win' && $t->payout_status === 'completed' => 'completed',
                $t->result === 'win' && $t->payout_status === 'rejected' => 'rejected',
                $t->result === 'win' => 'pending',
                $t->result === 'lose' => 'failed',
                default => 'pending',
            }, 'date' => $t->created_at]);

        $recentSettledTrades = $settledSpot->concat($settledFast)->sortByDesc('date')->take(5)->values();

        $recentTransactions = $user->deposits()->latest()->limit(5)->get()
            ->map(fn ($d) => [
                'type' => 'Deposit',
                'asset' => $d->asset,
                'amount' => $d->amount,
                'status' => $d->status,
                'date' => $d->created_at,
            ])
            ->concat($user->withdrawals()->latest()->limit(5)->get()->map(fn ($w) => [
                'type' => 'Withdrawal',
                'asset' => $w->asset,
                'amount' => $w->amount,
                'status' => $w->status,
                'date' => $w->created_at,
            ]))
            ->concat($user->trades()->latest()->limit(5)->get()->map(fn ($t) => [
                'type' => ucfirst($t->side),
                'asset' => $t->pair,
                'amount' => $t->amount,
                'status' => $t->status,
                'date' => $t->created_at,
            ]))
            ->sortByDesc('date')
            ->take(10)
            ->values();

        return view('users.dashboard', [
            'user' => $user,
            'portfolio' => $portfolio,
            'pendingDeposits' => $pendingDeposits,
            'pendingWithdrawals' => $pendingWithdrawals,
            'activeTrades' => $activeTrades,
            'recentSettledTrades' => $recentSettledTrades,
            'recentTransactions' => $recentTransactions,
        ]);
    }
}
