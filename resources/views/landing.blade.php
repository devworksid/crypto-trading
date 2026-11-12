@php
    // Guest sees the marketing landing page below. A user who is already
    // logged in and lands on '/' gets sent straight to their real
    // dashboard instead of seeing a duplicated/static preview here —
    // keeps this file the single entry point without inventing portfolio
    // numbers for a page guests (with no account) also render.
    if (auth()->check()) {
        $isAdmin = auth()->user()->role === 'admin';
        header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
        exit;
    }

    $landing = landing_settings();
    $brand = site_brand();
    $appName = site_setting('app_name', $brand);
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    @php $favicon = site_setting('favicon', site_setting('app_logo')); @endphp
    @if ($favicon)
        <link rel="icon" href="{{ site_asset($favicon) }}?v={{ @filemtime(storage_path('app/public/' . $favicon)) ?: '1' }}">
    @endif
    
    <title>{{ $appName }} — Trading Crypto Profesional</title>
    <meta name="description"
        content="{{ $landing['hero_description'] ?? 'Trading spot dan fast trading dengan visualisasi market real-time. Daftar, verifikasi akun, dan mulai trading.' }}">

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
    HERO
    ========================================================== --}}
    <section class="hero-bg relative pt-28 pb-20 lg:pt-40 lg:pb-28">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-14 lg:gap-10 items-center">

            {{-- LEFT: content --}}
            <div class="relative z-10">
                <div
                    class="fade-up fade-up-1 inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-white/12 bg-white/5 text-white/80 text-[13px] font-medium mb-6">
                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--green-600)]"></span>
                    {{ $landing['hero_badge'] ?? 'Market aktif 24/7' }}
                </div>

                <h1
                    class="text-[38px] leading-[1.12] sm:text-[46px] lg:text-[54px] font-extrabold text-white tracking-tight mb-5">
                    {{ $landing['hero_title_1'] ?? 'Trading Crypto,' }}<br>
                    <span class="gold-text">{{ $landing['hero_title_2'] ?? 'Dengan Kejelasan.' }}</span>
                </h1>

                <p class="text-[16px] sm:text-[17px] text-white/65 leading-relaxed max-w-md mb-9">
                    {{ $landing['hero_description'] ?? 'Kelola wallet, verifikasi akun, dan mulai trading spot maupun fast trading — semua dalam satu platform dengan visualisasi market langsung dari TradingView.' }}
                </p>

                <div class="fade-up fade-up-4 flex flex-col sm:flex-row gap-3.5">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                        style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                        {{ $landing['hero_primary_text'] ?? 'Mulai Trading' }}
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                    <a href="{{ route('pasar') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3.5 rounded-xl font-semibold text-[15px] text-white border border-white/18 hover:bg-white/5 transition-colors">
                        {{ $landing['hero_secondary_text'] ?? 'Jelajahi Pasar' }}
                    </a>
                </div>
            </div>

            {{-- RIGHT: trading visualization card (BTC/USDT + chart + Buy/Sell + 24h stats) --}}
            <div class="relative z-10 float-slow">
                <div class="chart-card overflow-hidden">

                    {{-- Price header + mini chart — TradingView Mini Symbol Overview (live price & % change) --}}
                    <div style="height: 260px;">
                        <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                            <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                            <script type="text/plain" data-tv-defer
                                data-src="https://s3.tradingview.com/external-embedding/embed-widget-mini-symbol-overview.js">
                                    {
                                        "symbol": "BINANCE:BTCUSDT",
                                            "width": "100%",
                                                "height": "100%",
                                                    "locale": "id_ID",
                                                        "dateRange": "1D",
                                                            "colorTheme": "dark",
                                                                "isTransparent": true,
                                                                    "autosize": true,
                                                                        "largeChartUrl": ""
                                    }
                                </script>
                        </div>
                    </div>

                    {{-- Buy / Sell — akun perlu login untuk eksekusi trading, jadi diarahkan ke register --}}
                    <div class="grid grid-cols-2 gap-3 px-4 sm:px-5 pb-4 sm:pb-5">
                        <a href="{{ route('register') }}"
                            class="flex items-center justify-center gap-2 py-3 rounded-xl font-bold text-[14.5px] text-white transition-transform hover:-translate-y-0.5"
                            style="background: var(--green-600);">
                            Beli BTC
                        </a>
                        <a href="{{ route('register') }}"
                            class="flex items-center justify-center gap-2 py-3 rounded-xl font-bold text-[14.5px] text-white transition-transform hover:-translate-y-0.5"
                            style="background: var(--red-600);">
                            Jual BTC
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    MARKET TICKER (TradingView Ticker Tape widget)
    ========================================================== --}}
    <section class="bg-[var(--navy-950)] border-t border-white/5 py-0">
        {{-- min-height reserves the tape's desktop height so the deferred load doesn't shift the page --}}
        <div class="tradingview-widget-container" style="min-height:60px">
            <div class="tradingview-widget-container__widget"></div>
            <script type="text/plain" data-tv-defer
                data-src="https://s3.tradingview.com/external-embedding/embed-widget-ticker-tape.js">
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
    MARKET REAL-TIME — TradingView Advanced Chart (candlestick + volume),
    same widget family already used in Hero; reused config, no new
    integration risk introduced.
    ========================================================== --}}
    <section class="py-20 lg:py-28" style="background: var(--navy-900);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-14 items-center">

                {{-- LEFT: content --}}
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--gold-500)] mb-3">{{ $landing['market_badge'] ?? 'MARKET REAL-TIME' }}</p>
                    <h2
                        class="text-[28px] sm:text-[34px] font-extrabold text-white tracking-tight leading-tight mb-5">
                        {{ $landing['market_title'] ?? 'Pantau Pergerakan Market Secara Real-Time' }}
                    </h2>
                    <p class="text-[16px] text-white/60 leading-relaxed max-w-md mb-8">
                        {{ $landing['market_description'] ?? 'Pantau pergerakan aset digital dengan visualisasi harga yang diperbarui secara real-time untuk membantu Anda memahami kondisi market sebelum mengambil keputusan trading.' }}
                    </p>
                    <a href="{{ route('pasar') }}"
                        class="inline-flex items-center justify-center gap-2 px-7 py-3 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                        style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                        {{ $landing['market_button'] ?? 'Lihat Market' }}
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                        </svg>
                    </a>
                </div>

                {{-- RIGHT: TradingView Advanced Chart — live candlestick + volume, BTCUSDT --}}
                <div class="tv-widget-container border border-white/10 h-[300px] sm:h-[360px] lg:h-[440px]">
                    <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                        <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                        <script type="text/plain" data-tv-lazy
                            data-src="https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js">
                                {
                                    "autosize": true,
                                        "symbol": "BINANCE:BTCUSDT",
                                            "interval": "60",
                                                "timezone": "Etc/UTC",
                                                    "theme": "dark",
                                                        "style": "1",
                                                            "locale": "id_ID",
                                                                "backgroundColor": "rgba(11, 17, 32, 1)",
                                                                    "gridColor": "rgba(255, 255, 255, 0.06)",
                                                                        "hide_side_toolbar": true,
                                                                            "hide_legend": false,
                                                                                "allow_symbol_change": false,
                                                                                    "studies": ["Volume@tv-basicstudies"],
                                                                                        "save_image": false,
                                                                                            "support_host": "https://www.tradingview.com"
                                }
                            </script>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    TOP MARKETS
    ========================================================== --}}
    <section class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-10">
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-2">PASAR</p>
                    <h2 class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight">
                        Pasar Terpopuler
                    </h2>
                </div>
                <a href="{{ route('pasar') }}"
                    class="inline-flex items-center gap-1.5 text-[14.5px] font-semibold text-[var(--blue-500)] hover:gap-2.5 transition-all">
                    Lihat Semua
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </a>
            </div>

            {{-- TradingView Market Overview widget — one solid, well-behaved widget instead of
            stacking several small ones. Total Market Cap & BTC Dominance are real TradingView
            index symbols (CRYPTOCAP:*), listed alongside the 5 main pairs — not hardcoded,
            and not a raw unfiltered screener that pulls in obscure/wrapped-token pairs.
            NOTE: not wrapped in <a> — the widget renders its own internal <a> (TradingView
                    copyright link), and nesting <a> inside <a> is invalid HTML that breaks click
                            behavior unpredictably. The "Lihat Semua" link above already covers navigation
                            to the /pasar page. --}}
                            <div class="tv-widget-container border border-white/10 h-[440px] sm:h-[500px] lg:h-[560px] xl:h-[600px]">
                                <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                                    <div class="tradingview-widget-container__widget" style="height:100%;width:100%">
                                    </div>
                                    <script type="text/plain" data-tv-lazy
                                        data-src="https://s3.tradingview.com/external-embedding/embed-widget-market-overview.js">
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
    MARKET PERFORMANCE — TradingView Tickers widget (one instance,
    multiple symbols), transparent/borderless so it reads as an
    editorial strip rather than another boxed table like Top Markets.
    ========================================================== --}}
    <section class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-950);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="text-center max-w-xl mx-auto mb-12">
                <h2 class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight">
                    Pergerakan Market Hari Ini
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed mt-3">
                    Pantau perubahan harga aset digital yang paling banyak diperhatikan trader.
                </p>
            </div>

            <div class="tradingview-widget-container">
                <div class="tradingview-widget-container__widget"></div>
                <script type="text/plain" data-tv-lazy
                    data-src="https://s3.tradingview.com/external-embedding/embed-widget-tickers.js">
                        {
                            "symbols": [{
                                "proName": "BINANCE:BTCUSDT",
                                "title": "Bitcoin"
                            },
                            {
                                "proName": "BINANCE:ETHUSDT",
                                "title": "Ethereum"
                            },
                            {
                                "proName": "BINANCE:BNBUSDT",
                                "title": "BNB"
                            },
                            {
                                "proName": "BINANCE:XRPUSDT",
                                "title": "XRP"
                            },
                            {
                                "proName": "BINANCE:SOLUSDT",
                                "title": "Solana"
                            }
                            ],
                                "colorTheme": "dark",
                                    "locale": "id_ID",
                                        "isTransparent": true,
                                            "width": "100%"
                        }
                    </script>
            </div>
        </div>
    </section>

    {{-- =========================================================
    PLATFORM FEATURES (editorial layout)
    ========================================================== --}}
    <section id="fitur" class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-800);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-[0.85fr_1.15fr] gap-14 lg:gap-16">

                {{-- Left: headline --}}
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">{{ $landing['features_badge'] ?? 'FITUR PLATFORM' }}</p>
                    <h2
                        class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight leading-tight mb-5">
                        {{ $landing['features_title'] ?? 'Semua yang dibutuhkan, dari satu tempat.' }}
                    </h2>
                    <p class="text-[16px] text-white/60 leading-relaxed max-w-sm">
                        {{ $landing['features_description'] ?? 'Dari verifikasi akun sampai eksekusi trading — dirancang agar setiap langkah terasa jelas dan terkendali.' }}
                    </p>
                </div>

                {{-- Right: feature list --}}
                <div class="divide-y divide-white/[0.08]">
                    @foreach (array_values($landing['features'] ?? []) as $index => $feature)
                        <div class="py-6 {{ $index === 0 ? 'first:pt-0' : '' }} flex items-start gap-5">
                            <span class="text-[13px] font-bold text-[var(--gold-500)] mt-1 w-10 shrink-0">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h3 class="text-[18px] font-bold text-white mb-1.5">{{ $feature['title'] ?? '' }}</h3>
                                <p class="text-[15px] text-white/50 leading-relaxed">{{ $feature['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    TRADING EXPERIENCE — visual reuses the same Mini Symbol Overview
    widget already proven in Hero (different symbol) instead of adding
    a new widget type, keeping total TradingView footprint down.
    ========================================================== --}}
    <section class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-900);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-2 gap-14 lg:gap-16 items-center">

                {{-- LEFT: visual — TradingView Mini Symbol Overview, ETHUSDT --}}
                <div class="rounded-2xl overflow-hidden border border-white/10"
                    style="background: var(--navy-950);">
                    <div class="h-[260px] sm:h-[300px] lg:h-[340px]">
                        <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                            <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                            <script type="text/plain" data-tv-lazy
                                data-src="https://s3.tradingview.com/external-embedding/embed-widget-mini-symbol-overview.js">
                                    {
                                        "symbol": "BINANCE:ETHUSDT",
                                            "width": "100%",
                                                "height": "100%",
                                                    "locale": "id_ID",
                                                        "dateRange": "1D",
                                                            "colorTheme": "dark",
                                                                "isTransparent": true,
                                                                    "autosize": true,
                                                                        "largeChartUrl": ""
                                    }
                                </script>
                        </div>
                    </div>
                </div>

                {{-- RIGHT: content --}}
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">PENGALAMAN TRADING
                    </p>
                    <h2
                        class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight leading-tight mb-4">
                        Trading Lebih Terarah
                    </h2>
                    <p class="text-[16px] text-white/60 leading-relaxed max-w-md mb-8">
                        Setiap langkah trading dirancang agar mudah dipahami — dari memantau market, membaca
                        pergerakan harga, hingga mengeksekusi transaksi.
                    </p>

                    <div class="divide-y divide-white/[0.08]">
                        <div class="py-5 first:pt-0 flex items-start gap-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--gold-500)] mt-2.5 shrink-0"></span>
                            <div>
                                <h3 class="text-[16px] font-bold text-white mb-1">Eksekusi Trading</h3>
                                <p class="text-[14.5px] text-white/50 leading-relaxed">Lakukan aktivitas trading
                                    melalui platform yang dirancang untuk pengalaman yang sederhana dan terarah.</p>
                            </div>
                        </div>
                        <div class="py-5 flex items-start gap-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--gold-500)] mt-2.5 shrink-0"></span>
                            <div>
                                <h3 class="text-[16px] font-bold text-white mb-1">Data Market Real-Time
                                </h3>
                                <p class="text-[14.5px] text-white/50 leading-relaxed">Pantau pergerakan harga
                                    melalui data market yang diperbarui secara real-time.</p>
                            </div>
                        </div>
                        <div class="py-5 last:pb-0 flex items-start gap-4">
                            <span class="w-1.5 h-1.5 rounded-full bg-[var(--gold-500)] mt-2.5 shrink-0"></span>
                            <div>
                                <h3 class="text-[16px] font-bold text-white mb-1">Visualisasi Market</h3>
                                <p class="text-[14.5px] text-white/50 leading-relaxed">Gunakan chart untuk memahami
                                    pergerakan harga sebelum mengambil keputusan.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    TRADING CHART SHOWCASE — TradingView Symbol Overview widget: one
    iframe, native symbol tabs (BTC/ETH/BNB/SOL) built into the widget
    itself, so switching is TradingView's own stable behaviour rather
    than custom JS re-initializing a chart on click.
    ========================================================== --}}
    <section class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">VISUALISASI MARKET</p>
                <h2
                    class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight leading-tight mb-4">
                    Analisis Market dengan Visualisasi yang Jelas
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed">
                    Gunakan grafik harga real-time untuk melihat pergerakan market dengan lebih mudah.
                </p>
            </div>

            <div class="rounded-2xl overflow-hidden border border-white/10 w-full"
                style="background: var(--navy-950);">
                <div class="h-[380px] sm:h-[460px] lg:h-[560px] xl:h-[640px]">
                    <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                        <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                        <script type="text/plain" data-tv-lazy
                            data-src="https://s3.tradingview.com/external-embedding/embed-widget-symbol-overview.js">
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
    HOW IT WORKS
    ========================================================== --}}
    <section id="cara-kerja" class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-950);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="text-center max-w-xl mx-auto mb-14">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">CARA KERJA</p>
                <h2 class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight">
                    Empat Langkah Memulai
                </h2>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-6">
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">01</div>
                    <h3 class="text-[17px] font-bold text-white mb-2">Daftar Akun</h3>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Buat akun dan lengkapi data yang diperlukan.
                    </p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">02</div>
                    <h3 class="text-[17px] font-bold text-white mb-2">Verifikasi KYC</h3>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Unggah dokumen identitas untuk verifikasi
                        akun.</p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">03</div>
                    <h3 class="text-[17px] font-bold text-white mb-2">Deposit Aset</h3>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Kirim aset ke wallet Anda melalui jaringan
                        pilihan.</p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">04</div>
                    <h3 class="text-[17px] font-bold text-white mb-2">Mulai Trading</h3>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Pilih Spot Trading atau Fast Trading sesuai
                        kebutuhan.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    KYC / SECURITY (trust)
    ========================================================== --}}
    <section class="py-20 lg:py-28 bg-[var(--navy-900)]">
        <div class="max-w-7xl mx-auto px-5 sm:px-8 grid lg:grid-cols-2 gap-12 items-center">
            <div>
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--gold-500)] mb-3">VERIFIKASI AKUN</p>
                <h2 class="text-[28px] sm:text-[34px] font-extrabold text-white tracking-tight leading-tight mb-5">
                    Verifikasi akun sebelum mulai trading.
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed max-w-md">
                    Setiap akun perlu melalui proses KYC yang diperiksa langsung oleh tim kami sebelum dapat mengakses
                    fitur trading dan penarikan.
                </p>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                    <h4 class="text-[15px] font-bold text-white mb-1.5">Identitas Terverifikasi</h4>
                    <p class="text-[13.5px] text-white/50 leading-relaxed">Dokumen diperiksa oleh tim sebelum akun
                        diaktifkan penuh.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                    <h4 class="text-[15px] font-bold text-white mb-1.5">Persetujuan Manual</h4>
                    <p class="text-[13.5px] text-white/50 leading-relaxed">Deposit dan penarikan dikonfirmasi sebelum
                        diproses.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    WHY TRADE WITH NEXORA — typography-based, reuses the exact
    numbered divide-y pattern from Platform Features for consistency
    (no icons, no cards, no shadows).
    ========================================================== --}}
    <section class="py-20 lg:py-28 border-t border-white/5" style="background: var(--navy-800);">
        <div class="max-w-7xl mx-auto px-5 sm:px-8">
            <div class="grid lg:grid-cols-[0.85fr_1.15fr] gap-14 lg:gap-16">

                {{-- Left: headline --}}
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">MENGAPA {{ mb_strtoupper($brand) }}</p>
                    <h2
                        class="text-[30px] sm:text-[36px] font-extrabold text-white tracking-tight leading-tight">
                        {{ $landing['why_title'] ?? 'Dirancang untuk Pengalaman Trading yang Lebih Baik' }}
                    </h2>
                </div>

                {{-- Right: reason list --}}
                <div class="divide-y divide-white/[0.08]">
                    @foreach (array_values($landing['why_items'] ?? []) as $index => $item)
                        <div class="py-6 {{ $index === 0 ? 'first:pt-0' : '' }} flex items-start gap-5">
                            <span class="text-[13px] font-bold text-[var(--gold-500)] mt-1 w-10 shrink-0">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h3 class="text-[18px] font-bold text-white mb-1.5">{{ $item['title'] ?? '' }}</h3>
                                <p class="text-[15px] text-white/50 leading-relaxed">{{ $item['description'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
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
                {{ $landing['cta_title_1'] ?? 'Siap Memulai Perjalanan' }} <span class="gold-text">{{ $landing['cta_title_highlight'] ?? 'Trading' }}</span> {{ $landing['cta_title_2'] ?? 'Anda?' }}
            </h2>
            <p class="text-[16px] text-white/60 mb-9 max-w-lg mx-auto">
                {{ $landing['cta_subtitle'] ?? 'Daftar sekarang dan lengkapi verifikasi akun untuk mulai trading.' }}
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    {{ $landing['cta_primary_text'] ?? 'Mulai Sekarang' }}
                </a>
                <a href="{{ route('login') }}"
                    class="text-[14.5px] font-semibold text-white/70 hover:text-white transition-colors">
                    Sudah memiliki akun? Masuk
                </a>
            </div>
        </div>
    </section>

    @include('partials.guest-footer')

    {{-- TradingView widgets are parked as text/plain: each one pulls hundreds of
    files, and loading all of them up front kept the mobile first paint around
    8-9 seconds. Above-the-fold ones (data-tv-defer) load right after the page
    has rendered; below-the-fold ones (data-tv-lazy) when scrolled near. --}}
    <script>
        (() => {
            const parked = document.querySelectorAll('script[data-tv-lazy]');
            const load = (el) => {
                const s = document.createElement('script');
                s.src = el.dataset.src;
                s.async = true;
                s.text = el.textContent;
                el.replaceWith(s);
            };
            const loadDeferred = () => document.querySelectorAll('script[data-tv-defer]').forEach(load);
            if (document.readyState === 'complete') loadDeferred();
            else window.addEventListener('load', loadDeferred, { once: true });
            if (!('IntersectionObserver' in window)) { parked.forEach(load); return; }
            const io = new IntersectionObserver((entries) => entries.forEach((e) => {
                if (!e.isIntersecting) return;
                io.unobserve(e.target);
                const el = e.target.querySelector('script[data-tv-lazy]');
                if (el) load(el);
            }), { rootMargin: '100px 0px' });
            parked.forEach((el) => io.observe(el.parentElement));
        })();
    </script>
</body>

</html>