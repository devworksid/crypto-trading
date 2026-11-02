<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\MarketDataProvider;
use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\FastTrade;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(MarketDataProvider $marketData): View
    {
        $userStats = [
            'total' => User::where('role', 'user')->count(),
            'active' => User::where('role', 'user')->where('account_status', 'active')->count(),
            'frozen' => User::where('role', 'user')->where('account_status', 'frozen')->count(),
            'kyc_pending' => User::where('role', 'user')->where('kyc_status', 'pending')->count(),
            'kyc_verified' => User::where('role', 'user')->where('kyc_status', 'verified')->count(),
        ];

        $pendingDeposits = Deposit::where('status', 'pending')->count();
        $pendingWithdrawals = Withdrawal::where('status', 'pending')->count();
        $pendingPayouts = FastTrade::where('payout_status', 'pending')->count();

        $totalAssetValue = Wallet::query()
            ->selectRaw('asset, SUM(balance) as total_balance')
            ->groupBy('asset')
            ->get()
            ->sum(function ($row) use ($marketData) {
                $price = $row->asset === 'USDT' ? 1.0 : ($marketData->getPrice($row->asset) ?? 0.0);

                return (float) $row->total_balance * $price;
            });

        $totalTrades = Trade::count();
        $totalTradingVolume = (float) Trade::where('status', 'completed')
            ->selectRaw('COALESCE(SUM(total), SUM(amount * price)) as volume')
            ->value('volume');

        $recentDeposits = Deposit::with('user:id,name,email')->latest()->limit(5)->get();
        $recentWithdrawals = Withdrawal::with('user:id,name,email')->latest()->limit(5)->get();

        // Spot + Fast Trading merged into one activity feed so admins see
        // everything happening on the platform in one place.
        $recentSpotTrades = Trade::with('user:id,name,email')->latest()->limit(5)->get()
            ->map(fn ($t) => ['type' => 'spot', 'user' => $t->user, 'pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'status' => $t->status, 'date' => $t->created_at]);

        $recentFastTrades = FastTrade::with('user:id,name,email')->latest()->limit(5)->get()
            ->map(fn ($t) => ['type' => 'fast', 'user' => $t->user, 'pair' => $t->pair, 'side' => $t->side, 'amount' => $t->amount, 'status' => $t->result ? ucfirst($t->result) : ucfirst($t->status), 'date' => $t->created_at]);

        $recentTrades = $recentSpotTrades->concat($recentFastTrades)->sortByDesc('date')->take(5)->values();

        $chartDays = 30;
        $chartStart = now()->subDays($chartDays - 1)->startOfDay();

        $dailyDeposits = Deposit::where('status', 'approved')
            ->where('created_at', '>=', $chartStart)
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dailyWithdrawals = Withdrawal::where('status', 'approved')
            ->where('created_at', '>=', $chartStart)
            ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $chartLabels = collect();
        $chartDeposits = collect();
        $chartWithdrawals = collect();

        for ($i = $chartDays - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $chartLabels->push(now()->subDays($i)->format('d M'));
            $chartDeposits->push((float) ($dailyDeposits[$date] ?? 0));
            $chartWithdrawals->push((float) ($dailyWithdrawals[$date] ?? 0));
        }

        return view('admin.dashboard', [
            'userStats' => $userStats,
            'pendingDeposits' => $pendingDeposits,
            'pendingWithdrawals' => $pendingWithdrawals,
            'pendingPayouts' => $pendingPayouts,
            'totalAssetValue' => $totalAssetValue,
            'totalTrades' => $totalTrades,
            'totalTradingVolume' => $totalTradingVolume,
            'recentDeposits' => $recentDeposits,
            'recentWithdrawals' => $recentWithdrawals,
            'recentTrades' => $recentTrades,
            'chartLabels' => $chartLabels,
            'chartDeposits' => $chartDeposits,
            'chartWithdrawals' => $chartWithdrawals,
        ]);
    }
}
