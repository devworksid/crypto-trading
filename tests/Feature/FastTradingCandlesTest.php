<?php

namespace Tests\Feature;

use App\Contracts\MarketDataProvider;
use App\Models\User;
use App\Services\MarketData\BinanceMarketDataProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * The /fast-trading chart's candle endpoint and the Binance klines path behind
 * it. Regression for "Data candle tidak tersedia" being shown while Binance was
 * in fact reachable (the 1.5s ping probe failed on slow cold handshakes and
 * getCandles() gave up before ever requesting klines).
 */
class FastTradingCandlesTest extends TestCase
{
    use RefreshDatabase;

    private const ROWS = [
        [1750000000000, '85000.10', '85600.00', '84800.00', '85500.50', '12.5', 1750000059999],
        [1750000060000, '85500.50', '85900.00', '85400.00', '85800.25', '9.75', 1750000119999],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'services.binance.enabled' => true,
            'services.binance.base_urls' => ['https://data-api.binance.vision', 'https://api.binance.com'],
            'market.binance_pairs' => ['BTC' => 'BTCUSDT', 'ETH' => 'ETHUSDT'],
            'market.binance_candle_attempts' => 2,
        ]);

        // Exercise the real Binance klines path, not the test-suite mock.
        $this->app->instance(MarketDataProvider::class, new BinanceMarketDataProvider);
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    public function test_candles_load_without_any_ping_probe(): void
    {
        Http::fake([
            '*/api/v3/ping' => fn () => throw new ConnectionException('ping timed out'),
            '*/api/v3/klines*' => Http::response(self::ROWS),
        ]);

        $this->actingAs($this->user())
            ->getJson('/fast-trading/candles/btc?tf=1m')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('symbol', 'BTC')
            ->assertJsonCount(2, 'candles');
    }

    public function test_month_and_minute_reach_binance_as_distinct_intervals(): void
    {
        $seen = [];
        Http::fake(['*/api/v3/klines*' => function (HttpRequest $request) use (&$seen) {
            $seen[] = $request->data()['interval'] ?? null;

            return Http::response(self::ROWS);
        }]);

        $user = $this->user();

        foreach (['1m', '5m', '15m', '1H', '4H', '1D', '1W', '1M'] as $tf) {
            $this->actingAs($user)->getJson('/fast-trading/candles/BTC?tf='.$tf)->assertOk();
        }

        $this->assertSame(['1m', '5m', '15m', '1h', '4h', '1d', '1w', '1M'], $seen);
    }

    public function test_switching_symbol_requests_that_symbols_pair(): void
    {
        $seen = [];
        Http::fake(['*/api/v3/klines*' => function (HttpRequest $request) use (&$seen) {
            $seen[] = $request->data()['symbol'] ?? null;

            return Http::response(self::ROWS);
        }]);

        $this->actingAs($this->user())->getJson('/fast-trading/candles/ETH?tf=1m')->assertOk();

        $this->assertSame(['ETHUSDT'], $seen);
    }

    public function test_unknown_timeframe_is_rejected_not_silently_replaced(): void
    {
        Http::fake();

        $this->actingAs($this->user())
            ->getJson('/fast-trading/candles/BTC?tf=3M')
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid_timeframe');

        Http::assertNothingSent();
    }

    public function test_asset_without_binance_pair_is_reported_as_unsupported(): void
    {
        Http::fake();

        $this->actingAs($this->user())
            ->getJson('/fast-trading/candles/XAU?tf=1m')
            ->assertOk()
            ->assertJsonPath('status', 'unsupported');

        Http::assertNothingSent();
    }

    public function test_falls_back_to_second_host_and_logs_the_failure(): void
    {
        Log::spy();

        Http::fake([
            'data-api.binance.vision/*' => Http::response('', 451),
            'api.binance.com/*' => Http::response(self::ROWS),
        ]);

        $this->actingAs($this->user())
            ->getJson('/fast-trading/candles/BTC?tf=1m')
            ->assertOk()
            ->assertJsonCount(2, 'candles');

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($msg, $ctx) => $msg === 'Binance klines fetch failed.'
                && $ctx['symbol'] === 'BTCUSDT'
                && $ctx['interval'] === '1m'
                && $ctx['status'] === 451)
            ->once();
    }

    public function test_failure_is_503_and_is_not_cached(): void
    {
        $fail = true;
        Http::fake(['*' => function () use (&$fail) {
            return $fail ? Http::response('', 503) : Http::response(self::ROWS);
        }]);

        $user = $this->user();

        $this->actingAs($user)
            ->getJson('/fast-trading/candles/BTC?tf=1m')
            ->assertStatus(503)
            ->assertJsonPath('status', 'unavailable');

        // "Coba lagi" right after recovery must hit upstream again, not a
        // cached empty result.
        $fail = false;

        $this->actingAs($user)
            ->getJson('/fast-trading/candles/BTC?tf=1m')
            ->assertOk()
            ->assertJsonCount(2, 'candles');
    }

    public function test_page_renders_without_calling_klines(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->actingAs($this->user())
            ->get('/fast-trading')
            ->assertOk()
            ->assertSee('fast-trading\/candles', false);

        Http::assertNotSent(fn (HttpRequest $r) => str_contains($r->url(), '/api/v3/klines'));
    }
}
