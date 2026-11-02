<?php

namespace App\Services\MarketData;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Resolves which configured Binance host is currently reachable.
 *
 * Shared by every Binance-backed feature (quotes, candles, and the order book)
 * for one reason: the probe costs a full HTTP round trip, and api.binance.com
 * is blocked on Indonesian ISPs, so an un-probed request to it burns its whole
 * timeout before failing. The first host that answers /api/v3/ping is remembered
 * for WORKING_HOST_TTL_SECONDS, so subsequent calls cost nothing.
 *
 * When the order book had its own copy of this logic it re-probed on every call
 * — once per page load plus once every 2 seconds per open tab — which both
 * wasted the request budget and intermittently resolved to the blocked host.
 */
class BinanceHostResolver
{
    /**
     * Shared with BinanceMarketDataProvider so a host proven good for quotes is
     * immediately reused for candles and depth.
     */
    public const WORKING_HOST_KEY = 'market:binance:working-host';

    private const WORKING_HOST_TTL_SECONDS = 300;

    /**
     * @return array{0: string|null, 1: string|null} [baseUrl, error]
     */
    public function resolve(bool $forceProbe = false): array
    {
        $hosts = array_values(array_filter(array_map(
            fn ($host) => rtrim((string) $host, '/'),
            (array) config('services.binance.base_urls', []),
        )));

        if ($hosts === []) {
            $legacy = config('services.binance.base_url');

            return $legacy ? [rtrim($legacy, '/'), null] : [null, 'no hosts configured'];
        }

        if (! $forceProbe && Cache::has(self::WORKING_HOST_KEY)) {
            $cached = Cache::get(self::WORKING_HOST_KEY);

            if (in_array($cached, $hosts, true)) {
                return [$cached, null];
            }
        }

        $timeout = (float) config('market.binance_timeout', 1.5);
        $errors = [];

        foreach ($hosts as $host) {
            try {
                Http::timeout($timeout)->get("{$host}/api/v3/ping")->throw();

                Cache::put(self::WORKING_HOST_KEY, $host, now()->addSeconds(self::WORKING_HOST_TTL_SECONDS));

                return [$host, null];
            } catch (\Throwable $e) {
                $errors[] = $host.' ('.$e->getMessage().')';
            }
        }

        Log::warning('No configured Binance host responded.', ['tried' => $errors]);

        return [null, 'no Binance host responded: '.implode(', ', $errors)];
    }

    /**
     * Drops the memoised host so the next call probes again. Called when a real
     * request fails: the host that answered /ping can still refuse the actual
     * endpoint, and re-probing is how a request recovers without waiting 5
     * minutes for the TTL.
     */
    public function forget(): void
    {
        Cache::forget(self::WORKING_HOST_KEY);
    }
}