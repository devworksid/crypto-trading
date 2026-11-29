<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;

/**
 * Asks an ordered list of price sources and uses the first one that can price
 * each symbol. The order comes from market.price_sources (default
 * coinbase,binance,indodax via MARKET_PRICE_SOURCES; see AppServiceProvider):
 *
 *  - Coinbase reachable: BTC/ETH/SOL/SHIB come from Coinbase (USDT product
 *    first, USD fallback — see market.coinbase_products).
 *  - Coinbase blocked, failing or missing a symbol: Binance prices it.
 *  - XAU (no Coinbase or Binance market): Indodax's CoinGecko path.
 *  - Partial outage: each symbol falls back on its own.
 *
 * This is the binding used everywhere in production. Nothing outside this
 * class needs to know which upstream actually answered.
 */
class FailoverMarketDataProvider implements MarketDataProvider
{
    /** @var list<MarketDataProvider> */
    private readonly array $sources;

    public function __construct(MarketDataProvider ...$sources)
    {
        $this->sources = array_values($sources);
    }

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        foreach ($this->sources as $source) {
            if ($quote = $source->getQuote($symbol)) {
                return $quote;
            }
        }

        return null;
    }

    public function listSymbols(): array
    {
        // The last source (Indodax) lists every configured symbol. Earlier
        // sources are merged in so nothing goes missing if the order changes.
        $lists = array_map(fn ($s) => $s->listSymbols(), array_reverse($this->sources));

        return array_values(array_unique(array_merge(...$lists)));
    }

    /**
     * Refresh the sources in order. Each source caches on its own and any of
     * them may be answering for a given symbol, so all of them are refreshed.
     * The exception is Coinbase (one request per symbol): it is only asked for
     * the symbols that the sources before it could not price. As the first
     * source that is every symbol; Binance (one batch request) still refreshes
     * every run, so the fallback is warm the moment Coinbase fails.
     */
    public function refresh(): void
    {
        $missing = array_values(array_filter($this->listSymbols(), fn ($s) => $s !== 'USDT'));

        foreach ($this->sources as $source) {
            if ($source instanceof CoinbaseMarketDataProvider) {
                $source->refreshSymbols($missing);
            } else {
                $source->refresh();
            }

            $missing = array_values(array_filter($missing, fn ($s) => $source->getQuote($s) === null));
        }
    }

    /**
     * First source with real OHLCV wins, so the chart comes from the same
     * venue as the price beside it whenever possible. An empty result is
     * passed through as empty: no candles are invented.
     */
    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        foreach ($this->sources as $source) {
            $candles = $source->getCandles($symbol, $timeframe, $limit);

            if ($candles !== []) {
                return $candles;
            }
        }

        return [];
    }
}
