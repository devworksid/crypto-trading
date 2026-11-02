# Crypto Trading Platform

## Tech Stack

- Laravel 12
- PHP 8.2
- MySQL
- Blade
- Tailwind CSS
- Alpine.js
- Vite

## Installation

Clone repository:

```
git clone https://github.com/kenanganbersama010-commits/crypto-trading.git
cd crypto-trading
```

Install PHP dependencies:

```
composer install
```

Install frontend dependencies:

```
npm install
```

Copy environment file:

```
copy .env.example .env
```

Generate application key:

```
php artisan key:generate
```

Configure database credentials in `.env`, then run migrations as needed:

```
php artisan migrate
```

Run frontend build (development):

```
npm run dev
```

Run Laravel:

```
php artisan serve
```

Run the scheduler (separate terminal — required):

```
php artisan schedule:work
```

`schedule:work` is not optional. Live prices are refreshed by a scheduled
command (`app:refresh-market-prices`) so that quote requests served to the
browser stay in the millisecond range instead of paying an upstream round
trip each — on PHP's single-process dev server that round trip blocks every
other request, including the one that opens a Fast Trading position. Without
the scheduler running, prices fall back to refreshing only every
`MARKET_CACHE_TTL` seconds (5 by default) instead of about once a second.

## Price Sources & the 0.1s Chart

Fast Trading quotes in USDT but resolves **real** market prices. Three layers,
each degrading independently:

| Layer | What it does | If it fails |
|---|---|---|
| Binance (`BINANCE_ENABLED`) | Real BTC/USDT, many ticks/second, real OHLC candles for every timeframe | Falls back to Indodax for price; chart becomes unavailable |
| Indodax WebSocket | Real trade pushed in <100ms | REST polling continues |
| Optional smoothing (`MARKET_SMOOTH_LIVE_TICKS`) | Interpolated display every 100ms between trades | **Off by default** — price is shown exactly as received |

### Enabling Binance from your host

Binance serves public market data on **several hostnames, and blocking is not
uniform across them.** Measured from an Indonesian network:

| Host | Result |
|---|---|
| `data-api.binance.vision` | **HTTP 200 in ~0.5s** |
| `api.binance.com` | timeout (10s) |
| `api1`–`api4.binance.com` | timeout (10s) |
| `api.binance.us` | timeout (10s) |

So the DNS filter that blocks the familiar `api.binance.com` does **not** cover
the `.vision` market-data host, which needs no API key and serves the identical
`/api/v3/klines` and `/api/v3/ticker` payloads.

`BinanceMarketDataProvider::resolveBaseUrl()` probes the hosts in order and
caches the first one that answers (5 minutes), so it works whether your network
allows `.vision` or the regular API host. Override the list if needed:

```
BINANCE_BASE_URLS=https://data-api.binance.vision,https://api.binance.com
```

Verify from your own server before deploying:

```
curl -s -o /dev/null -w "%{http_code}\n" --max-time 5 \
  https://data-api.binance.vision/api/v3/ping
```

`200` → leave `BINANCE_ENABLED=true`. `000` everywhere → set it to `false`;
the failover keeps prices live via Indodax, but there is then no chart.

Enabling it while it is unreachable is not catastrophic: the circuit breaker
opens for 5s after one failure, so the timeout is paid about once per 5s
window, not on every refresh.

### Candles: only Binance has a real history

Candles come **exclusively** from Binance's `/api/v3/klines`. Indodax cannot
supply them, and this is worth knowing precisely, because the obvious endpoint
looks like it works and quietly corrupts the chart:

| Endpoint | Result |
|---|---|
| `/api/trades?pair=eth_idr` | Returns **BTC/IDR** trades. The `pair` argument is ignored entirely — `1inch_idr` and `aave_idr` return the same 500 BTC rows. |
| `/api/<pair>/trades/` | Pair-aware, but answers `404` with the body `DEPRECATED`. |
| `/api/summaries`, `/api/ticker/<pair>` | Genuinely per-pair, but only a current quote and 24h stats — no time series. |
| `/api/candles`, `/api/ohlc`, `/api/chart` | `API method not found`. |

Aggregating the broken `/api/trades` response would have rendered the ETH and
SHIB charts with BTC prices that pass every sanity check — `high >= low`, close
inside range, and a close matching "the" live price. So it is not used.
`IndodaxMarketDataProvider::getCandles()` returns an empty array and the chart
shows **"Data candle tidak tersedia"** instead.

Consequences:

- Every offered timeframe (`1m` … `1M`) is real Binance data.
- There is **no `3M`**: Binance answers `{"code":-1120,"msg":"Invalid interval."}`
  for it, since its calendar intervals stop at `1M`.
- Watch the case in timeframe labels — Binance treats `1m` as one **minute** and
  `1M` as one **month**. Lowercasing them would quietly draw the month chart from
  a minute series, so the mapping is case-sensitive and `CandleProvenanceTest`
  asserts it.
- With `BINANCE_ENABLED=false`, prices stay live and real, but there is no chart.
- `CandleProvenanceTest` locks this down: Binance must map real klines, and
  Indodax must never return a candle for any symbol.

The only way to chart Indodax itself would be to accumulate its per-pair
WebSocket ticks in a long-running collector, which would start empty and grow
from the moment it is launched. Not implemented; revisit only if Binance stays
unreachable in production.

### About the "indikatif" badge

The badge and the sine-wave smoothing still exist as an opt-in display mode,
but both are **off by default**. With smoothing off, the number on screen is the
price exactly as received from the exchange — no interpolation, no wave.

For the record, when smoothing *is* enabled the browser renders
`real_price × (1 + amplitude × sin(t))`, eased toward that target, with a
deviation bounded by `MARKET_SMOOTH_AMPLITUDE_PCT` (±0.05% by default).

**Smoothing never affects settlement.** The trade form posts only
pair/side/duration/amount; the server re-reads the real price itself. Balances
are withdrawable IDR, which is why the badge exists at all — presenting
interpolated motion as an exchange quote would be misleading.

## Git Workflow

Before starting work:

```
git pull origin main
```

After finishing changes:

```
git status
git add .
git commit -m "description of changes"
git push origin main
```

For collaborative work, use feature branches to avoid overwriting each other's changes, e.g. `feature/admin-users`, `feature/deposit-approval`.

Do not commit credentials or secrets. `.env` is excluded via `.gitignore` — only `.env.example` (with placeholder values) is tracked.
