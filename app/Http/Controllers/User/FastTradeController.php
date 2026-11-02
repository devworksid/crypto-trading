<?php

namespace App\Http\Controllers\User;

use App\Contracts\MarketDataProvider;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFastTradeRequest;
use App\Models\FastTrade;
use App\Models\Wallet;
use App\Services\MarketData\OrderBookService;
use App\Services\Trading\FastTradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FastTradeController extends Controller
{
    public function index(Request $request, FastTradingService $fastTradingService, MarketDataProvider $marketData): View
    {
        $user = $request->user();

        // Settle anything that expired since the user's last visit so the
        // page never shows a stale "active" position past its countdown.
        $fastTradingService->settleExpiredForUser($user);

        $activeTrades = $user->fastTrades()->where('status', 'active')->latest()->get();
        $recentSettled = $user->fastTrades()->where('status', 'settled')->latest()->limit(10)->get();
        $pendingPayouts = $user->fastTrades()->where('result', 'win')->where('payout_status', 'pending')->latest()->get();

        // Only a handful of payout cards are rendered inline. Each card is a
        // full tracker (ring + stepper + live polling), so a user with a dozen
        // wins awaiting admin approval used to get a column a screen-and-a-half
        // long — which pushed the order ticket itself below the fold and read
        // as spam rather than as information. The full set stays available
        // behind "Lihat semua".
        $visiblePayouts = $pendingPayouts->take(config('fast_trading.payout_cards_visible', 3));
        $pendingPayoutTotal = $pendingPayouts->sum(fn ($trade) => (float) ($trade->payout_amount ?? 0));

        $symbols = collect($marketData->listSymbols())->reject(fn ($s) => $s === 'USDT')->values();
        $quotes = $symbols->mapWithKeys(fn ($s) => [$s => $marketData->getQuote($s)]);

        $initialSymbol = $symbols->first();

// Only offer timeframes the active source can actually fill with real
// OHLCV. Binance's /api/v3/klines covers all of them; Indodax has no
// per-pair history at all, so on an Indodax-only deployment the selector
// is empty and the chart shows its "no data" state. Offering a timeframe
// here that renders nothing (or worse, another asset's prices) is the
// failure mode this avoids.
//
// PENTING: huruf besar kecil di sini bukan gaya penulisan. Di Binance
// '1m' = 1 menit dan '1M' = 1 bulan, jadi '3M' pun tidak ada sama
// sekali (interval kalender Binance berhenti di 1M). Kalau label ini
// dinormalisasi ke huruf kecil, chart 1Bulan akan diam-diam diisi data
// 1 menit.
$candleTimeframes = config('services.binance.enabled')
    ? ['1m', '5m', '15m', '1H', '4H', '1D', '1W', '1M']
    : [];

        $candles = $initialSymbol && $candleTimeframes !== []
            ? $marketData->getCandles($initialSymbol, '1m', 150)
            : [];

        $walletBalance = Wallet::where('user_id', $user->id)->where('asset', 'USDT')->value('balance') ?? '0';

        return view('users.fast-trading.index', [
            'activeTrades' => $activeTrades,
            'recentSettled' => $recentSettled,
            'pendingPayouts' => $pendingPayouts,
            'visiblePayouts' => $visiblePayouts,
            'hiddenPayoutCount' => max(0, $pendingPayouts->count() - $visiblePayouts->count()),
            'pendingPayoutTotal' => $pendingPayoutTotal,
            'symbols' => $symbols,
            'quotes' => $quotes,
            'durations' => config('fast_trading.durations'),
            'payoutMultipliers' => config('fast_trading.payout_multipliers'),
            'minAmount' => config('fast_trading.min_amount'),
            'maxAmount' => config('fast_trading.max_amount'),
            'payoutMultiplier' => config('fast_trading.payout_multiplier'),
            'initialSymbol' => $initialSymbol,
            'candles' => $candles,
            // Seeded server-side so the panel under the chart has real levels on
            // first paint. The client refetches whenever the symbol changes.
            'initialOrderBook' => app(OrderBookService::class)->get((string) $initialSymbol),
            'candleTimeframes' => $candleTimeframes,
            'binanceSymbols' => array_keys(config('market.binance_pairs')),
            'walletBalance' => (float) $walletBalance,
            'livePollIntervalMs' => $this->livePollIntervalMs(),
            'smoothLive' => [
                'enabled' => (bool) config('market.smooth_live_ticks', true),
                'amplitude' => (float) config('market.smooth_amplitude_pct', 0.0005),
                'periodMs' => (int) max(500, config('market.smooth_period_ms', 6000)),
                'showBadge' => (bool) config('market.smooth_show_badge', true),
            ],
        ]);
    }

    /**
     * How often the client re-polls live quotes, in milliseconds.
     *
     * These polls are pure cache reads — app:refresh-market-prices warms the
     * prices on the scheduler's own process, so this interval only decides
     * how promptly the screen reflects an already-fetched price. That is why
     * it tracks the scheduler's cadence and is deliberately kept independent
     * of the cache TTL: binding the two (both 1s at one point) meant every
     * poll arrived just after the entry expired and paid its own ~0.6s
     * upstream round trip, saturating the single-threaded dev server enough
     * to make this form's own POST look frozen.
     */
    private function livePollIntervalMs(): int
    {
        return (int) max(250, config('market.client_poll_interval_ms', 1000));
    }

    public function store(StoreFastTradeRequest $request, FastTradingService $fastTradingService): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $fastTradingService->open(
                $request->user(),
                $validated['pair'],
                $validated['side'],
                $validated['amount'],
                (int) $validated['duration'],
            );
        } catch (ValidationException $e) {
            return redirect()->route('fast-trading.index')->withErrors($e->errors())->withInput();
        }

        return redirect()->route('fast-trading.index')->with('status', 'position-opened');
    }

/**
 * Polled by the countdown/payout-tracker after expiry so the UI can tell the
 * difference between "settled, reload to show it" and "still waiting".
 *
 * `status` matters because settlement is deferred, not forced, when the exit
 * price can't be read (see FastTradingService::settle()). Without it the page
 * has no way to know a position is legitimately still open, and used to reload
 * itself in a tight loop for the whole grace window.
 */
public function status(Request $request, FastTrade $fastTrade): JsonResponse
{
    abort_unless($fastTrade->user_id === $request->user()->id, 403);

    return response()->json([
        'status' => $fastTrade->status,
        'result' => $fastTrade->result,
        'payout_status' => $fastTrade->payout_status,
        'payout_amount' => $fastTrade->payout_amount,
        'exit_price' => $fastTrade->exit_price,
        'expires_at' => $fastTrade->expires_at->timestamp,
    ]);
}
}
