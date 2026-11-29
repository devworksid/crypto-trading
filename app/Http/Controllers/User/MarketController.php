<?php

namespace App\Http\Controllers\User;

use App\Contracts\MarketDataProvider;
use App\Http\Controllers\Controller;
use App\Services\MarketData\OrderBookService;
use App\Services\Wallet\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class MarketController extends Controller
{
    // Exact interval values, case-sensitive: '1m' = 1 minute, '1M' = 1 month.
    // '1mo'/'3mo' are kept only so old ?tf= links still resolve.
    private const TIMEFRAMES = ['1m', '5m', '15m', '1h', '4h', '1d', '1w', '1M', '1mo', '3mo'];

    public function index(MarketDataProvider $marketData): View
    {
        $quotes = collect($marketData->listSymbols())
            ->reject(fn ($symbol) => $symbol === 'USDT')
            ->map(fn ($symbol) => $marketData->getQuote($symbol))
            ->filter()
            ->values();

        $binanceSymbols = array_keys(config('market.binance_pairs'));

        return view('users.market.index', compact('quotes', 'binanceSymbols'));
    }

    public function show(string $symbol, Request $request, MarketDataProvider $marketData, PortfolioService $portfolioService): View
    {
        $symbol = strtoupper($symbol);
        
        // Validate symbol is configured
        $allSymbols = $marketData->listSymbols();
        abort_if($symbol === 'USDT' || !in_array($symbol, $allSymbols), 404);
        
        // Try to get quote (may be null if cache is cold and schedule worker not running)
        $quote = $marketData->getQuote($symbol);
        
        // If no quote available (cold cache), create placeholder with minimal data
        if (!$quote) {
            $symbolNames = config('market.symbols', []);
            $quote = [
                'symbol' => $symbol,
                'name' => $symbolNames[$symbol] ?? $symbol,
                'price' => 0.0,
                'change_24h' => 0.0,
                'high_24h' => 0.0,
                'low_24h' => 0.0,
                'volume_24h' => 0,
            ];
        }

        $timeframe = in_array($request->input('tf'), self::TIMEFRAMES, true) ? $request->input('tf') : '1h';
        $candles = $marketData->getCandles($symbol, $timeframe, 150);

        $portfolio = $portfolioService->forUser($request->user());
        $baseHolding = $portfolio['holdings']->firstWhere('asset', $symbol);

        return view('users.market.show', [
            'symbol' => $symbol,
            'pair' => "{$symbol}/USDT",
            'quote' => $quote,
            'candles' => $candles,
            'timeframe' => $timeframe,
            'timeframes' => self::TIMEFRAMES,
            'baseBalance' => $baseHolding['balance'] ?? 0.0,
            'quoteBalance' => $portfolio['available_balance'],
            'isBinanceSymbol' => in_array($symbol, array_keys(config('market.binance_pairs')), true),
        ]);
    }

    public function candles(string $symbol, Request $request, MarketDataProvider $marketData): JsonResponse
    {
        $symbol = strtoupper($symbol);
        $timeframe = (string) $request->query('tf', '1h');

        // An unknown interval is rejected, never silently swapped for '1h'.
        if (! in_array($timeframe, self::TIMEFRAMES, true)) {
            return response()->json(['status' => 'invalid_timeframe', 'timeframe' => $timeframe, 'candles' => []], 422);
        }

        // Only Binance serves candles (Coinbase/Indodax return none), so an
        // asset without a Binance pair (XAU), or Binance switched off, is
        // genuinely "not available" — not a failure.
        $hasSource = config('services.binance.enabled')
            && array_key_exists($symbol, (array) config('market.binance_pairs', []));

        if (! $hasSource) {
            return response()->json(['status' => 'unsupported', 'timeframe' => $timeframe, 'candles' => []]);
        }

        $candles = $marketData->getCandles($symbol, $timeframe, 150);

        if ($candles === []) {
            Log::warning('Market candles unavailable from every source.', ['symbol' => $symbol, 'timeframe' => $timeframe]);

            return response()->json(['status' => 'unavailable', 'timeframe' => $timeframe, 'candles' => []]);
        }

        return response()->json(['status' => 'ok', 'timeframe' => $timeframe, 'candles' => $candles]);
    }

/**
 * Live quotes for every market, polled client-side to make the Markets
 * list tick in real time without a full page reload.
 */
public function quotes(MarketDataProvider $marketData): JsonResponse
{
    $quotes = collect($marketData->listSymbols())
        ->reject(fn ($symbol) => $symbol === 'USDT')
        ->map(fn ($symbol) => $marketData->getQuote($symbol))
        ->filter()
        ->values();

    return $this->liveJson(['quotes' => $quotes]);
}

/**
 * A price response must never be reusable from a cache.
 *
 * Symfony's default is "no-cache, private", which only means "revalidate
 * before reuse" — it still lets the browser, an ISP proxy, or a back
 * navigation store and replay the body. For a live quote that is exactly the
 * reported symptom: after opening a position the page keeps rendering the
 * pre-open price and it looks frozen. no-store forbids storing it at all,
 * and no-cache/must-revalidate covers anything already cached from before.
 */
private function liveJson(array $payload): JsonResponse
{
    return response()
        ->json($payload)
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', '0');
}

    /**
     * Live quote for a single market, polled client-side on the Trade page.
     */
    public function quote(string $symbol, MarketDataProvider $marketData): JsonResponse
    {
        $symbol = strtoupper($symbol);
        $quote = $marketData->getQuote($symbol);

        abort_if(! $quote || $symbol === 'USDT', 404);

        return $this->liveJson(['quote' => $quote]);
    }

    /**
     * Per-symbol order book: the resting buy (bids) and sell (asks) levels, plus
     * the buy/sell pressure derived from their depth. Polled by the panel under
     * the Fast Trading chart whenever the selected symbol changes.
     */
    public function orderBook(string $symbol, Request $request, OrderBookService $orderBook): JsonResponse
    {
        $limit = min(max((int) $request->input('limit', 12), 1), 50);

        return $this->liveJson(['order_book' => $orderBook->get(strtoupper($symbol), $limit)]);
    }
}
