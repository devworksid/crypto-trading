<?php

namespace App\Http\Middleware;

use App\Services\MarketData\UpstreamGuard;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Page renders (GET/HEAD, HTML) read market data from cache only.
 *
 * Every user page renders the header ticker, and the fast-trading / wallet
 * pages value quotes and the order book server-side. Before this, a cold
 * cache turned each of those into sequential upstream HTTP calls inside the
 * page request. Prices are kept warm by the scheduler
 * (app:refresh-market-prices, app:warm-market-panels); anything missing
 * renders empty and the page's own polling fills it in.
 *
 * Not applied to JSON requests (polls fall back to a single-flight upstream
 * fetch so a deployment without a running scheduler still gets prices) nor
 * to POSTs (opening a trade keeps reading the price exactly as before).
 */
class MarketDataCacheOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() || $request->expectsJson()) {
            return $next($request);
        }

        return UpstreamGuard::cacheOnly(fn () => $next($request));
    }
}
