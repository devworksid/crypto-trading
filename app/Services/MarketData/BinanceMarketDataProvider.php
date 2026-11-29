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
     * On failure it serves the last known good series for the same request,
     * else []; it never falls back to invented candles. Empty or failed
     * results are never cached, and every failure is logged as a warning.
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        $symbol = strtoupper($symbol);
        $pair = config('market.binance_pairs')[$symbol] ?? null;
        $interval = $this->binanceInterval($timeframe);

        if (! $pair || ! $interval) {
            return [];
        }

        $cacheKey = 'market:binance:candles:'.$pair.':'.$interval.':'.$limit;

        // Only non-empty series are ever written under this key (see below),
        // so a hit is always real data — never a cached failure.
        $cached = Cache::get($cacheKey);

        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        // Page render: never fetch. Serve the last good series if any.
        if (UpstreamGuard::isCacheOnly()) {
            return $this->lastKnownCandles($pair, $interval, $limit);
        }

        // One fetch per expired key even when many clients ask at once; the
        // others wait for it and read the result.
        $lock = Cache::lock('lock:'.$cacheKey, 15);

        try {
            $lock->block((int) config('market.lock_wait_seconds', 4));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            $lock = null;
        }

        try {
            $cached = Cache::get($cacheKey);

            if (is_array($cached) && $cached !== []) {
                return $cached;
            }

            return $this->fetchAndCacheCandles($pair, $interval, $limit, $cacheKey);
        } finally {
            $lock?->release();
        }
    }

    /**
     * Forces a fresh klines fetch for the scheduler's warm-up, regardless of
     * what is cached. Returns the number of candles stored.
     */
    public function warmCandles(string $symbol, string $timeframe, int $limit = 150): int
    {
        $pair = config('market.binance_pairs')[strtoupper($symbol)] ?? null;
        $interval = $this->binanceInterval($timeframe);

        if (! $pair || ! $interval) {
            return 0;
        }

        $cacheKey = 'market:binance:candles:'.$pair.':'.$interval.':'.$limit;

        return count($this->fetchAndCacheCandles($pair, $interval, $limit, $cacheKey));
    }

    /**
     * @return list<array{time: int, open: float, high: float, low: float, close: float, volume: float}>
     */
    private function fetchAndCacheCandles(string $pair, string $interval, int $limit, string $cacheKey): array
    {
        // Deliberately NOT gated on BinanceHostResolver::resolve(). That probe
        // pings with the 1.5s quote timeout, and from Indonesian networks a cold
        // TLS handshake to data-api.binance.vision alone takes 0.4-0.6s with the
        // whole request landing anywhere between 0.6s and 1.8s. The probe
        // therefore failed intermittently, getCandles() returned [] before even
        // trying klines, and with no last-good copy yet the chart showed
        // "Data candle tidak tersedia" although Binance was reachable. Klines
        // now go straight to the hosts with their own, longer timeout.
        $candles = $this->fetchKlines($pair, $interval, $limit);

        if ($candles !== []) {
            Cache::put($cacheKey, $candles, now()->addSeconds($this->candleCacheTtl($interval)));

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

            return $candles;
        }

        // Upstream failed (already logged by fetchKlines). Serve the last good
        // series if there is one; nothing about the failure is cached, so the
        // very next request — e.g. the UI's "Coba lagi" — tries upstream again.
        return $this->lastKnownCandles($pair, $interval, $limit);
    }

    /**
     * Fetches /api/v3/klines, trying the configured hosts in a bounded sequence.
     *
     * The host that last answered goes first; hosts that recently timed out go
     * last, so a blackholed api.binance.com is not paid for on every request.
     * At most market.binance_candle_attempts requests are made, each capped at
     * market.binance_candle_timeout seconds. When only one host is healthy the
     * spare attempt becomes a retry on that host, which is exactly what absorbs
     * the occasional slow cold handshake to data-api.binance.vision.
     *
     * @return list<array{time: int, open: float, high: float, low: float, close: float, volume: float}>
     */
    private function fetchKlines(string $pair, string $interval, int $limit): array
    {
        $hosts = $this->candleHosts();

        if ($hosts === []) {
            Log::warning('Binance klines fetch skipped: no Binance host configured.', [
                'symbol' => $pair,
                'interval' => $interval,
            ]);

            return [];
        }

        $timeout = (float) config('market.binance_candle_timeout', 3);
        $maxAttempts = max(1, (int) config('market.binance_candle_attempts', 2));

        $alive = array_values(array_filter($hosts, fn ($h) => ! Cache::has(self::deadHostKey($h))));
        $dead = array_values(array_diff($hosts, $alive));
        $sequence = $alive !== []
            ? [...$alive, $alive[0], ...$dead]
            : $dead;
        $sequence = array_slice($sequence, 0, $maxAttempts);

        foreach ($sequence as $attempt => $host) {
            if ($attempt > 0 && $host === $sequence[$attempt - 1]) {
                usleep(200_000);
            }

            $status = null;

            try {
                $response = Http::timeout($timeout)
                    ->connectTimeout(min($timeout, 2.5))
                    ->acceptJson()
                    ->get("{$host}/api/v3/klines", [
                        'symbol' => $pair,
                        // Passed through untouched: '1m' and '1M' are different
                        // intervals on Binance (minute vs month).
                        'interval' => $interval,
                        'limit' => min(max($limit, 1), 1000),
                    ]);

                $status = $response->status();

                if ($response->successful()) {
                    $rows = $response->json();
                    $candles = is_array($rows) ? $this->parseKlines($rows) : [];

                    if ($candles !== []) {
                        Cache::forget(self::deadHostKey($host));
                        // A real klines answer proves the host better than a
                        // ping does, so share it with quotes and the order book.
                        Cache::put(self::WORKING_HOST_KEY, $host, now()->addSeconds(self::WORKING_HOST_TTL_SECONDS));

                        return $candles;
                    }

                    $error = 'empty or unparseable klines payload';
                } else {
                    $error = mb_substr(trim($response->body()), 0, 200);
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();

                // Connection-level failure (timeout, DNS, TLS): park the host
                // briefly so the next request leads with one that works.
                Cache::put(self::deadHostKey($host), true, now()->addSeconds(60));
            }

            Log::warning('Binance klines fetch failed.', [
                'symbol' => $pair,
                'interval' => $interval,
                'host' => $host,
                'attempt' => $attempt + 1,
                'of' => count($sequence),
                'status' => $status,
                'error' => $error,
            ]);

            // 400 means Binance rejected the request itself (e.g. -1121 invalid
            // symbol, -1120 invalid interval). Every host serves the same
            // validation, so retrying elsewhere cannot help.
            if ($status === 400) {
                break;
            }
        }

        return [];
    }

    /**
     * Configured hosts, with the last host known to work moved to the front.
     *
     * @return list<string>
     */
    private function candleHosts(): array
    {
        $hosts = array_values(array_unique(array_filter(array_map(
            fn ($host) => rtrim((string) $host, '/'),
            (array) config('services.binance.base_urls', []),
        ))));

        if ($hosts === [] && config('services.binance.base_url')) {
            $hosts = [rtrim((string) config('services.binance.base_url'), '/')];
        }

        $working = Cache::get(self::WORKING_HOST_KEY);

        if (is_string($working) && in_array($working, $hosts, true)) {
            $hosts = [$working, ...array_values(array_diff($hosts, [$working]))];
        }

        return $hosts;
    }

    private static function deadHostKey(string $host): string
    {
        return 'market:binance:candles:dead-host:'.md5($host);
    }

    /**
     * Binance klines are an array of arrays:
     * [openTime, open, high, low, close, volume, closeTime, ...].
     *
     * @param  array<mixed>  $rows
     * @return list<array{time: int, open: float, high: float, low: float, close: float, volume: float}>
     */
    private function parseKlines(array $rows): array
    {
        $candles = [];

        foreach ($rows as $row) {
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

        return $candles;
    }

    /**
     * Fresh-cache lifetime per interval. The last bar of a 1m/5m series is
     * still forming, so those stay short; higher timeframes barely move
     * between requests and can be held longer.
     */
    private function candleCacheTtl(string $interval): int
    {
        $ttls = (array) config('market.binance_candle_cache_ttl', []);

        return max(1, (int) ($ttls[$interval] ?? match ($interval) {
            '1m' => 15,
            '5m' => 30,
            '15m' => 60,
            '1h' => 120,
            default => 300,
        }));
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
        // Single-flight (one upstream request per expiry, not one per
        // concurrent visitor) and cache-only during page renders. An empty
        // result is not cached: the circuit breaker already rate-limits
        // retries against a dead host, and caching [] would pin "no Binance"
        // for the full TTL after a one-off blip.
        return UpstreamGuard::remember(
            self::CACHE_KEY,
            (int) config('market.binance_cache_ttl', 5),
            fn () => $this->fetchBinanceQuotes(),
            fn ($quotes) => $quotes !== [],
        ) ?? [];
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
