<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;


/**
 * Tries Binance first (deeper liquidity, ticks far more often — see
 * BinanceMarketDataProvider), falling back to Indodax per-symbol whenever
 * Binance can't price something. This covers three cases transparently:
 *
 *  - Binance is fully reachable: BTC/ETH/SOL/SHIB/USDT come from Binance,
 *    XAU comes from Indodax's CoinGecko path (Binance has no gold market).
 *  - Binance is blocked/unreachable (e.g. an Indonesian ISP hitting
 *    Kominfo's Trust+ Positif DNS filter): every symbol falls through to
 *    Indodax, identical to the app's behavior before Binance was added.
 *  - Binance answers for some symbols but not others (partial outage):
 *    each symbol falls back independently.
 *
 * This is the binding used everywhere in production (see
 * AppServiceProvider) — nothing outside this class needs to know which
 * upstream actually answered.
 */
class FailoverMarketDataProvider implements MarketDataProvider
{

    public function __construct(
        private readonly BinanceMarketDataProvider $primary,
        private readonly IndodaxMarketDataProvider $fallback,
    ) {}

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        return $this->primary->getQuote($symbol) ?? $this->fallback->getQuote($symbol);
    }

    public function listSymbols(): array
    {
        return $this->fallback->listSymbols();
    }

    /**
     * Refresh both sources. They cache independently and either may be
     * answering for any given symbol (see the class docblock), so invalidating
     * only one would leave the refresh half-done — the surviving source's
     * stale entry would keep satisfying getQuote() and the caller would see
     * no change at all.
     */
    public function refresh(): void
    {
        $this->primary->refresh();
        $this->fallback->refresh();
    }

    /**
     * Delegates to whichever source is actually answering, so the chart always
     * comes from the same venue as the price beside it.
     *
     * Previously this synthesised candles locally, which meant the chart could
     * show an invented trend even while the headline price was genuinely live.
     * An empty result is now passed through as empty: if the active source has
     * no real OHLCV for that timeframe, the UI says so rather than drawing a
     * fiction. Note this mirrors getQuote()'s primary-then-fallback order, but
     * on an *empty* result rather than a null one — a source that is reachable
     * but has no data for this timeframe should not silently hand over to the
     * other venue's scale.
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        $candles = $this->primary->getCandles($symbol, $timeframe, $limit);

        return $candles !== [] ? $candles : $this->fallback->getCandles($symbol, $timeframe, $limit);
    }
}
