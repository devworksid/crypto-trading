<?php

namespace Tests\Unit\Services\MarketData;

use App\Services\MarketData\BinanceMarketDataProvider;
use App\Services\MarketData\IndodaxMarketDataProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * OHLCV must be real, and it must be the requested asset's.
 *
 * Both providers here have a specific way of lying that this file exists to
 * block:
 *
 *   - Binance could return an invented series when klines are unreachable.
 *   - Indodax could return the WRONG ASSET's candles. /api/trades?pair=X
 *     silently ignores the pair argument and hands back BTC/IDR trades for
 *     every X, so anything aggregating it paints the ETH chart with BTC
 *     prices. Indodax is therefore asserted to return nothing at all.
 */
class CandleProvenanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'market.binance_pairs' => ['BTC' => 'BTCUSDT'],
            'market.indodax_cross_pairs' => ['BTC' => 'btc_idr', 'ETH' => 'eth_idr'],
            'market.binance_timeout' => 1.5,
            // Wildcard hosts throughout: the provider probes a *list* of Binance
            // hosts (data-api.binance.vision first, then api.binance.com), so a
            // fake pinned to one hostname silently misses and the test starts
            // hitting the real network.
            'services.binance.base_urls' => ['https://data-api.binance.vision'],
            'services.binance.base_url' => 'https://data-api.binance.vision',
        ]);
    }

    private function fakeKlines(): void
    {
        Http::fake([
            '*/api/v3/ping' => Http::response([]),
            '*/api/v3/klines*' => Http::response([
                [1750000000000, '85000.10', '85600.00', '84800.00', '85500.50', '12.5', 1750000059999],
                [1750000060000, '85500.50', '85900.00', '85400.00', '85800.25', '9.75', 1750000119999],
            ]),
        ]);
    }

    public function test_binance_maps_klines_onto_our_candle_shape(): void
    {
        $this->fakeKlines();

        $candles = (new BinanceMarketDataProvider)->getCandles('BTC', '1m', 100);

        $this->assertCount(2, $candles);

        // Binance reports openTime in milliseconds; the chart wants seconds.
        $this->assertSame(1750000000, $candles[0]['time']);
        $this->assertEqualsWithDelta(85000.10, $candles[0]['open'], 0.0001);
        $this->assertEqualsWithDelta(85600.00, $candles[0]['high'], 0.0001);
        $this->assertEqualsWithDelta(84800.00, $candles[0]['low'], 0.0001);
        $this->assertEqualsWithDelta(85500.50, $candles[0]['close'], 0.0001);
        $this->assertEqualsWithDelta(12.5, $candles[0]['volume'], 0.0001);

        $this->assertSame(1750000060, $candles[1]['time']);
        $this->assertEqualsWithDelta(85800.25, $candles[1]['close'], 0.0001);
    }

    public function test_binance_returns_nothing_when_klines_are_unreachable(): void
    {
        Http::fake(['*' => Http::response('', 503)]);

        $this->assertSame([], (new BinanceMarketDataProvider)->getCandles('BTC', '1m', 100));
    }

    /**
     * A dropped request must not blank a chart that rendered fine moments ago.
     *
     * The same guarantee the order book makes: serve the previous good
     * snapshot, flagged stale, instead of an empty book.
     *
     * Observed live: inside an otherwise healthy loop one SOL request came back
     * empty and the UI swapped a good chart for its "no data" panel. Since past
     * candles never change retroactively, serving the last known good series is
     * both truthful and far less alarming than a blank panel.
     */
    public function test_a_failed_refetch_falls_back_to_the_last_known_good_series(): void
    {
        // One stub with a toggle. Calling Http::fake() a second time does NOT
        // replace the earlier stubs — it appends them, and matching is
        // first-hit-wins, so a "fail everything" fake registered after a
        // "good klines" fake would never fire. A flag avoids that trap.
        $fail = false;
        $goodRows = [
            [1750000000000, '85000.10', '85600.00', '84800.00', '85500.50', '12.5', 1750000059999],
            [1750000060000, '85500.50', '85900.00', '85400.00', '85800.25', '9.75', 1750000119999],
        ];

        Http::fake([
            '*' => function () use (&$fail, $goodRows) {
                return $fail
                    ? Http::response('', 503)
                    : Http::response($goodRows);
            },
        ]);

        $provider = new BinanceMarketDataProvider;

        $fresh = $provider->getCandles('BTC', '1m', 100);
        $this->assertCount(2, $fresh, 'Preflight: the first fetch should succeed.');

        // Expire the 30s fresh copy but leave the long-lived fallback in place,
        // then make every subsequent request fail.
        Cache::forget('market:binance:candles:BTCUSDT:1m:100');
        $fail = true;

        $afterFailure = $provider->getCandles('BTC', '1m', 100);

        $this->assertNotSame([], $afterFailure, 'A transient failure must not blank the chart.');
        $this->assertSame($fresh, $afterFailure, 'The fallback must be the exact last good series.');

        // With no good copy left to fall back on, it is [] rather than invented data.
        Cache::flush();

        $this->assertSame([], $provider->getCandles('BTC', '1m', 100));
    }

    public function test_binance_returns_nothing_for_an_unconfigured_symbol(): void
    {
        $this->fakeKlines();

        $this->assertSame([], (new BinanceMarketDataProvider)->getCandles('DOGE', '1m', 100));
    }

    public function test_binance_rejects_an_unknown_timeframe(): void
    {
        $this->fakeKlines();

        $this->assertSame([], (new BinanceMarketDataProvider)->getCandles('BTC', '7m', 100));
    }

    /**
     * '1m' is one MINUTE on Binance and '1M' is one MONTH. An earlier version
     * lowercased the timeframe before matching, which collapsed the month
     * timeframe onto the minute one — the month chart silently rendered a
     * minute series, at a third of a second's latency, so nothing looked wrong.
     *
     */
    #[DataProvider('timeframeLabels')]
    public function test_each_timeframe_label_maps_to_its_own_binance_interval(string $label, string $expected): void
    {
        $seen = [];

        Http::fake([
            '*/api/v3/ping' => Http::response([]),
            '*/api/v3/klines*' => function ($request) use (&$seen) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?: '', $query);
                $seen = $query;

                return Http::response([
                    [1750000000000, '1', '2', '0.5', '1.5', '10', 1750000059999],
                ]);
            },
        ]);

        $candles = (new BinanceMarketDataProvider)->getCandles('BTC', $label, 100);

        $this->assertNotSame([], $candles, "{$label} should have produced candles.");
        $this->assertSame($expected, $seen['interval'] ?? null, "{$label} must request interval {$expected}.");
    }

    public static function timeframeLabels(): array
    {
        return [
            'minute is lowercase' => ['1m', '1m'],
            'month is uppercase' => ['1M', '1M'],
            'five minute' => ['5m', '5m'],
            'fifteen minute' => ['15m', '15m'],
            'hour' => ['1H', '1h'],
            'four hour' => ['4H', '4h'],
            'day' => ['1D', '1d'],
            'week' => ['1W', '1w'],
            'long form month' => ['1mo', '1M'],
        ];
    }

    /**
     * Binance has no 3-month interval, so the label must be refused outright
     * rather than sent and answered with {"code":-1120,"msg":"Invalid interval."}.
     */
    public function test_binance_refuses_the_nonexistent_three_month_interval(): void
    {
        Http::fake([
            '*/api/v3/ping' => Http::response([]),
            '*/api/v3/klines*' => Http::response(['code' => -1120, 'msg' => 'Invalid interval.']),
        ]);

        $this->assertSame([], (new BinanceMarketDataProvider)->getCandles('BTC', '3M', 100));
        $this->assertSame([], (new BinanceMarketDataProvider)->getCandles('BTC', '3mo', 100));
    }

    /**
     * The regression that matters most: Indodax must never contribute candles.
     *
     * Even with the trade feed perfectly reachable, an empty array is correct —
     * because the only endpoint available ignores the requested pair.
     */
    public function test_indodax_never_returns_candles_for_any_symbol(): void
    {
        Http::fake([
            'indodax.com/*' => Http::response([
                ['tid' => '1', 'price' => '1519983000', 'amount' => '0.5', 'date' => '1750000000'],
                ['tid' => '2', 'price' => '1518500000', 'amount' => '0.4', 'date' => '1750000030'],
            ]),
        ]);

        $provider = new IndodaxMarketDataProvider;

        foreach (['BTC', 'ETH', 'SOL', 'SHIB'] as $symbol) {
            foreach (['1m', '5m', '1h'] as $timeframe) {
                $this->assertSame(
                    [],
                    $provider->getCandles($symbol, $timeframe, 100),
                    "Indodax must return no candles for {$symbol}/{$timeframe}; "
                    .'its trade endpoint ignores the pair argument and would leak BTC prices.'
                );
            }
        }
    }
}