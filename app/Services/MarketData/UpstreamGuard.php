<?php

namespace App\Services\MarketData;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

/**
 * Controls when market-data reads may go to an upstream API.
 *
 * Two policies, both about keeping slow third-party HTTP off the paths users
 * wait on:
 *
 *  - cache-only scope: while a page is being rendered (see the
 *    MarketDataCacheOnly middleware) providers answer from cache and never
 *    open a connection. A miss renders as "no data yet"; the page's own async
 *    polls fill it in a moment later. Measured before this existed, a cold
 *    cache made GET /fast-trading wait ~2.0-2.4s on 4 sequential upstream
 *    calls (ping, ticker, CoinGecko, depth) before sending a single byte.
 *
 *  - single-flight: outside that scope (scheduler, AJAX polls, trade POSTs) a
 *    cache miss is filled by ONE caller holding a lock; concurrent callers
 *    wait briefly for that result instead of each hitting the upstream when a
 *    popular key expires (cache stampede).
 *
 * Cache-only reads return FRESH entries only, never a stale fallback: the
 * same price reads feed settlement on page load (settleExpiredForUser), and a
 * miss there must defer settlement to the scheduler rather than settle on an
 * old snapshot.
 */
final class UpstreamGuard
{
    private static int $cacheOnlyDepth = 0;

    /**
     * Runs $callback with upstream fetches disabled.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function cacheOnly(Closure $callback): mixed
    {
        self::$cacheOnlyDepth++;

        try {
            return $callback();
        } finally {
            self::$cacheOnlyDepth--;
        }
    }

    public static function isCacheOnly(): bool
    {
        return self::$cacheOnlyDepth > 0;
    }

    /**
     * Cache read-through with stampede protection.
     *
     * Returns the cached value when present. Otherwise, in cache-only scope,
     * returns null without fetching. Otherwise one caller runs $fetch under a
     * lock and stores the result if $shouldCache approves it (failed / empty
     * results are not stored as if they were valid data); callers that arrive
     * meanwhile wait up to market.lock_wait_seconds and then read what it
     * stored.
     *
     * @param  Closure(): mixed  $fetch
     * @param  (Closure(mixed): bool)|null  $shouldCache
     */
    public static function remember(string $key, int|float|\DateTimeInterface $ttl, Closure $fetch, ?Closure $shouldCache = null): mixed
    {
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        if (self::isCacheOnly()) {
            return null;
        }

        $store = function () use ($key, $ttl, $fetch, $shouldCache) {
            $fresh = $fetch();

            if ($fresh !== null && ($shouldCache === null || $shouldCache($fresh))) {
                Cache::put($key, $fresh, is_float($ttl) ? (int) ceil($ttl) : $ttl);
            }

            return $fresh;
        };

        try {
            return Cache::lock('lock:'.$key, 15)->block(
                (int) config('market.lock_wait_seconds', 4),
                // Re-check inside the lock: the caller that held it before us
                // has usually just filled the key.
                fn () => Cache::get($key) ?? $store(),
            );
        } catch (LockTimeoutException) {
            // The holder is stuck past our wait budget; fetching ourselves is
            // what would have happened without the lock at all.
            return $store();
        }
    }
}
