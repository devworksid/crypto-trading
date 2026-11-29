<?php

namespace App\Console\Commands;

use App\Services\MarketData\BinanceMarketDataProvider;
use App\Services\MarketData\OrderBookService;
use Illuminate\Console\Command;

/**
 * Keeps the Fast Trading panels' data warm off the request path: the order
 * book and the default 1m candles for market.warm_symbols.
 *
 * Every open Fast Trading tab polls the order book every 2s and loads 1m
 * candles on open. With this running those are cache hits; without it the
 * first poller after each expiry pays the upstream round trip (~0.6-1.7s
 * measured) — single-flighted, but still paid on a user request.
 *
 * Kept separate from app:refresh-market-prices on purpose: depth requests
 * have a 3s timeout, and sharing that command's per-second slot would let a
 * slow depth fetch delay the price refresh that settlement depends on.
 */
class WarmMarketPanels extends Command
{
    protected $signature = 'app:warm-market-panels';

    protected $description = 'Warm order book and default candle caches for the Fast Trading panels';

    public function handle(OrderBookService $orderBook, BinanceMarketDataProvider $binance): int
    {
        if (! config('services.binance.enabled') || ! config('market.warm_panels', true)) {
            return self::SUCCESS;
        }

        $pairs = (array) config('market.binance_pairs', []);
        $symbols = array_values(array_filter(
            (array) config('market.warm_symbols', [array_key_first($pairs)]),
            fn ($s) => is_string($s) && isset($pairs[strtoupper($s)]),
        ));

        foreach ($symbols as $symbol) {
            $book = $orderBook->refresh($symbol, 12);

            // Candles: only when the fresh copy has expired (15s for 1m), so
            // this costs one klines request per TTL, not one per run.
            $candles = $binance->getCandles($symbol, '1m', 150);

            $this->line(sprintf(
                '%s: book %d/%d levels, %d candles',
                $symbol,
                count($book['bids'] ?? []),
                count($book['asks'] ?? []),
                count($candles),
            ));
        }

        return self::SUCCESS;
    }
}
