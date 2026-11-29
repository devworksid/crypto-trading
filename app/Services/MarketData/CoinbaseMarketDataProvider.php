<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Coinbase Exchange public ticker, used as a backup price source between
 * Binance and Indodax (order set by market.price_sources).
 *
 * Read path vs. warm path:
 *  - getQuote() ONLY reads the cache. It never opens a connection, so a user
 *    request can never wait on Coinbase.
 *  - refreshSymbols() is the only place that calls Coinbase. It is driven by
 *    app:refresh-market-prices (via FailoverMarketDataProvider::refresh()),
 *    and only for symbols the earlier source (Binance) could not price, so
 *    while Binance is healthy Coinbase is not contacted at all.
 *
 * Endpoint: GET {base_url}/products/{product_id}/ticker — public, no key.
 * Coinbase rejects requests without a User-Agent, so one is always sent.
 * There is no batch ticker, so it is one request per symbol.
 *
 * Failed or empty results are never written as prices: a symbol only enters
 * the cache with a positive numeric price.
 */
class CoinbaseMarketDataProvider implements MarketDataProvider
{
    private const CACHE_KEY = 'market:coinbase:quotes';

    private const STATS_CACHE_PREFIX = 'market:coinbase:stats:';

    private const CIRCUIT_OPEN_KEY = 'market:coinbase:circuit-open';

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        $symbol = strtoupper($symbol);

        if ($symbol === 'USDT') {
            return null; // USDT is priced by the other providers as the static 1.00.
        }

        // Cache only — see class docblock.
        return (Cache::get(self::CACHE_KEY) ?? [])[$symbol] ?? null;
    }

    public function listSymbols(): array
    {
        return array_keys($this->products());
    }

    public function refresh(): void
    {
        $this->refreshSymbols($this->listSymbols());
    }

    /**
     * Fetches the given symbols (those configured in market.coinbase_products;
     * anything else, e.g. XAU, is ignored rather than priced with another
     * asset) and caches the ones that returned a valid price.
     *
     * @param  list<string>  $symbols
     */
    public function refreshSymbols(array $symbols): void
    {
        if (! config('services.coinbase.enabled', true)) {
            return;
        }

        $products = $this->products();
        $symbols = array_values(array_filter(
            array_map('strtoupper', $symbols),
            fn ($s) => isset($products[$s]),
        ));

        if ($symbols === [] || Cache::has(self::CIRCUIT_OPEN_KEY)) {
            return;
        }

        $quotes = [];

        foreach ($symbols as $symbol) {
            $quote = $this->fetchSymbol($symbol, $products[$symbol]);

            if ($quote === false) {
                // Host unreachable: stop this run and skip Coinbase for a
                // while, so a blocked network costs one timeout, not one per
                // symbol per second.
                Cache::put(self::CIRCUIT_OPEN_KEY, true, now()->addSeconds((int) config('services.coinbase.circuit_cooldown', 30)));
                break;
            }

            if ($quote !== null) {
                $quotes[$symbol] = $quote;
            }
        }

        if ($quotes !== []) {
            Cache::put(self::CACHE_KEY, $quotes, (int) config('market.coinbase_cache_ttl', 5));
        }
    }

    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        return []; // Backup price source only; candles stay with Binance.
    }

    /**
     * Tries each configured product for the symbol in order (USDT first, then
     * USD where configured).
     *
     * @param  list<string>  $productIds
     * @return array<string, mixed>|null|false quote, null = no price, false = host unreachable
     */
    private function fetchSymbol(string $symbol, array $productIds): array|null|false
    {
        foreach ($productIds as $productId) {
            $ticker = $this->request($symbol, "/products/{$productId}/ticker");

            if ($ticker === false) {
                return false;
            }

            $price = is_array($ticker) && is_numeric($ticker['price'] ?? null) ? (float) $ticker['price'] : 0.0;

            if ($price <= 0) {
                if ($ticker !== null) {
                    Log::warning('Coinbase ticker returned no usable price.', ['symbol' => $symbol, 'product' => $productId]);
                }

                continue;
            }

            return $this->buildQuote($symbol, $productId, $price);
        }

        return null;
    }

    /**
     * 24h high/low/open come from /stats, which changes slowly, so it is
     * cached for a minute instead of being fetched every second. If it fails
     * the quote is still valid; high/low fall back to the price and change to 0.
     */
    private function buildQuote(string $symbol, string $productId, float $price): array
    {
        $statsKey = self::STATS_CACHE_PREFIX.$productId;
        $stats = Cache::get($statsKey);

        if ($stats === null) {
            $fetched = $this->request($symbol, "/products/{$productId}/stats");

            if (is_array($fetched) && is_numeric($fetched['open'] ?? null)) {
                $stats = $fetched;
                Cache::put($statsKey, $stats, 60);
            }
        }

        $open = (float) ($stats['open'] ?? 0);

        return [
            'symbol' => $symbol,
            'name' => config('market.symbols')[$symbol] ?? $symbol,
            'price' => round($price, 8),
            'change_24h' => $open > 0 ? round((($price - $open) / $open) * 100, 2) : 0.0,
            'high_24h' => round((float) ($stats['high'] ?? $price), 8),
            'low_24h' => round((float) ($stats['low'] ?? $price), 8),
            'volume_24h' => round((float) ($stats['volume'] ?? 0) * $price, 2),
        ];
    }

    /**
     * One GET with a short timeout and a bounded retry on 429/5xx only.
     * A connection failure is not retried (it is a blocked/dead host).
     *
     * @return array<string, mixed>|null|false decoded body, null on HTTP error, false if unreachable
     */
    private function request(string $symbol, string $path): array|null|false
    {
        $baseUrl = rtrim((string) config('services.coinbase.base_url'), '/');
        $attempts = max(1, (int) config('services.coinbase.attempts', 2));

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::withHeaders(['User-Agent' => (string) config('services.coinbase.user_agent', 'market-price-client')])
                    ->acceptJson()
                    ->timeout((float) config('services.coinbase.timeout', 3))
                    ->get($baseUrl.$path);
            } catch (ConnectionException $e) {
                Log::warning('Coinbase price fetch failed: host unreachable.', [
                    'symbol' => $symbol,
                    'status' => null,
                    'error' => $e->getMessage(),
                ]);

                return false;
            }

            if ($response->successful()) {
                $json = $response->json();

                return is_array($json) ? $json : null;
            }

            $retryable = $response->status() === 429 || $response->serverError();

            Log::warning('Coinbase price fetch failed.', [
                'symbol' => $symbol,
                'path' => $path,
                'status' => $response->status(),
                'error' => mb_substr((string) ($response->json('message') ?? $response->body()), 0, 200),
                'attempt' => $attempt,
            ]);

            if (! $retryable) {
                return null;
            }

            if ($attempt < $attempts) {
                usleep(200_000);
            }
        }

        return null;
    }

    /**
     * @return array<string, list<string>> symbol => product ids, in priority order
     */
    private function products(): array
    {
        return collect(config('market.coinbase_products', []))
            ->map(fn ($ids) => array_values(array_filter(array_map('trim', is_array($ids) ? $ids : explode(',', (string) $ids)))))
            ->filter()
            ->all();
    }
}
