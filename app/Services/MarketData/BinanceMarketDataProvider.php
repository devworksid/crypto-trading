<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live prices from Binance's public /api/v3/ticker/24hr endpoint, quoted
 * directly in USDT (BTCUSDT, ETHUSDT, SOLUSDT, SHIBUSDT) — no IDR cross-rate
 * math needed, unlike IndodaxMarketDataProvider, since Binance lists all
 * four symbols directly against USDT with far deeper liquidity than
 * Indodax's markets.
 *
 * This is meant to be used as the *primary* source inside
 * FailoverMarketDataProvider, not on its own: api.binance.com is blocked
 * nationwide for Indonesian ISPs by Kominfo's Trust+ Positif DNS filter, so
 * any request that transits an Indonesian ISP will fail here every time.
 * getQuote() returns null (rather than throwing) whenever a symbol can't be
 * priced — including every symbol, if the whole batch fetch failed — so the
 * failover wrapper can fall through to Indodax transparently. XAU (gold)
 * always returns null here on purpose; Binance has no gold market, so it's
 * left entirely to the Indodax provider's CoinGecko path.
 *
 * Unlike IndodaxMarketDataProvider, a failed fetch here does NOT fall back
 * to a stale snapshot — it returns empty so FailoverMarketDataProvider sees
 * a real miss and moves on to Indodax. Serving a stale-but-non-null Binance
 * quote would otherwise mask an outage from the failover wrapper (the `??`
 * there treats stale-but-present the same as fresh), which for
 * DNS-filtered Indonesian ISPs means every quote would freeze at whatever
 * Binance last answered instead of falling through to Indodax's live feed.
 */
class BinanceMarketDataProvider implements MarketDataProvider
{
    private const CACHE_KEY = 'market:binance:quotes';

    /**
     * Shared with the order book so a host already proven good for quotes is
     * reused for depth instead of being re-probed on every panel refresh.
     */
    private BinanceHostResolver $hosts;

    // No candle trait here on purpose: Binance publishes native OHLCV via
    // /api/v3/klines for every timeframe, so it needs no trade-log aggregation
    // (Indodax has no per-pair history to aggregate — see
    // IndodaxMarketDataProvider::getCandles()).

    // Once Binance fails, skip it entirely for this long instead of paying
    // the connect-timeout cost again on every cache refresh (every
    // binance_cache_ttl seconds). Without this, a permanently-unreachable
    // Binance (e.g. DNS-filtered ISP) makes *every* quote request pay a
    // multi-second penalty before falling through to Indodax — on
    // PHP's single-process dev server that queues every other request
    // behind it, which is what made the whole app feel frozen.
    private const CIRCUIT_OPEN_KEY = 'market:binance:circuit-open';

    /**
     * Host probing and its memo now live in BinanceHostResolver, shared with the
     * order book so a host already proven good for quotes is reused for depth
     * instead of being re-probed on every panel refresh.
     */
    private const WORKING_HOST_KEY = BinanceHostResolver::WORKING_HOST_KEY;

    // Short for the same reason as IndodaxMarketDataProvider's: the
    // cooldown is exactly how long quotes stay frozen on their last good
    // snapshot, so 30s of it turned a single timeout into half a minute of
    // visibly stuck prices.
    private const CIRCUIT_COOLDOWN_SECONDS = 5;

    /**
     * Long enough that host probing costs one request per few minutes, short
     * enough that a host which later goes dark is dropped without a manual
     * cache flush.
     */
    private const WORKING_HOST_TTL_SECONDS = 300;

    /**
     * How long a successfully fetched series stays available as a fallback when
     * a later fetch fails. Generous: these are historical candles, so serving
     * a six-hour-old copy of them is more truthful than showing no chart.
     */
    private const LAST_GOOD_CANDLE_TTL_SECONDS = 21600;

    /**
     * Optional so the provider stays constructible with `new` — several unit
     * tests do exactly that to exercise it in isolation from the container.
     * In the running app the container injects the resolver.
     */
public function __construct(?BinanceHostResolver $hosts = null)
    {
        $this->hosts = $hosts ?? new BinanceHostResolver;
    }

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        $symbol = strtoupper($symbol);

        if ($symbol === 'USDT') {
            return [
                'symbol' => 'USDT',
                'name' => 'Tether',
                'price' => 1.0,
                'change_24h' => 0.0,
                'high_24h' => 1.0,
                'low_24h' => 1.0,
                'volume_24h' => 0,
            ];
        }

