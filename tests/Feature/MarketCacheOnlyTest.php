<?php

namespace Tests\Feature;

use App\Contracts\MarketDataProvider;
use App\Models\User;
use App\Models\Wallet;
use App\Services\MarketData\BinanceMarketDataProvider;
use App\Services\MarketData\FailoverMarketDataProvider;
use App\Services\MarketData\IndodaxMarketDataProvider;
use App\Services\MarketData\UpstreamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Page renders must never wait on Binance / Indodax / CoinGecko, even with a
 * completely cold cache. Before UpstreamGuard, GET /fast-trading made 4
 * sequential upstream calls (~2.0-2.4s) on a cold cache.
 */
class MarketCacheOnlyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'services.binance.enabled' => true,
            'services.binance.base_urls' => ['https://data-api.binance.vision'],
            'market.binance_pairs' => ['BTC' => 'BTCUSDT'],
        ]);

        // The real provider chain, not the offline test mock.
        $this->app->bind(MarketDataProvider::class, fn ($app) => new FailoverMarketDataProvider(
            $app->make(BinanceMarketDataProvider::class),
            $app->make(IndodaxMarketDataProvider::class),
        ));
    }

    private function user(): User
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '10']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0.001']);

        return $user;
    }

    public function test_pages_render_on_a_cold_cache_without_any_upstream_call(): void
    {
        Http::fake();
        $user = $this->user();

        foreach (['/fast-trading', '/wallet', '/dashboard'] as $page) {
            $this->actingAs($user)->get($page)->assertOk();
        }

        Http::assertNothingSent();
    }

    public function test_json_polls_still_fill_a_cold_cache(): void
    {
        Http::fake([
            '*/api/v3/ping' => Http::response([]),
            '*/api/v3/ticker/24hr*' => Http::response([
                ['symbol' => 'BTCUSDT', 'lastPrice' => '65000', 'priceChangePercent' => '1', 'highPrice' => '66000', 'lowPrice' => '64000', 'quoteVolume' => '1'],
            ]),
            '*' => Http::response([], 200),
        ]);

        $this->actingAs($this->user())->getJson('/market/quotes')->assertOk()
            ->assertJsonPath('quotes.0.symbol', 'BTC');

        // ...and the next page render is served from what that poll cached.
        Http::fake();
        $this->assertSame(65000.0, UpstreamGuard::cacheOnly(fn () => app(MarketDataProvider::class)->getPrice('BTC')));
    }

    public function test_cache_only_scope_never_falls_back_to_a_stale_snapshot(): void
    {
        Http::fake();
        Cache::put('market:indodax:quotes:stale', ['BTC' => ['symbol' => 'BTC', 'price' => 1.0]], 3600);

        // A stale price could otherwise reach settlement on page load.
        $this->assertNull(UpstreamGuard::cacheOnly(fn () => app(MarketDataProvider::class)->getPrice('BTC')));
        Http::assertNothingSent();
    }

    public function test_failed_fetch_is_not_cached_as_valid_data(): void
    {
        $calls = 0;
        $value = UpstreamGuard::remember('test:key', 60, function () use (&$calls) {
            $calls++;

            return [];
        }, fn ($v) => $v !== []);

        $this->assertSame([], $value);
        $this->assertNull(Cache::get('test:key'));

        UpstreamGuard::remember('test:key', 60, function () use (&$calls) {
            $calls++;

            return ['ok'];
        }, fn ($v) => $v !== []);

        $this->assertSame(2, $calls);
        $this->assertSame(['ok'], Cache::get('test:key'));
    }
}
