<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'indodax' => [
        // Public market-data WebSocket. Unlike the REST ticker, this pushes a
        // frame the instant a trade prints, so the price reaches the browser in
        // well under a second instead of after a REST round trip plus the
        // server-side cache TTL. That latency (not the tick rate) is what makes
        // Fast Trading feel responsive.
        //
        // The static token is the shared, unauthenticated "market data" token
        // published in Indodax's public docs — it grants read-only stream
        // access and is not a trading credential, so exposing it to the
        // browser is safe. Auth is a bare {"params":{"token":...},"id":1}
        // frame (NOT Centrifuge's "connect" wrapper, which this server
        // rejects with {"reason":"bad request"}).
        'ws_url' => env('INDODAX_WS_URL', 'wss://ws3.indodax.com/ws/'),
        'static_token' => env(
            'INDODAX_WS_TOKEN',
            'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJleHAiOjE5NDY2MTg0MTV9.UR1lBM6Eqh0yWz-PVirw1uPCxe60FdchR8eNVdsskeo',
        ),

        // Set INDODAX_WS_ENABLED=false to keep the browser on REST polling only
        // (still correct, just up to a cache TTL slower). Useful if ws3 is
        // blocked on the user's network — the REST path keeps working and this
        // only disables the low-latency add-on.
        'ws_enabled' => env('INDODAX_WS_ENABLED', true),
    ],

    'binance' => [
        /*
         * Binance serves its public market data on several hostnames, and
         * blocking is NOT uniform across them. Measured from this network:
         *
         *   data-api.binance.vision  HTTP 200 in ~0.5s   <- works
         *   api.binance.com          timeout (10s)
         *   api1..api4.binance.com   timeout (10s)
         *   api.binance.us           timeout (10s)
         *
         * So the DNS filter that blocks the familiar api.binance.com does not
         * cover the .vision market-data host, which needs no API key and serves
         * the identical /api/v3/klines and /api/v3/ticker payloads.
         *
         * These are tried in order and the first host that answers is cached
         * (BinanceMarketDataProvider::resolveBaseUrl), because which host works
         * depends on where the app is deployed — on some networks it is the
         * reverse. Hardcoding a single host would break elsewhere.
         *
         * Both entries are Binance-operated and public/no-auth.
         */
        'base_urls' => array_values(array_filter(array_map('trim', explode(
            ',',
            (string) env(
                'BINANCE_BASE_URLS',
                'https://data-api.binance.vision,https://api.binance.com'
            )
        )))),

        // Legacy single-host key, still honoured if base_urls is emptied.
        'base_url' => env('BINANCE_BASE_URL', 'https://data-api.binance.vision'),

        // Binance is the only source of REAL OHLC candles (Indodax has no
        // per-pair history at all), so leaving this off means no chart. It is
        // now on by default because the .vision host is reachable even from
        // networks that block api.binance.com; if every host below fails on
        // your deployment, set BINANCE_ENABLED=false and the chart will say so
        // rather than show invented prices.
        'enabled' => env('BINANCE_ENABLED', true),
    ],

    'indodax' => [
        // Public ticker/summaries endpoint needs no API key. Indodax is a
        // Bappebti-licensed Indonesian exchange, used as the automatic
        // fallback whenever Binance above is unreachable — see
        // FailoverMarketDataProvider.
        'base_url' => env('INDODAX_BASE_URL', 'https://indodax.com'),
    ],

    'coingecko' => [
        // Public /coins/markets endpoint needs no key for reasonable
        // traffic. Set COINGECKO_API_KEY to a free "Demo" key from
        // coingecko.com/api/pricing if you start hitting rate limits — it's
        // sent as the x-cg-demo-api-key header automatically.
        'base_url' => env('COINGECKO_BASE_URL', 'https://api.coingecko.com/api/v3'),
        'key' => env('COINGECKO_API_KEY'),
    ],

];
