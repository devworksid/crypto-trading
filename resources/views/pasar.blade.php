@php
    // Standalone public market page — guests reach it from the landing page's
    // "Pasar" nav item / CTAs instead of being bounced into the authenticated
    // /market dashboard (role:user only). Real-time data here comes from the
    // same TradingView widgets already proven on the landing page (no auth,
    // no app-side polling), so nothing in app/Services or the market routes
    // needs to change for this page to work.
    if (auth()->check()) {
        $isAdmin = auth()->user()->role === 'admin';
        header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
        exit;
    }

    // "Konversi Aset" section below — same real quote service /trading
    // already uses for its guest-facing chart cards (app/Services/MarketData,
    // bound in AppServiceProvider), not a separate data source. Limited to
    // BTC/ETH/SOL: those are the only symbols this app's own
    // MarketDataProvider actually prices (config('market.symbols')) — BNB
    // and XRP have no backend quote here (see trading.blade.php's identical
    // note), so they're left out rather than showing a fabricated price.
    // Fetched once per page load, same freshness model /trading already
    // uses for guests (no client-side polling / no new public API route).
    $marketData = app(\App\Contracts\MarketDataProvider::class);
    $converterRateIdr = (float) config('currency.rates.IDR');
    $converterAssets = collect(['BTC', 'ETH', 'SOL'])
        ->map(fn ($symbol) => $marketData->getQuote($symbol))
        ->filter()
        ->map(fn ($quote) => [
            'symbol' => $quote['symbol'],
            'name' => $quote['name'],
            'price' => $quote['price'],
            'change_24h' => $quote['change_24h'],
        ])
        ->values();
    $converterUpdatedAt = now()->format('d M Y, H:i');
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php 
        $favicon = site_setting('favicon', site_setting('app_logo'));
        $faviconUrl = $favicon ? site_asset($favicon) . '?v=' . (@filemtime(storage_path('app/public/' . $favicon)) ?: '1') : null;
    @endphp
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <title>Pasar — {{ site_brand() }}</title>
    <meta name="description"
        content="Pantau harga, perubahan 24 jam, dan pergerakan pasar aset digital secara real-time.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Loaded without blocking first paint; display=swap shows the fallback font until it arrives. --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.guest-styles')
</head>

