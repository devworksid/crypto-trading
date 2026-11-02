<?php

namespace App\Console\Commands;

use App\Contracts\MarketDataProvider;
use Illuminate\Console\Command;

/**
 * Warms the live price cache ahead of the browser polls.
 *
 * Why this exists instead of just letting the polls fetch: pricing a symbol
 * costs one upstream round trip, and from this project's network that is
 * ~0.6s (see IndodaxMarketDataProvider — the per-pair pool costs the same as
 * a single pair, because it's pure RTT, not payload). `php artisan serve` is
 * a single-threaded process, so *any* request that pays that round trip
 * blocks every other request behind it — including the POST that opens a
 * fast-trade position. Left to the polls, that happened on essentially every
 * poll and left the worker ~85% busy, which is what made the open-position
 * submit look frozen.
 *
 * So the refresh is pulled out of the request path entirely: this command
 * pays the round trip once per second on the scheduler's own process, and
 * the polls (MarketController::quotes/quote) find a warm cache and return in
 * milliseconds. Freshness is bounded by how often this runs, not by how long
 * an upstream happens to take.
 *
 * Nothing here decides anything — the providers own all failure handling
 * (stale snapshot plus a circuit breaker), and a refresh that fails just
 * leaves the previous prices in place. That's the intended outcome: the worst
 * case is one stale second, never a blank price.
 */
class RefreshMarketPrices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:refresh-market-prices';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh the cached market prices so quote requests stay fast';

    /**
     * Execute the console command.
     */
    public function handle(MarketDataProvider $marketData): int
    {
        // Invalidate first, then read. Simply calling getQuote() would not do
        // it: those are Cache::remember() calls, which only hit upstream on a
        // miss, so a per-second refresh would just re-read the same entry and
        // keep serving a snapshot as old as the TTL. refresh() is what makes
        // this command's cadence mean anything.
        $marketData->refresh();

        // Then warm, so the cache is already populated for the next request
        // rather than the first unlucky visitor paying the round trip. Each
        // provider batches internally — one Indodax fetch covers all four
        // crypto symbols — so this is two upstream requests, not one per
        // symbol. Driven off listSymbols() so it follows
        // config('market.symbols') without being updated alongside it.
        $refreshed = 0;
        $missing = [];

        foreach ($marketData->listSymbols() as $symbol) {
            if ($symbol === 'USDT') {
                continue;
            }

            $marketData->getQuote($symbol) ? $refreshed++ : $missing[] = $symbol;
        }

        // Reported but never fatal: a symbol with no price right now is a
        // degraded display, not a reason to fail the run and let the
        // scheduler log a spurious error every second.
        $this->line(sprintf(
            'Refreshed %d symbol(s)%s.',
            $refreshed,
            $missing === [] ? '' : ' — no price for: '.implode(', ', $missing),
        ));

        return self::SUCCESS;
    }
}