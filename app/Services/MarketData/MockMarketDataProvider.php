<?php

namespace App\Services\MarketData;

use App\Contracts\MarketDataProvider;

/**
 * Static/fake prices for the test suite (and any environment without
 * network access). AppServiceProvider binds MarketDataProvider to
 * IndodaxMarketDataProvider everywhere except 'testing' — nothing outside
 * this class needs to change either way.
 *
 * This is now the ONLY place left in the codebase that invents prices and
 * candles (see getCandles()). That is deliberate and acceptable here precisely
 * because the binding is gated on environment('testing'): production quotes
 * are real or absent, never fabricated. Do not relax that gate — a withdrawn
 * real IDR balance must never be settled against an invented price.
 */
class MockMarketDataProvider implements MarketDataProvider
{
    /**
     * @var array<string, int>
     */
    private const TIMEFRAME_SECONDS = [
        '1m' => 60,
        '5m' => 300,
        '15m' => 900,
        '1h' => 3600,
        '4h' => 14400,
        '1d' => 86400,
    ];

    /**
     * @var array<string, array{price: float, change_24h: float, high_24h: float, low_24h: float, volume_24h: float}>
     */
    private array $quotes = [
        'BTC' => ['price' => 65000.00, 'change_24h' => 2.35, 'high_24h' => 65800.00, 'low_24h' => 63200.00, 'volume_24h' => 28_500_000_000],
        'ETH' => ['price' => 3200.00, 'change_24h' => -1.12, 'high_24h' => 3260.00, 'low_24h' => 3150.00, 'volume_24h' => 14_200_000_000],
        'SOL' => ['price' => 145.50, 'change_24h' => 5.02, 'high_24h' => 148.90, 'low_24h' => 137.10, 'volume_24h' => 2_100_000_000],
        'SHIB' => ['price' => 0.0000185, 'change_24h' => 3.14, 'high_24h' => 0.0000192, 'low_24h' => 0.0000178, 'volume_24h' => 420_000_000],
        'XAU' => ['price' => 2400.00, 'change_24h' => 0.32, 'high_24h' => 2412.00, 'low_24h' => 2388.00, 'volume_24h' => 0],
        'USDT' => ['price' => 1.00, 'change_24h' => 0.00, 'high_24h' => 1.00, 'low_24h' => 1.00, 'volume_24h' => 0],
    ];

    /**
     * @var array<string, string>
     */
    private const COIN_NAMES = [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'SOL' => 'Solana',
        'SHIB' => 'Shiba Inu',
        'XAU' => 'Gold',
        'USDT' => 'Tether',
    ];

    /**
     * Combined amplitude of the sine waves in livePriceMultiplier(), used to
     * derive a plausible 24h high/low envelope around the base price.
     */
    private const MAX_DRIFT_AMPLITUDE = 0.073;

    public function getPrice(string $symbol): ?float
    {
        return $this->getQuote($symbol)['price'] ?? null;
    }

    public function getQuote(string $symbol): ?array
    {
        $symbol = strtoupper($symbol);
        $quote = $this->quotes[$symbol] ?? null;

        if (! $quote) {
            return null;
        }

        $multiplier = $this->livePriceMultiplier($symbol);

        return [
            'symbol' => $symbol,
            'name' => self::COIN_NAMES[$symbol] ?? $symbol,
            'price' => round($quote['price'] * $multiplier, 8),
            'change_24h' => round((($multiplier - 1) * 100) + $quote['change_24h'], 2),
            'high_24h' => round($quote['price'] * (1 + self::MAX_DRIFT_AMPLITUDE), 8),
            'low_24h' => round($quote['price'] * (1 - self::MAX_DRIFT_AMPLITUDE), 8),
            'volume_24h' => $quote['volume_24h'],
        ];
    }

    /**
     * Makes the mock price actually move over time — four overlapping sine
     * waves (different periods/phases per symbol) instead of a fixed number.
     * Purely a function of wall-clock time, so every process/user sees the
     * same price at the same instant without any shared state, and Fast
     * Trading positions genuinely resolve win/lose instead of always
     * landing exactly on the entry price (draw). Disabled under the
     * 'testing' environment so the test suite stays deterministic.
     *
     * Every wave's period is kept longer than the shortest Fast Trading
     * duration (config('fast_trading.durations')) on purpose: if the
     * fastest wave could complete a full up-down cycle *within* a single
     * position's lifetime, a user could watch the price rise for a few
     * seconds and still lose — the direction they saw was just local noise
     * from a wave that reverses faster than their position resolves. With
     * periods longer than the position duration, the direction visible at
     * open time is far more likely to still hold by settlement.
     */
    private function livePriceMultiplier(string $symbol): float
    {
        if (app()->environment('testing')) {
            return 1.0;
        }

        $phase = (crc32($symbol) % 1000) / 1000 * 2 * M_PI;
        $t = microtime(true);

        $wave1 = sin(($t / 150) + $phase) * 0.003;      // ~2.5min cycle,  ±0.3% — short-term "mood"
        $wave2 = sin(($t / 1800) + $phase * 1.5) * 0.010;   // ~30min cycle,   ±1.0%
        $wave3 = sin(($t / 21600) + $phase * 0.5) * 0.020;  // ~6h cycle,      ±2.0%
        $wave4 = sin(($t / 604800) + $phase * 0.8) * 0.040; // ~1 week cycle, ±4.0% — gives day/week positions real drift

        return 1 + $wave1 + $wave2 + $wave3 + $wave4;
    }

    public function listSymbols(): array
    {
        return array_keys($this->quotes);
    }

    /**
     * Nothing to do — prices here are computed from wall-clock time on every
     * read, so there is no cache to invalidate and a "refresh" is a no-op by
     * construction.
     */
    public function refresh(): void
    {
        //
    }

    public function getCandles(string $symbol, string $timeframe, int $limit = 100): array
    {
        $symbol = strtoupper($symbol);
        $quote = $this->quotes[$symbol] ?? null;

        if (! $quote) {
            return [];
        }

        $timeframe = strtolower($timeframe);
        $intervalSeconds = self::TIMEFRAME_SECONDS[$timeframe] ?? self::TIMEFRAME_SECONDS['1h'];

        $now = time();
        $now -= $now % $intervalSeconds;

        // Reseeded once per hour so the chart looks alive across page loads
        // without needing to persist generated candles anywhere.
        $hourBucket = $now - ($now % 3600);
        mt_srand(crc32($symbol.$timeframe.$hourBucket));

        $price = $quote['price'] * 0.97;
        $candles = [];

        for ($i = $limit - 1; $i >= 0; $i--) {
            $time = $now - ($i * $intervalSeconds);
            $volatility = max($price * 0.008, 0.00000001);

            $open = $price;
            $close = max($open + (mt_rand(-1000, 1000) / 1000) * $volatility, $price * 0.1);
            $high = max($open, $close) + (mt_rand(0, 400) / 1000) * $volatility;
            $low = max(min($open, $close) - (mt_rand(0, 400) / 1000) * $volatility, 0.00000001);

            $candles[] = [
                'time' => $time,
                'open' => round($open, 8),
                'high' => round($high, 8),
                'low' => round($low, 8),
                'close' => round($close, 8),
                'volume' => round(mt_rand(1000, 100000) / 100, 2),
            ];

            $price = $close;
        }

        mt_srand();

        return $candles;
    }
}
