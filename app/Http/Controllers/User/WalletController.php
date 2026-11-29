<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Wallet\PortfolioService;
use App\Services\Wallet\PortfolioSnapshotService;
use App\Services\Wallet\TransactionHistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, PortfolioService $portfolioService, TransactionHistoryService $historyService): View
    {
        $user = $request->user();
        $asset = $request->input('asset');

        return view('users.wallet.index', [
            'portfolio' => $portfolioService->forUser($user),
            'history' => $historyService->forUser($user, $asset, (int) $request->input('page', 1)),
            'selectedAsset' => $asset,
            'chartRanges' => PortfolioSnapshotService::RANGES,
            'livePollIntervalMs' => (int) max(250, config('market.client_poll_interval_ms', 1000)),
        ]);
    }

    /**
     * Live portfolio valuation, polled client-side so the Dashboard and
     * Wallet pages tick in real time as the mock market price moves.
     *
     * server_time lets the wallet chart bucket live ticks on the server's
     * clock rather than the device's. Every other field is unchanged — the
     * Dashboard polls this too.
     */
    public function value(Request $request, PortfolioService $portfolioService, PortfolioSnapshotService $snapshots): JsonResponse
    {
        $user = $request->user();
        $portfolio = $portfolioService->forUser($user);

        $this->recordSnapshotSafely($snapshots, $user, (float) $portfolio['total_value']);

        return response()->json([
            'server_time' => now()->getTimestamp(),
            'total_value' => $portfolio['total_value'],
            'available_balance' => $portfolio['available_balance'],
            'holdings' => $portfolio['holdings']->map(fn ($h) => [
                'asset' => $h['asset'],
                'balance' => $h['balance'],
                'price' => $h['price'],
                'value' => $h['value'],
                'allocation' => $h['allocation'],
            ])->values(),
        ]);
    }

    /**
     * OHLC candles of the signed-in user's total portfolio value.
     *
     * range: 1M | 5M | 15M | 1H (bucket of 1 / 5 / 15 / 60 MINUTES — "M" is
     * minute here, not month) or ALL (whole history, bucket chosen
     * automatically). Anything else is rejected with 422, never substituted.
     * Only the authenticated user's snapshots are read; no user id is taken
     * from input.
     */
    public function chart(Request $request, PortfolioService $portfolioService, PortfolioSnapshotService $snapshots): JsonResponse
    {
        $validated = $request->validate([
            'range' => ['required', 'string', Rule::in(PortfolioSnapshotService::RANGES)],
        ]);

        $user = $request->user();

        // Make sure the current value is in the series (throttled), so a user
        // with no history yet still gets a first candle instead of nothing.
        $this->recordSnapshotSafely($snapshots, $user, (float) $portfolioService->forUser($user)['total_value']);

        $now = now();
        $result = $snapshots->candles($user, $validated['range'], $now);

        return response()->json([
            'range' => $validated['range'],
            'bucket_seconds' => $result['bucket_seconds'],
            'candles' => $result['candles'],
            'server_time' => $now->getTimestamp(),
        ]);
    }

    /**
     * Snapshot writes are a side effect of the poll; they must never break
     * the poll itself (the Dashboard depends on value()).
     */
    private function recordSnapshotSafely(PortfolioSnapshotService $snapshots, User $user, float $totalValue): void
    {
        try {
            $snapshots->recordThrottled($user, $totalValue);
        } catch (\Throwable $e) {
            Log::warning('Portfolio snapshot write failed.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
