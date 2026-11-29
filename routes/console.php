<?php

use App\Listeners\CheckApplicationHealth;
use App\Models\PortfolioSnapshot;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fast trades are also settled lazily on page load (see FastTradeController),
// so this is a backstop for positions no one has viewed since expiring. The
// exit price is read when settlement runs, so a once-a-minute backstop let it
// drift up to ~60s past expires_at; every 5s keeps that gap small.
Schedule::command('app:settle-fast-trades')
    ->everyFiveSeconds()
    ->withoutOverlapping(2);

// Pull the live price refresh off the request path — see the command for why
// this has to run on its own process rather than inside a browser poll.
// everySecond() requires `php artisan schedule:work` (cron can't express
// sub-minute intervals), so this is the one schedule entry that genuinely
// needs the long-running worker rather than a crontab line. withoutOverlapping
// keeps a second worker/cron firing from stacking refreshes on top of each
// other; the 2-minute expiry is just crash insurance, since a refresh that
// completes takes well under a second.
Schedule::command('app:refresh-market-prices')
    ->everySecond()
    ->withoutOverlapping(2);

// Order book + default candles for the Fast Trading panels, so their polls
// are cache hits rather than upstream round trips on a user request.
Schedule::command('app:warm-market-panels')
    ->everyTwoSeconds()
    ->withoutOverlapping(2);

// History for the wallet's "Grafik Nilai Portfolio" candles. Reads prices from
// the cache warmed by app:refresh-market-prices above.
Schedule::command('app:snapshot-portfolios')
    ->everyMinute()
    ->withoutOverlapping(5);

// Retention for those snapshots (portfolio.retention_days, default 30).
Schedule::command('model:prune', ['--model' => [PortfolioSnapshot::class]])
    ->daily();

// Proof of life for GET /up (see CheckApplicationHealth): if cron stops, the
// heartbeat goes stale and the uptime monitor raises an alert.
Schedule::call(fn () => Cache::put(CheckApplicationHealth::HEARTBEAT_KEY, now()->toIso8601String(), now()->addHour()))
    ->name('health:scheduler-heartbeat')
    ->everyMinute();
