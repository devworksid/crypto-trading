<?php

namespace App\Providers;

use App\Contracts\MarketDataProvider;
use App\Listeners\CheckApplicationHealth;
use App\Services\MarketData\BinanceMarketDataProvider;
use App\Services\MarketData\CoinbaseMarketDataProvider;
use App\Services\MarketData\FailoverMarketDataProvider;
use App\Services\MarketData\IndodaxMarketDataProvider;
use App\Services\MarketData\MockMarketDataProvider;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Binance (primary) + Indodax (automatic fallback) + CoinGecko
        // (XAU, via IndodaxMarketDataProvider) — all public, no key needed —
        // are used everywhere except the 'testing' environment (kept on the
        // deterministic mock provider so the test suite stays offline and
        // fast). Binance is used first for its deeper liquidity, but
        // api.binance.com is blocked nationwide for Indonesian ISPs by
        // Kominfo's Trust+ Positif DNS filter, so FailoverMarketDataProvider
        // falls back to Indodax per-symbol whenever Binance can't price
        // something — see that class for the full rationale.
        // TradingService/PortfolioService only depend on the interface, so
        // this switch is transparent to the rest of the app.
        $this->app->bind(MarketDataProvider::class, function ($app) {
            if ($app->environment('testing')) {
                return $app->make(MockMarketDataProvider::class);
            }

            // Order comes from market.price_sources (MARKET_PRICE_SOURCES).
            // Disabled sources are skipped, and Indodax is always kept as the
            // last resort because it is the only one that also covers XAU.
            $available = [
                'binance' => fn () => config('services.binance.enabled') ? $app->make(BinanceMarketDataProvider::class) : null,
                'coinbase' => fn () => config('services.coinbase.enabled') ? $app->make(CoinbaseMarketDataProvider::class) : null,
                'indodax' => fn () => $app->make(IndodaxMarketDataProvider::class),
            ];

            $order = array_values(array_unique([...config('market.price_sources', []), 'indodax']));
            $sources = array_values(array_filter(array_map(
                fn ($name) => isset($available[$name]) ? $available[$name]() : null,
                $order,
            )));

            return count($sources) === 1 ? $sources[0] : new FailoverMarketDataProvider(...$sources);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(DiagnosingHealth::class, CheckApplicationHealth::class);
    }
}
