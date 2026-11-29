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
use Illuminate\Support\Facades\Log;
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

        // Only a handful of payout cards are rendered inline. Each card is a
        // full tracker (ring + stepper + live polling), so a user with a dozen
        // wins awaiting admin approval used to get a column a screen-and-a-half
        // long — which pushed the order ticket itself below the fold and read
        // as spam rather than as information. The full set stays available
        // behind "Lihat semua", which now loads it on demand (pendingPayouts()).
        //
        // Only the visible rows are loaded, and the badge count and total ride
        // along on those same rows: window aggregates are computed over the
        // whole filtered set BEFORE the LIMIT applies, so one query returns
        // 3 rows + the totals for all of them (MariaDB 10.2+/MySQL 8/SQLite).
        $visiblePayouts = $user->fastTrades()
            ->where('result', 'win')
            ->where('payout_status', 'pending')
            ->select('fast_trades.*')
            ->selectRaw('COUNT(*) OVER () AS pending_count_all, SUM(payout_amount) OVER () AS pending_total_all')
            ->latest()
            ->limit((int) config('fast_trading.payout_cards_visible', 3))
            ->get();
        $pendingPayoutCount = (int) ($visiblePayouts->first()->pending_count_all ?? 0);
        $pendingPayoutTotal = (float) ($visiblePayouts->first()->pending_total_all ?? 0);

        $symbols = collect($marketData->listSymbols())->reject(fn ($s) => $s === 'USDT')->values();
        $quotes = $symbols->mapWithKeys(fn ($s) => [$s => $marketData->getQuote($s)]);

        // The chart opens on the first symbol that actually has candles, so a
        // non-Binance asset (e.g. XAU) can never be the initial empty chart.
        $binancePairs = (array) config('market.binance_pairs', []);
        $initialSymbol = $symbols->first(fn ($s) => isset($binancePairs[$s])) ?? $symbols->first();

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
        $candleTimeframes = $this->candleTimeframes();

        // Candles are NOT fetched here any more. The upstream call could take
        // seconds (and fail), holding up the whole page; the chart now loads
        // them from candles() below — the same endpoint used when the symbol or
        // timeframe changes — and shows its own loading / error state.

        $walletBalance = Wallet::where('user_id', $user->id)->where('asset', 'USDT')->value('balance') ?? '0';

        return view('users.fast-trading.index', [
            'activeTrades' => $activeTrades,
            'recentSettled' => $recentSettled,
            'pendingPayoutCount' => $pendingPayoutCount,
            'visiblePayouts' => $visiblePayouts,
            'hiddenPayoutCount' => max(0, $pendingPayoutCount - $visiblePayouts->count()),
            'pendingPayoutTotal' => $pendingPayoutTotal,
            'symbols' => $symbols,
            'quotes' => $quotes,
            'durations' => config('fast_trading.durations'),
            'payoutMultipliers' => config('fast_trading.payout_multipliers'),
            'minAmount' => config('fast_trading.min_amount'),
            'maxAmount' => config('fast_trading.max_amount'),
            'payoutMultiplier' => config('fast_trading.payout_multiplier'),
            'initialSymbol' => $initialSymbol,
            // Seeded server-side so the panel under the chart has real levels on
            // first paint. The client refetches whenever the symbol changes.
            'initialOrderBook' => app(OrderBookService::class)->get((string) $initialSymbol),
            'candleTimeframes' => $candleTimeframes,
            'binanceSymbols' => array_keys($binancePairs),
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

    /**
     * Rows for the "Semua Proses Kemenangan" modal, fetched when it is opened
     * so index() no longer hydrates every pending payout on each page view.
     * Same markup as before (users.fast-trading.partials.pending-payout-rows).
     */
    public function pendingPayouts(Request $request): View
    {
        $pendingPayouts = $request->user()->fastTrades()
            ->where('result', 'win')
            ->where('payout_status', 'pending')
            ->latest()
            ->limit(200)
            ->get(['id', 'pair', 'amount', 'payout_amount', 'settled_at', 'created_at']);

        return view('users.fast-trading.partials.pending-payout-rows', [
            'pendingPayouts' => $pendingPayouts,
        ]);
    }

    /**
     * Batched status for the payout trackers and expired-position countdowns.
     * One request per poll cycle for every card on the page, instead of one
     * interval per card; same fields as status().
     */
    public function statuses(Request $request): JsonResponse
    {
        $ids = collect(explode(',', (string) $request->query('ids', '')))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(50)
            ->values();

        $trades = $ids->isEmpty()
            ? collect()
            : $request->user()->fastTrades()
                ->whereIn('id', $ids)
                ->get(['id', 'status', 'result', 'payout_status', 'payout_amount', 'exit_price', 'expires_at']);

        return response()->json([
            'trades' => $trades->mapWithKeys(fn (FastTrade $t) => [$t->id => [
                'status' => $t->status,
                'result' => $t->result,
                'payout_status' => $t->payout_status,
                'payout_amount' => $t->payout_amount,
                'exit_price' => $t->exit_price,
                'expires_at' => $t->expires_at->timestamp,
            ]]),
        ]);
    }

    /**
     * Timeframe labels offered by the chart selector, exactly as sent back by
     * the client. Case is significant: '1m' is a minute, '1M' a month.
     *
     * @return list<string>
     */
    private function candleTimeframes(): array
    {
        return config('services.binance.enabled')
            ? ['1m', '5m', '15m', '1H', '4H', '1D', '1W', '1M']
            : [];
    }

    /**
     * Candles for the Fast Trading chart: initial load, symbol switch,
     * timeframe switch, and the "Coba lagi" button all come through here.
     *
     * Kept separate from MarketController::candles() on purpose: that endpoint
     * speaks the market page's lowercase vocabulary ('1h', '1mo') and silently
     * substitutes '1h' for anything it does not know — so this selector's
     * '1H', '4H', '1D', '1W' and '1M' all quietly rendered hourly candles.
     * Here the label is matched exactly and an unknown one is rejected.
     *
     * status: ok | unsupported (no Binance pair, e.g. XAU) | unavailable
     * (upstream failed and no last-good copy) | invalid_timeframe.
     */
    public function candles(Request $request, string $symbol, MarketDataProvider $marketData): JsonResponse
    {
        $symbol = strtoupper($symbol);
        $timeframe = (string) $request->query('tf', '1m');

        if (! in_array($timeframe, $this->candleTimeframes(), true)) {
            return response()->json([
                'status' => 'invalid_timeframe',
                'symbol' => $symbol,
                'timeframe' => $timeframe,
                'candles' => [],
            ], 422);
        }

        if (! array_key_exists($symbol, (array) config('market.binance_pairs', []))) {
            return response()->json([
                'status' => 'unsupported',
                'symbol' => $symbol,
                'timeframe' => $timeframe,
                'candles' => [],
            ]);
        }

        try {
            $candles = $marketData->getCandles($symbol, $timeframe, 150);
        } catch (\Throwable $e) {
            Log::warning('Fast Trading candle load failed.', [
                'symbol' => $symbol,
                'timeframe' => $timeframe,
                'error' => $e->getMessage(),
            ]);

            $candles = [];
        }

        if ($candles === []) {
            return response()->json([
                'status' => 'unavailable',
                'symbol' => $symbol,
                'timeframe' => $timeframe,
                'candles' => [],
            ], 503);
        }

        return response()->json([
            'status' => 'ok',
            'symbol' => $symbol,
            'timeframe' => $timeframe,
            'candles' => $candles,
        ]);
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