        if (! array_key_exists($symbol, config('market.binance_pairs'))) {
            return null;
        }

        return $this->binanceQuotes()[$symbol] ?? null;
    }

    public function listSymbols(): array
    {
        return [...array_keys(config('market.binance_pairs')), 'USDT'];
    }

    /**
     * Re-fetch from Binance and overwrite the cache with the result.
     *
     * Fetches before writing rather than invalidating first — see
     * IndodaxMarketDataProvider::refresh() for why an invalidate-then-read
     * refresh leaves a cache hole for the length of the upstream round trip.
     * The circuit breaker is left as-is on purpose: an unreachable Binance is
     * exactly the case that breaker exists for, and letting a scheduled
     * caller clear it would reinstate the multi-second penalty every tick.
     */
    public function refresh(): void
    {
        Cache::put(self::CACHE_KEY, $this->fetchBinanceQuotes(), config('market.binance_cache_ttl', 5));
    }

    /**
     * Real OHLCV straight from Binance's /api/v3/klines, which publishes every
     * timeframe natively — so unlike the Indodax path this is not limited to
     * whatever a 500-trade window happens to cover.
     *
     * Returns [] on any failure rather than falling back to invented candles.
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        $symbol = strtoupper($symbol);
        $pair = config('market.binance_pairs')[$symbol] ?? null;
        $interval = $this->binanceInterval($timeframe);

        if (! $pair || ! $interval) {
            return [];
        }

        [$baseUrl] = $this->resolveBaseUrl();

        if ($baseUrl === null) {
            return $this->lastKnownCandles($pair, $interval, $limit);
        }

        $cacheKey = 'market:binance:candles:'.$pair.':'.$interval.':'.$limit;

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey, []);
        }

        try {
            $rows = Http::timeout(config('market.binance_timeout', 1.5))
                ->get("{$baseUrl}/api/v3/klines", [
                    'symbol' => $pair,
                    'interval' => $interval,
                    'limit' => min(max($limit, 1), 1000),
                ])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('Binance klines fetch failed.', [
                'symbol' => $pair,
                'interval' => $interval,
                'host' => $baseUrl,
                'error' => $e->getMessage(),
            ]);

            $this->hosts->forget();

            return $this->lastKnownCandles($pair, $interval, $limit);
        }

        if (! is_array($rows)) {
            return [];
        }

        $candles = [];

        foreach ($rows as $row) {
            // [openTime, open, high, low, close, volume, ...]
            if (! is_array($row) || ! isset($row[0], $row[1], $row[2], $row[3], $row[4])) {
                continue;
            }

            $candles[] = [
                'time' => (int) ((int) $row[0] / 1000),
                'open' => round((float) $row[1], 8),
                'high' => round((float) $row[2], 8),
                'low' => round((float) $row[3], 8),
                'close' => round((float) $row[4], 8),
                'volume' => round((float) ($row[5] ?? 0), 8),
            ];
        }

        if ($candles !== []) {
            Cache::put($cacheKey, $candles, now()->addSeconds(30));

            // Past candles don't retroactively change, so the last known good
            // series is safe to keep for far longer than the fresh TTL. It
            // exists so a single dropped request or 2-second network hiccup
            // degrades to a slightly stale chart instead of the UI's
            // "Data candle tidak tersedia" panel — observed in practice, where
            // one SOL request inside a healthy loop came back empty and blanked
            // a chart that had rendered fine moments earlier.
            Cache::put(
                "market:binance:candles:lastgood:{$pair}:{$interval}:{$limit}",
                $candles,
                now()->addSeconds(self::LAST_GOOD_CANDLE_TTL_SECONDS)
            );
        }

        return $candles;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lastKnownCandles(string $pair, string $interval, int $limit): array
    {
        return Cache::get("market:binance:candles:lastgood:{$pair}:{$interval}:{$limit}", []);
    }

    /**
     * Maps this app's timeframe labels onto Binance's interval names.
     *
     * Deliberately NOT lowercased. Binance's own vocabulary is case-sensitive
     * here — '1m' is one minute and '1M' is one month — so normalising case
     * would collapse the month timeframe onto the minute one and quietly draw
     * a month chart from a minute series. Match exactly, and accept the
     * lowercase long forms as a convenience for API callers.
     */
    private function binanceInterval(string $timeframe): ?string
    {
        return match (trim($timeframe)) {
            '1m' => '1m',
            '5m' => '5m',
            '15m' => '15m',

            '1H', '1h' => '1h',
            '4H', '4h' => '4h',
            '1D', '1d' => '1d',
            '1W', '1w' => '1w',

            // Uppercase M is MONTH on Binance. Keep the case intact. There is
            // deliberately no '3M': Binance answers {"code":-1120,"msg":
            // "Invalid interval."} for it, since its calendar intervals stop at
            // 1M. Offered instead is 1M only.
            '1M', '1mo' => '1M',

            default => null,
        };
    }

    /**
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function binanceQuotes(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            config('market.binance_cache_ttl', 5),
            fn () => $this->fetchBinanceQuotes(),
        );
    }

    /**
     * The actual upstream work behind binanceQuotes(), split out so refresh()
     * can run it without going through the cache.
     *
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function fetchBinanceQuotes(): array
    {
        if (Cache::has(self::CIRCUIT_OPEN_KEY)) {
            return [];
        }

        [$baseUrl, $hostError] = $this->resolveBaseUrl();

        if ($baseUrl === null) {
            Cache::put(self::CIRCUIT_OPEN_KEY, true, now()->addSeconds(self::CIRCUIT_COOLDOWN_SECONDS));

            return [];
        }

        try {
            $pairs = config('market.binance_pairs');

            // One request for all four pairs — a short timeout matters here
            // specifically because a DNS-filtered server would otherwise
            // hang the refresh instead of failing fast into the
            // circuit-breaker/failover path. It uses its own (shorter)
            // timeout because Binance is the optional primary in the chain:
            // failover awaits it before trying Indodax, so time spent here is
            // time Indodax doesn't get.
            $response = Http::timeout(config('market.binance_timeout', 1.5))
                ->get("{$baseUrl}/api/v3/ticker/24hr", [
                    'symbols' => json_encode(array_values($pairs)),
                ])
                ->throw()
                ->json();

            return $this->parseTickers($response ?? [], $pairs, config('market.symbols'));
        } catch (\Throwable $e) {
            Log::error('Binance price fetch failed, falling back to Indodax.', [
                'host' => $baseUrl,
                'error' => $e->getMessage(),
            ]);

            // The host answered /ping but failed here, so it may have been
            // cached as good — drop it and let the next refresh re-probe.
            $this->hosts->forget();
            Cache::put(self::CIRCUIT_OPEN_KEY, true, now()->addSeconds(self::CIRCUIT_COOLDOWN_SECONDS));

            return [];
        }
    }

    /**
     * Resolves which Binance host to talk to, remembering the winner.
     *
     * Binance publishes its public market data on more than one hostname and
     * blocking is not uniform across them. On this network api.binance.com and
     * api1..api4 all time out, while data-api.binance.vision — the official
     * no-auth market-data host — answers in under half a second and serves the
     * same /api/v3/klines and /api/v3/ticker payloads.
     *
     * So the hosts are tried in order and the first one that answers is cached
     * for a while. Hardcoding either host would break on the networks where it
     * is the other one that works.
     *
     * @return array{0: string|null, 1: string|null} [base URL, failure reason]
     */
    private function resolveBaseUrl(): array
    {
        // Host resolution (including the blocked-host probe and the 5 minute
        // memo) lives in BinanceHostResolver so the order book shares it.
        return $this->hosts->resolve();
    }

    /**
     * @param  list<array<string, mixed>>  $tickers
     * @param  array<string, string>  $pairs
     * @param  array<string, string>  $names
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function parseTickers(array $tickers, array $pairs, array $names): array
    {
        $byPair = collect($tickers)->keyBy('symbol');
        $quotes = [];

        foreach ($pairs as $symbol => $pairKey) {
            $ticker = $byPair->get($pairKey);

            if (! $ticker || ! isset($ticker['lastPrice'])) {
                continue;
            }

            $price = (float) $ticker['lastPrice'];

            $quotes[$symbol] = [
                'symbol' => $symbol,
                'name' => $names[$symbol] ?? $symbol,
                'price' => round($price, 8),
                'change_24h' => round((float) ($ticker['priceChangePercent'] ?? 0), 2),
                'high_24h' => round((float) ($ticker['highPrice'] ?? $price), 8),
                'low_24h' => round((float) ($ticker['lowPrice'] ?? $price), 8),
                'volume_24h' => round((float) ($ticker['quoteVolume'] ?? 0), 2),
            ];
        }

        return $quotes;
    }
}