<body class="antialiased">

    @include('partials.guest-navbar')

    {{-- =========================================================
    PAGE HEADER — centered heading + breadcrumb, same hero-bg language
    as the landing page hero so /pasar reads as the same site.
    ========================================================== --}}
    <section class="hero-bg relative pt-32 pb-14 lg:pt-40 lg:pb-16">
        <div class="max-w-3xl mx-auto px-5 sm:px-8 text-center relative z-10">
            <nav aria-label="Breadcrumb"
                class="fade-up fade-up-1 mb-5 flex items-center justify-center gap-2 text-[13.5px] text-white/50">
                <a href="{{ route('landing') }}" class="hover:text-white transition-colors">Beranda</a>
                <svg class="w-3.5 h-3.5 text-white/30 shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="text-white/80 font-medium" aria-current="page">Pasar</span>
            </nav>

            <h1 class="fade-up fade-up-2 text-[34px] sm:text-[42px] lg:text-[48px] font-extrabold text-white tracking-tight mb-4">
                Pasar
            </h1>
            <p class="fade-up fade-up-3 text-[16px] sm:text-[17px] text-white/60 leading-relaxed">
                Pantau pergerakan aset digital secara real-time — harga, perubahan 24 jam, dan tren pasar dalam satu
                tampilan.
            </p>
        </div>
    </section>

    {{-- =========================================================
    MARKET TICKER (TradingView Ticker Tape widget) — identical widget
    to the one on the landing page, reused as-is.
    ========================================================== --}}
    <section class="bg-[var(--navy-950)] border-t border-white/5 py-0">
        <div class="tradingview-widget-container">
            <div class="tradingview-widget-container__widget"></div>
            <script type="text/javascript"
                src="https://s3.tradingview.com/external-embedding/embed-widget-ticker-tape.js" async>
                    {
                        "symbols": [{
                            "proName": "BINANCE:BTCUSDT",
                            "title": "BTC/USDT"
                        },
                        {
                            "proName": "BINANCE:ETHUSDT",
                            "title": "ETH/USDT"
                        },
                        {
                            "proName": "BINANCE:BNBUSDT",
                            "title": "BNB/USDT"
                        },
                        {
                            "proName": "BINANCE:XRPUSDT",
                            "title": "XRP/USDT"
                        },
                        {
                            "proName": "BINANCE:SOLUSDT",
                            "title": "SOL/USDT"
                        }
                        ],
                            "showSymbolLogo": true,
                                "isTransparent": false,
                                    "displayMode": "adaptive",
                                        "colorTheme": "dark",
                                            "locale": "id_ID"
                    }
                </script>
        </div>
    </section>

    {{-- =========================================================
    MARKET CONTENT — same TradingView Market Overview widget/config as
    the landing page's "Pasar Terpopuler" section (Aset, Harga,
    Perubahan 24 Jam, mini chart), full width as the page's main
    content. No section heading here — the page header above already
    carries the "Pasar" identity, so repeating it here would be a
    redundant title right under the ticker.
    ========================================================== --}}
    <section class="pt-10 pb-16 lg:pt-14 lg:pb-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            {{-- NOTE: not wrapped in <a> — the widget renders its own internal <a> (TradingView
            copyright link), and nesting <a> inside <a> is invalid HTML that breaks click
            behavior unpredictably. --}}
            <div class="tv-widget-container border border-white/10 h-[520px] sm:h-[580px] lg:h-[640px] xl:h-[680px]">
                <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                    <div class="tradingview-widget-container__widget" style="height:100%;width:100%">
                    </div>
                    <script type="text/javascript"
                        src="https://s3.tradingview.com/external-embedding/embed-widget-market-overview.js"
                        async>
                            {
                                "colorTheme": "dark",
                                    "dateRange": "1D",
                                        "showChart": true,
                                            "locale": "id_ID",
                                                "isTransparent": true,
                                                    "showSymbolLogo": true,
                                                        "showFloatingTooltip": true,
                                                            "width": "100%",
                                                                "height": "100%",
                                                                    "plotLineColorGrowing": "rgba(22, 163, 74, 1)",
                                                                        "plotLineColorFalling": "rgba(220, 38, 38, 1)",
                                                                            "gridLineColor": "rgba(255, 255, 255, 0.08)",
                                                                                "scaleFontColor": "rgba(255, 255, 255, 0.5)",
                                                                                    "belowLineFillColorGrowing": "rgba(22, 163, 74, 0.12)",
                                                                                        "belowLineFillColorFalling": "rgba(220, 38, 38, 0.12)",
                                                                                            "tabs": [{
                                                                                                "title": "Crypto",
                                                                                                "symbols": [{
                                                                                                    "s": "CRYPTOCAP:TOTAL",
                                                                                                    "d": "Total Market Cap"
                                                                                                },
                                                                                                {
                                                                                                    "s": "CRYPTOCAP:BTC.D",
                                                                                                    "d": "BTC Dominance"
                                                                                                },
                                                                                                {
                                                                                                    "s": "BINANCE:BTCUSDT",
                                                                                                    "d": "Bitcoin"
                                                                                                },
                                                                                                {
                                                                                                    "s": "BINANCE:ETHUSDT",
                                                                                                    "d": "Ethereum"
                                                                                                },
                                                                                                {
                                                                                                    "s": "BINANCE:BNBUSDT",
                                                                                                    "d": "BNB"
                                                                                                },
                                                                                                {
                                                                                                    "s": "BINANCE:XRPUSDT",
                                                                                                    "d": "XRP"
                                                                                                },
                                                                                                {
                                                                                                    "s": "BINANCE:SOLUSDT",
                                                                                                    "d": "Solana"
                                                                                                }
                                                                                                ]
                                                                                            }]
                            }
                        </script>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    VISUALISASI MARKET — same TradingView Symbol Overview widget/config
    as the landing page's "Analisis Market dengan Visualisasi yang
    Jelas" section, full width and large.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-950);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">VISUALISASI MARKET</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
                    Analisis Market dengan Visualisasi yang Jelas
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed">
                    Gunakan grafik harga real-time untuk melihat pergerakan market dengan lebih mudah.
                </p>
            </div>

            <div class="rounded-2xl overflow-hidden border border-white/10 w-full"
                style="background: var(--navy-900);">
                <div class="h-[380px] sm:h-[460px] lg:h-[560px] xl:h-[640px]">
                    <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                        <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                        <script type="text/javascript"
                            src="https://s3.tradingview.com/external-embedding/embed-widget-symbol-overview.js"
                            async>
                                {
                                    "symbols": [
                                        ["Bitcoin", "BINANCE:BTCUSDT|1D"],
                                        ["Ethereum", "BINANCE:ETHUSDT|1D"],
                                        ["BNB", "BINANCE:BNBUSDT|1D"],
                                        ["Solana", "BINANCE:SOLUSDT|1D"]
                                    ],
                                        "chartOnly": false,
                                            "width": "100%",
                                                "height": "100%",
                                                    "locale": "id_ID",
                                                        "colorTheme": "dark",
                                                            "autosize": true,
                                                                "showVolume": false,
                                                                    "showMA": false,
                                                                        "hideDateRanges": false,
                                                                            "hideMarketStatus": false,
                                                                                "hideSymbolLogo": false,
                                                                                    "scalePosition": "right",
                                                                                        "scaleMode": "Normal",
                                                                                            "chartType": "area",
                                                                                                "backgroundColor": "rgba(11, 17, 32, 1)",
                                                                                                    "lineWidth": 2,
                                                                                                        "lineType": 0,
                                                                                                            "dateRanges": ["1d|60", "1m|1D", "3m|1D", "12m|1W"]
                                }
                            </script>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    KONVERSI ASET — crypto→IDR converter, single-column card, using the
    real MarketDataProvider snapshot fetched above (BTC/ETH/SOL only — see
    the @php block's note on BNB/XRP). Pair mini-cards double as quick
    symbol pickers for the converter, so there's no separate/duplicate
    market-card component.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="max-w-3xl mx-auto px-5 sm:px-8">
            @include('partials.asset-converter-section')
        </div>
    </section>

    {{-- =========================================================
    CTA
    ========================================================== --}}
    <section class="relative py-20 lg:py-24 overflow-hidden"
        style="background: linear-gradient(135deg, var(--navy-950), var(--navy-800));">
        <div class="absolute inset-0 hero-grid opacity-40"></div>
        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 text-center">
            <h2 class="text-[28px] sm:text-[38px] font-extrabold text-white tracking-tight leading-tight mb-4">
                Siap Memulai Perjalanan <span class="gold-text">Trading</span> Anda?
            </h2>
            <p class="text-[16px] text-white/60 mb-9 max-w-lg mx-auto">
                Daftar sekarang dan lengkapi verifikasi akun untuk mulai trading.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    Mulai Sekarang
                </a>
                <a href="{{ route('login') }}"
                    class="text-[14.5px] font-semibold text-white/70 hover:text-white transition-colors">
                    Sudah memiliki akun? Masuk
                </a>
            </div>
        </div>
    </section>

    @include('partials.guest-footer')

</body>

</html>
