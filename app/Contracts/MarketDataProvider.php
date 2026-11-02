<?php

namespace App\Contracts;

interface MarketDataProvider
{
    /**
     * Current price of $symbol quoted in USDT, or null if unknown.
     */
    public function getPrice(string $symbol): ?float;

    /**
     * Quote snapshot: name, price, 24h change/high/low/volume. Null if unknown.
     *
     * @return array{symbol: string, name: string, price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}|null
     */
    public function getQuote(string $symbol): ?array;

    /**
     * All symbols this provider knows prices for (e.g. ['BTC', 'ETH', ...]).
     *
     * @return list<string>
     */
    public function listSymbols(): array;

    /**
     * Discard any cached quotes and re-fetch them from upstream now, so the
     * next getQuote()/getPrice() call is served from a freshly written cache.
     *
     * This exists because "cached until it expires" and "refresh on a
     * schedule" are different concerns. A provider's getQuote() is built on
     * Cache::remember(), which only calls its fetch closure on a *miss* — so
     * something that runs every second to keep prices current would just
     * re-read the same entry and go on serving a snapshot that is as old as
     * the TTL. Forcing the invalidation here is what makes an externally
     * driven refresh cadence actually mean anything.
     *
     * Implementations must leave any circuit breaker alone: a provider that
     * is known-unreachable should stay skipped rather than have a scheduled
     * caller pay its connect-timeout on every tick. Failure handling is
     * unchanged too — a refresh that can't reach upstream still leaves the
     * previous prices in place rather than blanking them.
     */
    public function refresh(): void;

    /**
     * OHLCV candles for a symbol, oldest first. Empty array if unknown.
     * $timeframe is one of: 1m, 5m, 15m, 1h, 4h, 1d.
     *
     * @return list<array{time: int, open: float, high: float, low: float, close: float, volume: float}>
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array;
}
