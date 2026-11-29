<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Live prices from Indodax (a Bappebti-licensed Indonesian exchange), quoted
 * in USDT. No API key needed — /api/ticker/{pair} is a public market-data
 * endpoint. Used two ways: as the crypto fallback inside
 * FailoverMarketDataProvider (for whenever Binance is unreachable — notably
 * api.binance.com is blocked nationwide for Indonesian ISPs by Kominfo's
 * Trust+ Positif DNS filter, so any deployment whose outbound traffic
 * transits an Indonesian ISP falls back to this provider for every
 * request), and as the sole source for XAU (via CoinGecko below) regardless
 * of Binance's reachability, since Binance has no gold market either.
 *
 * BTC/ETH/SOL/SHIB are all priced via Indodax's IDR pairs (its primary,
 * liquid markets), divided by the live USDT/IDR rate — not the *_usdt
 * pairs, which are thin enough to sit unchanged for minutes at a time (e.g.
 * eth_usdt did ~$1.87 of 24h volume when this was checked; see
 * config('market.indodax_pairs') for switching a symbol back to a direct
 * USDT pair if it ever becomes liquid enough). XAU (gold) has no Indodax
 * market at all — it's fetched separately from CoinGecko's public API
 * (pax-gold, a token pegged 1:1 to a troy ounce of physical gold) as a
 * supplement.
 *
 * Indodax and CoinGecko are cached independently, on purpose, with very
 * different TTLs (config('market.cache_ttl') vs config('market.
 * coingecko_cache_ttl')): Indodax has no documented rate limit trouble at a
 * 1-second refresh, but CoinGecko's free/keyless tier does — it starts
 * returning HTTP 429 within seconds under that pace. So the 4 Indodax
 * symbols refresh every second while XAU refreshes less often, rather than
 * either throttling everything down to CoinGecko's pace or dropping XAU.
 * If a live fetch fails, the last successful snapshot for that source is
 * served instead of breaking the site.
 *
 * Candles: this provider supplies none. Indodax has no per-pair historical
 * OHLCV, and the one endpoint that looks like it does ignores the requested
 * pair, so anything built from it would silently chart BTC prices under an ETH
 * ticker. getCandles() returns [] and the UI says so. Real candles come from
 * Binance's /api/v3/klines — see BinanceMarketDataProvider::getCandles().
 */
class IndodaxMarketDataProvider implements MarketDataProvider
{

    private const INDODAX_CACHE_KEY = 'market:indodax:quotes';

    private const INDODAX_STALE_CACHE_KEY = 'market:indodax:quotes:stale';

    private const COINGECKO_CACHE_KEY = 'market:coingecko:quotes';

    private const COINGECKO_STALE_CACHE_KEY = 'market:coingecko:quotes:stale';

    // Same circuit-breaker as BinanceMarketDataProvider: once a live fetch
    // fails, skip retrying it for this long instead of paying the connect
    // timeout again on every cache refresh (cache_ttl is just 1s). Without
    // this, any Indodax outage/network hiccup makes *every* request pay a
    // multi-second penalty, which on PHP's single-process dev server queues
    // every other request behind it.
    private const CIRCUIT_OPEN_KEY = 'market:indodax:circuit-open';

    // Kept short on purpose. This cooldown *is* how long the price sits
    // visibly frozen: for its whole duration every quote is served from the
    // last good snapshot, which on a fast-trading screen reads as a stuck
    // price the user can't trade against. Its original 30s meant one unlucky
    // timeout froze the whole board for half a minute. 5s still absorbs a
    // dead upstream without hammering it, but caps the freeze at a fifth of
    // that — and since the per-pair fetch now completes in well under a
    // second, the very next refresh after it re-prices everything.
    private const CIRCUIT_COOLDOWN_SECONDS = 5;

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        $symbol = strtoupper($symbol);

        if ($symbol === 'USDT') {
            return $this->usdtQuote();
        }

        if (array_key_exists($symbol, config('market.coingecko_ids'))) {
            return $this->coingeckoQuotes()[$symbol] ?? null;
        }

        return $this->indodaxQuotes()[$symbol] ?? null;
    }

    public function listSymbols(): array
    {
        return [...array_keys(config('market.symbols')), 'USDT'];
    }

    /**
     * Re-fetch both upstreams and overwrite the cache with the result.
     *
     * Deliberately *not* implemented as forget-then-read. Invalidating first
     * leaves the cache key missing for the whole duration of the upstream
     * round trip — roughly 0.6s here — and on a once-a-second schedule that
     * is a hole in the cache most of the time: a request landing inside it
     * found no price and had to fetch on its own account, which is exactly
     * the request-path stall this refresh exists to avoid. Fetching first and
     * writing only once there is something to write means a failed refresh
     * leaves the previous prices in place and a successful one replaces them
     * without ever emptying the key.
     *
     * The circuit breakers are left alone: a provider already known to be
     * unreachable should stay skipped rather than have a scheduled caller pay
     * its connect-timeout on every tick.
     */
    public function refresh(): void
    {
        Cache::put(self::INDODAX_CACHE_KEY, $this->fetchIndodaxQuotes(), config('market.cache_ttl', 5));

        // CoinGecko is deliberately *not* on the same cadence. Its keyless
        // tier starts returning HTTP 429 within seconds of a per-second
        // pace (see the class docblock), so re-fetching it on every tick
        // would rate-limit it into a permanent outage — the 429 responses
        // arrive in ~0.1s, far faster than the 2s timeout, so nothing would
        // ever fall through to the stale snapshot. Refreshing it only when
        // its entry is actually due keeps it on its own longer TTL while
        // still letting a cold start populate it immediately.
        if (! Cache::has(self::COINGECKO_CACHE_KEY)) {
            Cache::put(self::COINGECKO_CACHE_KEY, $this->fetchCoingeckoQuotes(), config('market.coingecko_cache_ttl', 30));
        }
    }

    /**
     * Always empty: Indodax publishes no per-pair historical OHLCV.
     *
     * Do not "fix" this by pointing it at /api/trades?pair=<pair> — that was
     * tried, and it is a trap worth recording:
     *
     *   - /api/trades?pair=X silently IGNORES the pair parameter and returns
     *     BTC/IDR prints for every value of X, including eth_idr, sol_idr and
     *     1inch_idr. Verified with a cache-buster: every pair came back with
     *     the same 500 BTC trades. Building candles from it would have painted
     *     the ETH and SHIB charts with BTC prices that pass every sanity check
     *     (high >= low, close inside range, close matching "the" live price).
     *   - The path form /api/<pair>/trades/ is pair-aware but answers 404 with
     *     the body "DEPRECATED".
     *   - /api/summaries and /api/ticker/<pair> are genuinely per-pair, but
     *     they only carry the current quote and 24h stats — no time series.
     *
     * So an empty array here is the correct, honest answer: the UI shows its
     * "no data" state rather than a chart full of another asset's prices.
     * Binance's /api/v3/klines is the real OHLCV source — see
     * BinanceMarketDataProvider::getCandles().
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        return [];
    }

    private function usdtQuote(): array
    {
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

    /**
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function indodaxQuotes(): array
    {
        // Single-flight on expiry; cache-only (fresh entries only, no stale
        // snapshot) while a page is rendering — see UpstreamGuard.
        return UpstreamGuard::remember(
            self::INDODAX_CACHE_KEY,
            (int) config('market.cache_ttl', 5),
            fn () => $this->fetchIndodaxQuotes(),
            fn ($quotes) => $quotes !== [],
        ) ?? [];
    }

    /**
     * The actual upstream work behind indodaxQuotes(), split out so refresh()
     * can run it without going through the cache.
     *
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function fetchIndodaxQuotes(): array
    {
        if (Cache::has(self::CIRCUIT_OPEN_KEY)) {
            return Cache::get(self::INDODAX_STALE_CACHE_KEY, []);
        }

        try {
            $baseUrl = rtrim(config('services.indodax.base_url'), '/');
            $pairKeys = $this->indodaxPairKeys();

            // One small /api/ticker/{pair} request per pair, issued
                // concurrently, instead of a single /api/summaries call.
                // summaries is a ~100KB document covering *every* Indodax
                // market — around 5 of the several hundred we actually price —
                // so on a slow link it regularly died part-way through the
                // 3s timeout ("cURL error 28: Operation timed out after
                // 3005 milliseconds with 61677 bytes received"). Each failure
                // opened the circuit breaker below, which froze every quote on
                // its stale snapshot for the whole cooldown — visibly a stuck
                // price right when a fast-trade position was being opened. The
                // per-pair endpoints are ~180 bytes each and all five run in
                // one round trip, so the payload (and the chance of a timeout
                // part-way through it) drops by roughly two orders of
                // magnitude.
                $responses = Http::timeout(config('market.request_timeout', 2))->pool(
                    function ($pool) use ($baseUrl, $pairKeys) {
                        // $pool->as($key), not plain $pool->get(): Pool's
                        // __call() appends with $this->pool[] = ..., silently
                        // dropping the string key, so results would come back
                        // as a bare 0..n list and every pair would need
                        // guessing back to its name.
                        foreach ($pairKeys as $pairKey) {
                            $pool->as($pairKey)->get("{$baseUrl}/api/ticker/{$pairKey}");
                        }
                    }
                );

                $tickers = [];

                foreach ($responses as $pairKey => $response) {
                    // On a connection error or timeout the pool hands back
                    // the exception itself rather than a Response, so it has
                    // no successful()/status() to call.
                    if (! $response instanceof Response || ! $response->successful()) {
                        // A single dead pair is not a total outage: the
                        // cross-rate parse already skips any pair it can't
                        // find, so the remaining symbols stay live instead of
                        // freezing the whole board.
                        Log::warning('Indodax pair ticker failed.', [
                            'pair' => $pairKey,
                            'status' => $response instanceof Response ? $response->status() : null,
                            'error' => $response instanceof \Throwable ? $response->getMessage() : null,
                        ]);

                        continue;
                    }

                    // The per-pair endpoint nests its ticker under a "ticker"
                    // key; summaries returned the same fields unprefixed.
                    // Normalising back to a pair-keyed map here lets
                    // parseIndodaxTickers() stay exactly as it was.
                    if (is_array($ticker = $response->json('ticker'))) {
                        $tickers[$pairKey] = $ticker;
                    }
                }

                $fresh = $this->parseIndodaxTickers($tickers, config('market.symbols'));

                if ($fresh === []) {
                    // Every pair failed. Without this the empty result would
                    // be returned as-is — i.e. as *no price at all* rather
                    // than the last known-good one — because the
                    // "nothing to cache" case never reached the catch block.
                    throw new \RuntimeException('Indodax returned no usable ticker for any configured pair.');
                }

                Cache::put(self::INDODAX_STALE_CACHE_KEY, $fresh, now()->addDay());

            return $fresh;
        } catch (\Throwable $e) {
            Log::error('Indodax price fetch failed, serving stale cache.', ['error' => $e->getMessage()]);

            Cache::put(self::CIRCUIT_OPEN_KEY, true, now()->addSeconds(self::CIRCUIT_COOLDOWN_SECONDS));

            return Cache::get(self::INDODAX_STALE_CACHE_KEY, []);
        }
    }

    /**
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function coingeckoQuotes(): array
    {
        // Single-flight on expiry; cache-only (fresh entries only, no stale
        // snapshot) while a page is rendering — see UpstreamGuard.
        return UpstreamGuard::remember(
            self::COINGECKO_CACHE_KEY,
            (int) config('market.coingecko_cache_ttl', 30),
            fn () => $this->fetchCoingeckoQuotes(),
            fn ($quotes) => $quotes !== [],
        ) ?? [];
    }

    /**
     * The actual upstream work behind coingeckoQuotes(), split out so
     * refresh() can run it without going through the cache.
     *
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function fetchCoingeckoQuotes(): array
    {
        try {
            $baseUrl = rtrim(config('services.coingecko.base_url'), '/');
            $key = config('services.coingecko.key');
            $ids = config('market.coingecko_ids');

            $response = Http::withHeaders(filled($key) ? ['x-cg-demo-api-key' => $key] : [])
                ->timeout(config('market.request_timeout', 2))
                ->get("{$baseUrl}/coins/markets", [
                    'vs_currency' => 'usd',
                    'ids' => implode(',', $ids),
                ])
                ->throw()
                ->json();

            $fresh = $this->parseCoinGeckoMarkets($response ?? [], $ids, config('market.symbols'));

            if ($fresh !== []) {
                Cache::put(self::COINGECKO_STALE_CACHE_KEY, $fresh, now()->addDay());
            }

            return $fresh;
        } catch (\Throwable $e) {
            Log::error('CoinGecko price fetch failed, serving stale cache.', ['error' => $e->getMessage()]);

            return Cache::get(self::COINGECKO_STALE_CACHE_KEY, []);
        }
    }

    /**
     * Every Indodax pair this provider actually prices: the direct USDT
     * pairs, the IDR cross-rate pairs, and the usdt_idr rate those cross
     * rates are divided by. Deduplicated because usdt_idr can also be
     * configured as a direct pair. Fetched as one concurrent pool so the IDR
     * pairs don't have to wait on a serial usdt_idr lookup.
     *
     * @return list<string>
     */
    private function indodaxPairKeys(): array
    {
        return array_values(array_unique(array_filter(array_merge(
            array_values(config('market.indodax_pairs', [])),
            array_values(config('market.indodax_cross_pairs', [])),
            [config('market.indodax_usdt_idr_pair')],
        ))));
    }

    /**
     * @param  array<string, array{last?: string, high?: string, low?: string, vol_usdt?: string, vol_idr?: string}>  $tickers
     * @param  array<string, string>  $names
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function parseIndodaxTickers(array $tickers, array $names): array
    {
        $quotes = [];

        foreach (config('market.indodax_pairs') as $symbol => $pairKey) {
            $ticker = $tickers[$pairKey] ?? null;

            if (! $ticker) {
                continue;
            }

            $quotes[$symbol] = $this->buildQuoteFromTicker(
                $symbol,
                $names[$symbol],
                $ticker,
                (float) ($ticker['vol_usdt'] ?? 0),
            );
        }

        $usdtIdrTicker = $tickers[config('market.indodax_usdt_idr_pair')] ?? null;
        $usdtIdrRate = $usdtIdrTicker ? (float) $usdtIdrTicker['last'] : null;

        if ($usdtIdrRate) {
            foreach (config('market.indodax_cross_pairs') as $symbol => $pairKey) {
                $ticker = $tickers[$pairKey] ?? null;

                if (! $ticker) {
                    continue;
                }

                $quotes[$symbol] = $this->buildQuoteFromTicker(
                    $symbol,
                    $names[$symbol],
                    $ticker,
                    (float) ($ticker['vol_idr'] ?? 0) / $usdtIdrRate,
                    $usdtIdrRate,
                );
            }
        }

        return $quotes;
    }

    /**
     * @param  list<array<string, mixed>>  $coins
     * @param  array<string, string>  $coingeckoIds
     * @param  array<string, string>  $names
     * @return array<string, array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private function parseCoinGeckoMarkets(array $coins, array $coingeckoIds, array $names): array
    {
        $byId = collect($coins)->keyBy('id');
        $quotes = [];

        foreach ($coingeckoIds as $symbol => $coinId) {
            $coin = $byId->get($coinId);

            if (! $coin || ! isset($coin['current_price'])) {
                continue;
            }

            $price = (float) $coin['current_price'];

            $quotes[$symbol] = [
                'symbol' => $symbol,
                'name' => $coin['name'] ?? $names[$symbol],
                'price' => round($price, 8),
                'change_24h' => round((float) ($coin['price_change_percentage_24h'] ?? 0), 2),
                'high_24h' => round((float) ($coin['high_24h'] ?? $price), 8),
                'low_24h' => round((float) ($coin['low_24h'] ?? $price), 8),
                'volume_24h' => round((float) ($coin['total_volume'] ?? 0), 2),
            ];
        }

        return $quotes;
    }

    /**
     * @param  array{last?: string, high?: string, low?: string}  $ticker
     * @return array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}|null
     */
    private function buildQuoteFromTicker(string $symbol, string $name, array $ticker, float $volume24h, ?float $divideBy = null): ?array
    {
        if (! isset($ticker['last'])) {
            return null;
        }

        $divisor = $divideBy ?: 1.0;
        $price = (float) $ticker['last'] / $divisor;
        $high = (float) ($ticker['high'] ?? $ticker['last']) / $divisor;
        $low = (float) ($ticker['low'] ?? $ticker['last']) / $divisor;

        // Indodax's ticker has no explicit 24h % change or open field —
        // approximated from live price vs. the midpoint of the 24h
        // high/low range, the closest available signal.
        $mid = ($high + $low) / 2;
        $changePercent = $mid > 0 ? (($price - $mid) / $mid) * 100 : 0.0;

        return [
            'symbol' => $symbol,
            'name' => $name,
            'price' => round($price, 8),
            'change_24h' => round($changePercent, 2),
            'high_24h' => round(max($high, $price), 8),
            'low_24h' => round(min($low, $price), 8),
            'volume_24h' => round($volume24h, 2),
        ];
    }
}
