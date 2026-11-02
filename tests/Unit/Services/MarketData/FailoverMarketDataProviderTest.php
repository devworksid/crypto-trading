<?php

namespace Tests\Unit\Services\MarketData;

use App\Services\MarketData\BinanceMarketDataProvider;
use App\Services\MarketData\FailoverMarketDataProvider;
use App\Services\MarketData\IndodaxMarketDataProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FailoverMarketDataProviderTest extends TestCase
{
    private function provider(): FailoverMarketDataProvider
    {
        return new FailoverMarketDataProvider(
            app(BinanceMarketDataProvider::class),
            app(IndodaxMarketDataProvider::class),
        );
    }

    public function test_prefers_binance_price_when_binance_is_reachable(): void
    {
        Http::fake([
            '*binance*/*' => Http::response([
                ['symbol' => 'BTCUSDT', 'lastPrice' => '70000.00', 'priceChangePercent' => '1.5', 'highPrice' => '71000', 'lowPrice' => '69000', 'quoteVolume' => '1000000'],
                ['symbol' => 'ETHUSDT', 'lastPrice' => '3500.00', 'priceChangePercent' => '1.0', 'highPrice' => '3600', 'lowPrice' => '3400', 'quoteVolume' => '500000'],
                ['symbol' => 'SOLUSDT', 'lastPrice' => '150.00', 'priceChangePercent' => '1.0', 'highPrice' => '155', 'lowPrice' => '145', 'quoteVolume' => '200000'],
                ['symbol' => 'SHIBUSDT', 'lastPrice' => '0.00002', 'priceChangePercent' => '1.0', 'highPrice' => '0.000021', 'lowPrice' => '0.000019', 'quoteVolume' => '100000'],
            ]),
            'indodax.com/*' => Http::response(['ticker' => []]),
        ]);

        $quote = $this->provider()->getQuote('BTC');

        $this->assertNotNull($quote);
        $this->assertSame(70000.0, $quote['price']);
    }

    public function test_falls_back_to_indodax_when_binance_is_unreachable(): void
    {
        // Indodax is fetched one pair at a time (see
        // IndodaxMarketDataProvider) rather than as a single /api/summaries
        // document, so each pair needs its own stub — a shared wildcard would
        // hand btc_idr's price to usdt_idr too and make the cross rate wrong
        // rather than absent. Most-specific patterns must precede the
        // catch-all, since Http::fake() resolves on first match.
        Http::fake([
            '*binance*/*' => Http::response('DNS filtered', 599),
            'indodax.com/api/ticker/btc_idr' => Http::response([
                'ticker' => ['last' => '1050000000', 'high' => '1060000000', 'low' => '1040000000', 'vol_idr' => '50000000000'],
            ]),
            'indodax.com/api/ticker/usdt_idr' => Http::response([
                'ticker' => ['last' => '15000'],
            ]),
            'indodax.com/*' => Http::response(['ticker' => []]),
        ]);

        $quote = $this->provider()->getQuote('BTC');

        $this->assertNotNull($quote);
        $this->assertSame(round(1050000000 / 15000, 8), $quote['price']);
    }

    public function test_one_dead_indodax_pair_does_not_hide_the_others(): void
    {
        Http::fake([
            '*binance*/*' => Http::response('DNS filtered', 599),
            'indodax.com/api/ticker/eth_idr' => Http::response('gateway timeout', 504),
            'indodax.com/api/ticker/btc_idr' => Http::response([
                'ticker' => ['last' => '1050000000', 'high' => '1060000000', 'low' => '1040000000', 'vol_idr' => '50000000000'],
            ]),
            'indodax.com/api/ticker/usdt_idr' => Http::response([
                'ticker' => ['last' => '15000'],
            ]),
            'indodax.com/*' => Http::response(['ticker' => []]),
        ]);

        $provider = $this->provider();

        // ETH's pair 504s, but that must not stop BTC being priced from the
        // pairs that did answer — a partial outage should degrade one symbol,
        // not blank the board.
        $this->assertNull($provider->getQuote('ETH'));
        $this->assertNotNull($provider->getQuote('BTC'));
    }

    public function test_xau_always_resolves_via_indodax_coingecko_path_regardless_of_binance(): void
    {
        Http::fake([
            '*binance*/*' => Http::response([
                ['symbol' => 'BTCUSDT', 'lastPrice' => '70000.00', 'priceChangePercent' => '1.5', 'highPrice' => '71000', 'lowPrice' => '69000', 'quoteVolume' => '1000000'],
            ]),
            'indodax.com/*' => Http::response(['ticker' => []]),
            'api.coingecko.com/*' => Http::response([
                ['id' => 'pax-gold', 'name' => 'PAX Gold', 'current_price' => 2450.5, 'price_change_percentage_24h' => 0.4, 'high_24h' => 2460, 'low_24h' => 2440, 'total_volume' => 12345],
            ]),
        ]);

        $quote = $this->provider()->getQuote('XAU');

        $this->assertNotNull($quote);
        $this->assertSame(2450.5, $quote['price']);
    }
}
