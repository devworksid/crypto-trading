<?php

namespace App\Services\MarketData;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Real per-symbol order book ("data pembelian dan penjualan") plus the derived
 * buy/sell pressure shown under the Fast Trading chart.
 *
 * Binance only. This is deliberately NOT part of the MarketDataProvider
 * contract: an order book is a depth snapshot, not a price feed, and only one
 * of the project's sources can supply it per pair. Indodax's depth endpoints
 * ignore the pair argument the same way its trades endpoint does (they always
 * answer for BTC/IDR), and CoinGecko has no book at all — so routing this
 * through the failover chain would risk showing BTC's book next to a gold
 * chart. Unsupported symbols return an empty book and the UI says so instead
 * of rendering another asset's levels.
 */
class OrderBookService
{
    /**
     * Optional so the service stays constructible with `new` in unit tests that
     * exercise parsing in isolation from the container.
     */
    public function __construct(?BinanceHostResolver $hosts = null)
    {
        $this->hosts = $hosts ?? new BinanceHostResolver;
    }

    private BinanceHostResolver $hosts;

    /**
     * How long a snapshot is reused. Deep is a moving target, but every user
     * on the page refreshing it independently would multiply the request rate
     * for no benefit — the ladder barely changes in a couple of seconds, and
     * the client repolls on top of this.
     */
    private const CACHE_SECONDS = 2;

    /**
     * Max levels Binance accepts from the REST endpoint.
     */
    private const MAX_LIMIT = 100;

    /**
     * A ladder that rendered seconds ago is far more useful than an empty
     * panel, so a blip serves the last good book (flagged stale) instead of
     * blanking the UI. Kept short: depth goes meaningfully stale in a minute.
     */
    private const LAST_GOOD_SECONDS = 60;

    /**
     * Depth is a bigger payload than /ticker and arrives on the same single
     * PHP worker as the page render, so it gets its own, slightly longer
     * budget rather than inheriting the quote timeout.
     */
    private const FETCH_TIMEOUT_SECONDS = 3.0;

    /**
     * @return array{
     *     symbol: string,
     *     pair: string,
     *     supported: bool,
     *     stale: bool,
     *     error: string|null,
     *     bids: array<int, array{price: float, amount: float, total: float}>,
     *     asks: array<int, array{price: float, amount: float, total: float}>,
     *     bidVolume: float,
     *     askVolume: float,
     *     bidPressure: float,
     *     askPressure: float,
     *     spread: float|null,
     *     spreadPct: float|null,
     *     updatedAt: int
     * }
     */
    public function get(string $symbol, int $limit = 12): array
    {
        $symbol = strtoupper(trim($symbol));
        $pair = $this->pairFor($symbol);

        if (! $pair) {
            return $this->emptyBook($symbol, '');
        }

        $limit = min(max($limit, 1), self::MAX_LIMIT);
        $cacheKey = "market:binance:depth:{$pair}:{$limit}";
        $lastGoodKey = "market:binance:depth:last-good:{$pair}:{$limit}";

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        // Page render: no upstream. The last good ladder (flagged stale) or an
        // empty one; the panel's own poll replaces it within a second or two.
        if (UpstreamGuard::isCacheOnly()) {
            return $this->withLastGood($lastGoodKey, $this->emptyBook($symbol, $pair));
        }

        // Every open Fast Trading tab polls the same key every 2s; without a
        // lock each expiry fanned out into one depth request per tab.
        $lock = Cache::lock('lock:'.$cacheKey, 15);

        try {
            $lock->block((int) config('market.lock_wait_seconds', 4));
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            $lock = null;
        }

        try {
            $cached = Cache::get($cacheKey);

            return is_array($cached) ? $cached : $this->fetch($symbol, $pair, $limit);
        } finally {
            $lock?->release();
        }
    }

    /**
     * Fetches and caches a fresh book regardless of the cache — used by the
     * scheduler (app:warm-market-panels) so client polls are pure cache hits.
     */
    public function refresh(string $symbol, int $limit = 12): array
    {
        $symbol = strtoupper(trim($symbol));
        $pair = $this->pairFor($symbol);

        if (! $pair) {
            return $this->emptyBook($symbol, '');
        }

        return $this->fetch($symbol, $pair, min(max($limit, 1), self::MAX_LIMIT));
    }

