<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tradable Market Symbols
    |--------------------------------------------------------------------------
    |
    | Every symbol here is quoted against USDT across Markets, Trade, and
    | Fast Trading. USDT itself is added separately by each MarketDataProvider
    | implementation as the static 1.00 settlement currency.
    |
    */
    'symbols' => [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'SOL' => 'Solana',
        'SHIB' => 'Shiba Inu',
        'XAU' => 'Gold',
    ],

    /*
    |--------------------------------------------------------------------------
    | Indodax Pairs (Direct USDT Markets)
    |--------------------------------------------------------------------------
    |
    | Symbols Indodax trades directly against USDT — keys match
    | /api/summaries' ticker keys (e.g. "btc_usdt"). Left empty on purpose:
    | Indodax's *_usdt pairs are thin (e.g. eth_usdt did ~$1.87 of volume in
    | 24h when this was checked) and can sit unchanged for minutes at a
    | time — see indodax_cross_pairs below for why IDR pairs are used
    | instead for every symbol currently configured.
    |
    */
    'indodax_pairs' => [
        //
    ],

    /*
    |--------------------------------------------------------------------------
    | Indodax Cross-Rate Pairs (IDR Markets)
    |--------------------------------------------------------------------------
    |
    | IndodaxMarketDataProvider derives each symbol's USDT price by dividing
    | its IDR price by the live usdt_idr rate below. IDR pairs are Indodax's
    | primary, most liquid markets (e.g. btc_idr's 24h volume was ~22x
    | btc_usdt's when checked), so prices here actually move on a 1-second
    | poll instead of sitting flat between infrequent *_usdt trades.
    |
    */
    'indodax_cross_pairs' => [
        'BTC' => 'btc_idr',
        'ETH' => 'eth_idr',
        'SOL' => 'sol_idr',
        'SHIB' => 'shib_idr',
    ],

    'indodax_usdt_idr_pair' => 'usdt_idr',

    /*
    |--------------------------------------------------------------------------
    | Binance Pairs (Direct USDT Markets — Primary Source)
    |--------------------------------------------------------------------------
    |
    | FailoverMarketDataProvider tries Binance first for these symbols
    | before falling back to Indodax's IDR cross-pairs above. Binance lists
    | all four directly against USDT, so unlike Indodax no IDR conversion is
    | needed. Binance is unreachable for any deployment whose outbound
    | traffic transits an Indonesian ISP (Kominfo's Trust+ Positif DNS
    | filter blocks api.binance.com nationwide) — in that case every symbol
    | here falls back to Indodax automatically, so this list only ever
    | improves price freshness, it's never a hard dependency.
    |
    */
    'binance_pairs' => [
        'BTC' => 'BTCUSDT',
        'ETH' => 'ETHUSDT',
        'SOL' => 'SOLUSDT',
        'SHIB' => 'SHIBUSDT',
        'XAU' => 'PAXGUSDT',
    ],

    /*
    |--------------------------------------------------------------------------
    | Price Source Order
    |--------------------------------------------------------------------------
    |
    | Sources tried in order for each symbol. Indodax is always added last
    | (it also covers XAU via CoinGecko). Sources turned off in
    | config/services.php (BINANCE_ENABLED / COINBASE_ENABLED) are skipped.
    |
    */
    'price_sources' => array_values(array_filter(array_map('trim', explode(
        ',',
        strtolower((string) env('MARKET_PRICE_SOURCES', 'coinbase,binance,indodax'))
    )))),

    /*
    |--------------------------------------------------------------------------
    | Coinbase Products (Backup Source)
    |--------------------------------------------------------------------------
    |
    | Symbol => Coinbase Exchange product ids, tried in order. USDT pairs come
    | first. The USD pair is only a fallback if the USDT product is missing or
    | not trading. NOTE: a *-USD price is in US dollars, not USDT. The two
    | usually differ by well under 0.1%, but they are not identical, and the
    | app treats every price as USDT.
    |
    | Symbols not listed here (e.g. XAU, which Coinbase does not trade) get no
    | Coinbase price. They are never filled with another asset's price.
    |
    */
    // Primary server price source since MARKET_PRICE_SOURCES defaults to
    // coinbase,binance,indodax. USDT products are listed first; the -USD
    // product is used only if the USDT one is missing or not trading, and a
    // USD price is NOT a USDT price (normally < 0.1% apart, more if USDT
    // drifts from $1). Binance (BTCUSDT etc.) prices any symbol Coinbase
    // cannot, and XAU, which Coinbase does not list, stays on Indodax/CoinGecko.
    'coinbase_products' => [
        'BTC' => ['BTC-USDT', 'BTC-USD'],
        'ETH' => ['ETH-USDT', 'ETH-USD'],
        'SOL' => ['SOL-USDT', 'SOL-USD'],
        'SHIB' => ['SHIB-USDT', 'SHIB-USD'],
    ],

    // Cached Coinbase quotes live this long. Refreshed every second by the
    // scheduler while Binance is down, so this only bounds staleness.
    'coinbase_cache_ttl' => env('MARKET_COINBASE_CACHE_TTL', 5),

    /*
    | Symbol => Coinbase product for the BROWSER's live WebSocket ticker
    | (resources/js/live-prices.js). Override with MARKET_COINBASE_WS_PRODUCTS,
    | e.g. "BTC:BTC-USD,ETH:ETH-USD". A symbol missing here (XAU) gets no
    | WebSocket and keeps using the server quote poll. NOTE: *-USD is US
    | dollars, not USDT, and is not necessarily the source the server settles
    | on (see price_sources).
    */
    'coinbase_ws_products' => collect(explode(',', (string) env('MARKET_COINBASE_WS_PRODUCTS', 'BTC:BTC-USD,ETH:ETH-USD,SOL:SOL-USD,SHIB:SHIB-USD')))
        ->map(fn ($pair) => array_map('trim', explode(':', $pair, 2)))
        ->filter(fn ($pair) => count($pair) === 2 && $pair[0] !== '' && $pair[1] !== '')
        ->mapWithKeys(fn ($pair) => [strtoupper($pair[0]) => strtoupper($pair[1])])
        ->all(),

    /*
    |--------------------------------------------------------------------------
    | CoinGecko Fallback (Symbols With No Indodax Market)
    |--------------------------------------------------------------------------
    |
    | XAU (gold) has no Indodax market at all — Indodax only lists crypto
    | pairs, and no gold-tracking token (e.g. PAX Gold) is listed there.
    | IndodaxMarketDataProvider fetches these symbols from CoinGecko's public
    | API instead, purely as a supplement for the symbols Indodax can't cover.
    |
    */
    'coingecko_ids' => [
        'XAU' => 'pax-gold',
    ],

    /*
    |--------------------------------------------------------------------------
    | Live Price Cache TTLs (seconds)
    |--------------------------------------------------------------------------
    |
    | Binance, Indodax (BTC/ETH/SOL/SHIB), and CoinGecko (XAU) are cached
    | independently, on purpose, with different TTLs — Binance and Indodax
    | have no documented rate limit trouble at a 1-second refresh, but
    | CoinGecko's free/keyless tier does — it starts returning HTTP 429
    | within seconds under that pace.
    |
    | These are now *fallback* TTLs, not the refresh cadence. Prices are
    | refreshed ahead of time by app:refresh-market-prices (see
    | routes/console.php), so a cache entry is normally replaced roughly
    | every second no matter what this says. Raising this therefore costs no
    | freshness while the scheduler is running — it only governs how stale
    | prices get if the scheduler is *not* running, which is why it sits
    | comfortably above the poll interval instead of matching it. Matching
    | them was actively harmful: with both at 1s, the poll always arrived
    | just after the entry expired, so every single poll paid a fresh ~0.6s
    | upstream round trip and saturated the single-threaded dev server.
    |
    | CoinGecko is kept on a longer TTL regardless, to stay under its
    | keyless rate limit.
    |
    */
    'cache_ttl' => env('MARKET_CACHE_TTL', 5),

    // Aligned with the 5s fallback poll cadence in
    // components/market-ticker.blade.php: with the single-process dev
    // server, a 1s TTL meant almost every polled quotes request had to hit
    // Binance — and an external fetch that takes 1-3s blocks the worker,
    // queueing unrelated requests (like POST /chat) behind it and risking
    // the message being cancelled by a navigation. 5s means nearly every
    // quote response is served from cache (instant) and only ~1 in 5
    // refreshes touches Binance at all.
    'binance_cache_ttl' => env('MARKET_BINANCE_CACHE_TTL', 5),

    'coingecko_cache_ttl' => env('MARKET_COINGECKO_CACHE_TTL', 30),

    /*
     * Per-request timeout (seconds) for every upstream price fetch.
     *
     * Deliberately short. These are all public, keyless, ~200-byte-per-pair
     * JSON endpoints, so a healthy response lands in well under a second from
     * anywhere — anything slower is a dead connection, not a slow one. Failing
     * fast matters more than failing gracefully here: on PHP's single-process
     * dev server a request blocked on an upstream socket stalls every *other*
     * request too (the fast-trading open-position POST included), which is
     * what made the page feel frozen. Past this deadline the provider falls
     * into its stale-cache path instead.
     */
    'request_timeout' => env('MARKET_REQUEST_TIMEOUT', 2),

    /*
     * Timeout (seconds) for the Binance fetch specifically — kept shorter than
     * request_timeout because Binance is the *optional* source in the failover
     * chain, not a fallback.
     *
     * FailoverMarketDataProvider::refresh() awaits the primary before the
     * fallback, so every millisecond Binance spends timing out is a millisecond
     * Indodax does not get. Under Kominfo's DNS filter the host is blackholed
     * (connections hang rather than being refused), so the request burns its
     * entire timeout before the circuit breaker can skip it. A healthy
     * Binance ticker response is ~200-400ms, so 1.5s still leaves ample
     * headroom while capping the penalty for a blocked network at 1.5s per
     * circuit window instead of 2s.
     */
    'binance_timeout' => env('MARKET_BINANCE_TIMEOUT', 1.5),

    /*
     * Candle (klines) fetches have their own budget, separate from the quote
     * timeout above. binance_timeout is tuned for the failover chain, where a
     * slow Binance only delays the Indodax fallback; candles have no fallback
     * source, and measured from this network data-api.binance.vision answers a
     * cold klines request in 0.6-1.8s — a 1.5s cap failed often enough to
     * leave the chart empty. Candles are loaded over AJAX, so a few seconds
     * here never holds up the page render.
     *
     * binance_candle_attempts bounds the total requests across all hosts in
     * services.binance.base_urls (BINANCE_BASE_URLS); with one healthy host
     * the spare attempt is a retry on it.
     */
    /*
     * Request-path protection (see App\Services\MarketData\UpstreamGuard).
     *
     * lock_wait_seconds: how long a request waits for another request that
     * is already fetching the same expired key, instead of fetching too.
     *
     * warm_panels / warm_symbols: app:warm-market-panels (every 2s) refreshes
     * the order book and 1m candles for these symbols so the Fast Trading
     * panels are cache hits. Default: the first Binance pair (the chart's
     * initial symbol). Comma-separated in MARKET_WARM_SYMBOLS.
     *
     * order_book_cache_ttl: freshness of a cached depth snapshot. Slightly
     * above the 2s warm cadence so a scheduled refresh replaces it before it
     * expires; the data shown is still at most ~2s old.
     */
    'lock_wait_seconds' => env('MARKET_LOCK_WAIT_SECONDS', 4),
    'warm_panels' => env('MARKET_WARM_PANELS', true),
    'warm_symbols' => array_values(array_filter(array_map('trim', explode(',', (string) env('MARKET_WARM_SYMBOLS', 'BTC'))))),
    'order_book_cache_ttl' => env('MARKET_ORDER_BOOK_CACHE_TTL', 3),

    'binance_candle_timeout' => env('MARKET_BINANCE_CANDLE_TIMEOUT', 3),
    'binance_candle_attempts' => env('MARKET_BINANCE_CANDLE_ATTEMPTS', 2),

    // Fresh-cache seconds per Binance interval. Only valid, non-empty series
    // are cached; a separate 6-hour "last known good" copy covers outages.
    'binance_candle_cache_ttl' => [
        '1m' => env('MARKET_BINANCE_CANDLE_TTL_1M', 15),
        '5m' => 30,
        '15m' => 60,
        '1h' => 120,
        '4h' => 300,
        '1d' => 300,
        '1w' => 600,
        '1M' => 600,
    ],

    /*
     |----------------------------------------------------------------------
     | Smoothed Live Display
     |----------------------------------------------------------------------
     |
     | Indodax's BTC/IDR market is thin: measured over 60s windows it prints
     | anywhere from one trade per minute to one per six seconds, so a chart
     | fed by raw ticks legitimately sits still most of the time. The liquid
     | alternative (Binance BTC/USDT) is blocked by Kominfo's DNS filter for
     | Indonesian ISPs.
     |
     | When enabled, the browser renders the price as
     |
     |     real_price x (1 + amplitude x sin(t))
     |
     | eased toward that target, so the chart keeps moving on every 100ms
     | animation frame while remaining anchored to the real price — the
     | deviation is bounded by smooth_amplitude_pct and decays back to the
     | real value as soon as the wave passes through zero.
     |
     | IMPORTANT: this is a *presentation* layer only. Nothing is submitted
     | from it — the trade form posts just pair/side/duration/amount and the
     | server re-reads the real price itself — and the UI labels it as
     | indicative whenever it is on. Because balances are withdrawable real
     | IDR, presenting this as an exchange quote would be misleading, so the
     | label is not optional garnish; keep the two in sync.
     |
     | Default is FALSE: with real withdrawable balances the honest default is
     | the real quote, even when the chart consequently sits still between
     | trades. Opt in only for a clearly-labelled practice/demo environment.
     */
    'smooth_live_ticks' => env('MARKET_SMOOTH_LIVE_TICKS', false),
    'smooth_amplitude_pct' => env('MARKET_SMOOTH_AMPLITUDE_PCT', 0.0005),
    'smooth_period_ms' => env('MARKET_SMOOTH_PERIOD_MS', 6000),

    /*
     | Show the "indikatif" badge on the chart while smoothing is on.
     |
     | Kept as its own switch rather than hard-coded because the badge is an
     | honesty control, not decoration: it tells the user the moving line is
     | interpolated and not an exchange quote. Turning it off while leaving
     | smoothing on presents interpolated motion as a real feed, so treat the
     | two settings as a pair — set both, or neither.
     */
    'smooth_show_badge' => env('MARKET_SMOOTH_SHOW_BADGE', true),

    /*
     * How often the browser re-polls live quotes, in milliseconds.
     *
     * Independent of cache_ttl on purpose. Prices are refreshed by the
     * scheduler (app:refresh-market-prices) rather than by whoever happens
     * to ask, so this should track how *fresh* the data is — roughly the
     * scheduler's cadence — and not how long a cache entry may live. Tying
     * the two together (they were briefly both 1s) meant every poll landed
     * just after the entry expired, so no poll was ever served from cache.
     *
     * Sub-second movement, where the upstream allows it, still arrives over
     * the shared Coinbase WebSocket via window.startLivePrices(); this is the
     * fallback path and is deliberately not pushed below 1s, since each poll
     * is a full request that queues behind others on the dev server.
     */
    'client_poll_interval_ms' => env('MARKET_CLIENT_POLL_MS', 1000),

    /*
     * Master switch for browser-side price WebSockets (Coinbase ticker in
     * resources/js/live-prices.js and the Indodax tick socket in app.js).
     * Off by default: on networks that block them they only fill the console
     * with errors. When false no WebSocket is opened at all and every page
     * runs on the server quote poll above. Passed to JS via
     * <meta name="market-ws-enabled"> in layouts.users / layouts.admin.
     */
    'ws_enabled' => (bool) env('MARKET_WS_ENABLED', false),
];