    private function fetch(string $symbol, string $pair, int $limit): array
    {
        $cacheKey = "market:binance:depth:{$pair}:{$limit}";
        $lastGoodKey = "market:binance:depth:last-good:{$pair}:{$limit}";

        [$baseUrl, $resolveError] = $this->hosts->resolve();

        if (! $baseUrl) {
            return $this->withLastGood(
                $lastGoodKey,
                $this->emptyBook($symbol, $pair, $resolveError),
            );
        }

        try {
            $payload = Http::timeout(self::FETCH_TIMEOUT_SECONDS)
                ->get("{$baseUrl}/api/v3/depth", [
                    'symbol' => $pair,
                    'limit' => $limit,
                ])
                ->throw()
                ->json();
        } catch (\Throwable $e) {
            Log::error('Binance order book fetch failed.', [
                'symbol' => $symbol,
                'pair' => $pair,
                'host' => $baseUrl,
                'error' => $e->getMessage(),
            ]);

            // The memoised host answered /ping but refused the real endpoint.
            // Dropping the memo lets the next call probe again instead of
            // pinning a dead host for the full 5 minute TTL.
            $this->hosts->forget();

            return $this->withLastGood(
                $lastGoodKey,
                $this->emptyBook($symbol, $pair, 'Gagal mengambil data dari Binance.'),
            );
        }

        $book = $this->build($symbol, $pair, is_array($payload) ? $payload : []);

        // An empty ladder is not cached as fresh: if Binance is briefly
        // unreachable the UI should show the reason and recover on the next
        // poll, rather than having a blank book pinned in cache.
        if ($book['bids'] !== [] || $book['asks'] !== []) {
            Cache::put($cacheKey, $book, (int) config('market.order_book_cache_ttl', self::CACHE_SECONDS));
            Cache::put($lastGoodKey, $book, self::LAST_GOOD_SECONDS);
        }

        return $book;
    }

    /**
     * Binance returns {bids: [[price, qty], ...], asks: [...]} where bids are
     * already ordered best-first (highest) and asks best-first (lowest). The
     * running `total` is the depth *value* in quote currency, which is what
     * actually expresses pressure: a single huge bid wall matters more than a
     * thin level spread wide.
     */
    private function build(string $symbol, string $pair, array $payload): array
    {
        $bids = $this->levels($payload['bids'] ?? []);
        $asks = $this->levels($payload['asks'] ?? []);

        // Sum price x amount per level. Summing the 'total' column instead
        // would add up the *running* totals and report several times the real
        // depth, which would visibly skew the pressure bar.
        $bidVolume = array_sum(array_map(
            fn (array $level) => $level['price'] * $level['amount'],
            $bids,
        ));
        $askVolume = array_sum(array_map(
            fn (array $level) => $level['price'] * $level['amount'],
            $asks,
        ));
        $sum = $bidVolume + $askVolume;

        $bestBid = $bids[0]['price'] ?? null;
        $bestAsk = $asks[0]['price'] ?? null;
        $spread = ($bestBid !== null && $bestAsk !== null) ? $bestAsk - $bestBid : null;

        return [
            'symbol' => $symbol,
            'pair' => $pair,
            'supported' => true,
            'stale' => false,
            'error' => null,
            'bids' => $bids,
            'asks' => $asks,
            'bidVolume' => $bidVolume,
            'askVolume' => $askVolume,
            'bidPressure' => $sum > 0 ? round($bidVolume / $sum * 100, 1) : 0.0,
            'askPressure' => $sum > 0 ? round($askVolume / $sum * 100, 1) : 0.0,
            'spread' => $spread !== null ? round($spread, 8) : null,
            'spreadPct' => ($spread !== null && $bestBid) ? round($spread / $bestBid * 100, 4) : null,
            'updatedAt' => time(),
        ];
    }

    private function levels(array $rows): array
    {
        $levels = [];
        $runningTotal = 0.0;

        foreach ($rows as $row) {
            if (! is_array($row) || ! isset($row[0], $row[1])) {
                continue;
            }

            $price = (float) $row[0];
            $amount = (float) $row[1];

            if ($price <= 0) {
                continue;
            }

            $runningTotal += $price * $amount;

            $levels[] = [
                'price' => $price,
                'amount' => $amount,
                'total' => round($runningTotal, 2),
            ];
        }

        return $levels;
    }

    private function pairFor(string $symbol): ?string
    {
        $pairs = (array) config('market.binance_pairs', []);

        if ($symbol === 'USDT') {
            return null;
        }

        return isset($pairs[$symbol]) ? (string) $pairs[$symbol] : null;
    }

    /**
     * Falls back to the previous good snapshot so a transient failure keeps the
     * ladder on screen, clearly marked stale, rather than replacing real data
     * with an error message.
     *
     * @param  array<string, mixed>  $empty
     * @return array<string, mixed>
     */
    private function withLastGood(string $lastGoodKey, array $empty): array
    {
        $lastGood = Cache::get($lastGoodKey);

        if (! is_array($lastGood)) {
            return $empty;
        }

        // Overwrite, not union: `+` keeps the *left* operand's value for keys
        // that exist on both sides, so `$lastGood + ['stale' => true]` would
        // keep the cached `stale => false` and silently never flag anything.
        return array_merge($lastGood, ['stale' => true, 'error' => $empty['error']]);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyBook(string $symbol, string $pair, ?string $error = null): array
    {
        return [
            'symbol' => $symbol,
            'pair' => $pair,
            // Distinguishes "this pair has no book" (XAU) from "the fetch
            // failed", so the UI can pick the right message and never imply the
            // asset is untradeable when it is actually a network problem.
            'supported' => $pair !== '',
            'stale' => false,
            'error' => $error,
            'bids' => [],
            'asks' => [],
            'bidVolume' => 0.0,
            'askVolume' => 0.0,
            'bidPressure' => 0.0,
            'askPressure' => 0.0,
            'spread' => null,
            'spreadPct' => null,
            'updatedAt' => time(),
        ];
    }
}