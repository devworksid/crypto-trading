@php
    // Public feature showcase — distinct from /pasar (market overview) and
    // /trading (trading-focused preview): this page explains platform
    // capabilities before a guest registers. Purely presentational, same
    // guest-page pattern as landing/pasar/trading (auth redirect, shared
    // navbar/footer/styles partials).
    if (auth()->check()) {
        $isAdmin = auth()->user()->role === 'admin';
        header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
        exit;
    }

    // Real quote service — same provider /pasar, /trading, and the topbar
    // ticker use, not a new data source. Five assets to match the "Pantau
    // Market Secara Real-Time" and "Multi-Asset" sections below; only
    // BTC/ETH/SOL have a backend quote (see config('market.symbols')) —
    // BNB/XRP fall back to the TradingView widget's own live legend,
    // exactly like /trading already does for the same two symbols.
    $marketData = app(\App\Contracts\MarketDataProvider::class);

    $featureAssets = [
        ['code' => 'BTC', 'pair' => 'BTC/USDT', 'name' => 'Bitcoin', 'tv' => 'BINANCE:BTCUSDT'],
        ['code' => 'ETH', 'pair' => 'ETH/USDT', 'name' => 'Ethereum', 'tv' => 'BINANCE:ETHUSDT'],
        ['code' => 'BNB', 'pair' => 'BNB/USDT', 'name' => 'BNB', 'tv' => 'BINANCE:BNBUSDT'],
        ['code' => 'SOL', 'pair' => 'SOL/USDT', 'name' => 'Solana', 'tv' => 'BINANCE:SOLUSDT'],
        ['code' => 'XRP', 'pair' => 'XRP/USDT', 'name' => 'XRP', 'tv' => 'BINANCE:XRPUSDT'],
    ];

    foreach ($featureAssets as $i => $asset) {
        $featureAssets[$i]['quote'] = $marketData->getQuote($asset['code']);
    }

    // Same converter data-prep as /pasar (partials.asset-converter-section
    // expects these three variables) — BTC/ETH/SOL only, the only symbols
    // with a real backend price to convert.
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

    $brand = site_brand();
    $appName = site_setting('app_name', $brand);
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
    <title>Fitur — {{ $appName }}</title>
    <meta name="description"
        content="Pantau pasar, analisis pergerakan harga, dan kelola aktivitas trading dalam satu platform {{ $brand }}.">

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
    PAGE HEADER — centered heading + breadcrumb, identical pattern to
    /pasar and /trading's page header (same hero-bg, container width,
    spacing, and typography) so /fitur reads as the same site instead
    of a separate marketing hero.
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
                <span class="text-white/80 font-medium" aria-current="page">Fitur</span>
            </nav>

            <h1 class="fade-up fade-up-2 text-[34px] sm:text-[42px] lg:text-[48px] font-extrabold text-white tracking-tight mb-4">
                Fitur
            </h1>
            <p class="fade-up fade-up-3 text-[16px] sm:text-[17px] text-white/60 leading-relaxed">
                Semua yang kamu butuhkan untuk memahami pasar dan melakukan trading dalam satu platform.
            </p>
        </div>
    </section>

    {{-- =========================================================
    FEATURE OVERVIEW — 12 capability tiles, uniform grid on purpose
    (the "at a glance" index of everything below) — hierarchy/variation
    comes from the sections that follow, not from this one.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-12 lg:mb-14">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">FEATURE OVERVIEW</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
                    Semua Tools untuk Analisis Pasar dan Trading
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed">
                    {{ $brand }} menyediakan rangkaian tools market analysis dan trading dalam satu platform terintegrasi.
                </p>
            </div>

            @php
                $overviewFeatures = [
                    ['icon' => 'trend-up', 'title' => 'Real-Time Market Data', 'desc' => 'Data harga dan perubahan market diperbarui secara real-time.'],
                    ['icon' => 'chart-bar', 'title' => 'Advanced Market Charts', 'desc' => 'Visualisasi pergerakan harga melalui grafik market.'],
                    ['icon' => 'trading', 'title' => 'Spot Trading', 'desc' => 'Trading aset digital secara langsung berdasarkan harga market.'],
                    ['icon' => 'trade', 'title' => 'Market Order', 'desc' => 'Order dieksekusi berdasarkan harga market yang tersedia.'],
                    ['icon' => 'clock', 'title' => 'Limit Order', 'desc' => 'Order dieksekusi ketika harga mencapai harga yang ditentukan.'],
                    ['icon' => 'transactions', 'title' => 'Order Book', 'desc' => 'Melihat antrean bid dan ask untuk memahami kondisi market.'],
                    ['icon' => 'chevrons-right', 'title' => 'Recent Trades', 'desc' => 'Melihat transaksi terbaru yang terjadi pada market.'],
                    ['icon' => 'coin', 'title' => 'Multi-Asset Market', 'desc' => 'Memantau berbagai aset seperti BTC, ETH, SOL, BNB, XRP dan aset lainnya.'],
                    ['icon' => 'deposits', 'title' => 'Asset Converter', 'desc' => 'Mengkonversi nilai aset digital ke Rupiah secara real-time.'],
                    ['icon' => 'markets', 'title' => 'Trading Pair', 'desc' => 'Memantau pasangan trading seperti BTC/USDT, ETH/USDT, SOL/USDT dan lainnya.'],
                    ['icon' => 'dashboard', 'title' => 'Market Overview', 'desc' => 'Menampilkan harga, perubahan 24 jam, harga tertinggi dan terendah.'],
                    ['icon' => null, 'title' => 'Responsive Trading Interface', 'desc' => 'Pengalaman trading yang tetap nyaman pada desktop, tablet dan mobile.'],
                ];
            @endphp

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($overviewFeatures as $feature)
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg text-[var(--gold-500)] mb-3"
                            style="background: rgba(212, 169, 76, 0.1);">
                            @if ($feature['icon'])
                                <x-icon :name="$feature['icon']" class="h-5 w-5" />
                            @else
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <rect x="3" y="4.5" width="13.5" height="9.75" rx="1.25" />
                                    <path stroke-linecap="round" d="M7.5 18h4.5M9.75 14.25V18" />
                                    <rect x="18" y="9" width="3.5" height="7.5" rx="1" />
                                </svg>
                            @endif
                        </span>
                        <h3 class="text-[15.5px] font-bold text-white mb-1.5">{{ $feature['title'] }}</h3>
                        <p class="text-[13.5px] text-white/50 leading-relaxed">{{ $feature['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =========================================================
    MARKET DATA — reuses the exact TradingView "Tickers" widget already
    used on /trading and the landing page (real live prices for all 5
    symbols, BNB/XRP included via TradingView's own feed — no new API).
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-900);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">MARKET DATA</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
                    Pantau Market Secara Real-Time
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed">
                    Ikuti pergerakan harga aset digital, perubahan 24 jam, dan kondisi market dalam satu tampilan.
                </p>
            </div>

            {{-- Big real numbers for the 3 symbols with a genuine backend
            quote — same MarketDataProvider snapshot as /pasar/ /trading,
            not a separate feed. --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-3">
                @foreach ($featureAssets as $asset)
                    @continue(! $asset['quote'])
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2.5">
                                <x-coin-logo :symbol="$asset['code']" size="h-8 w-8" />
                                <span class="text-[14.5px] font-bold text-white">{{ $asset['pair'] }}</span>
                            </div>
                            <span class="relative flex h-1.5 w-1.5 shrink-0" title="Live">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[var(--green-600)] opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[var(--green-600)]"></span>
                            </span>
                        </div>
                        <p class="font-mono text-[22px] font-bold text-white tabular-nums mb-1">
                            {{ number_format($asset['quote']['price'], 2) }}
                        </p>
                        <p class="font-mono text-[13.5px] font-semibold tabular-nums {{ $asset['quote']['change_24h'] >= 0 ? 'text-[var(--green-600)]' : 'text-[var(--red-600)]' }}">
                            {{ $asset['quote']['change_24h'] >= 0 ? '▲ +' : '▼ ' }}{{ number_format($asset['quote']['change_24h'], 2) }}%
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- All 5 symbols (incl. BNB/XRP) via TradingView's own live
            feed — same widget technique as /trading's Market Overview. --}}
            <div class="rounded-xl border border-white/10 bg-white/[0.03] px-4 sm:px-5 py-3">
                <div class="tradingview-widget-container">
                    <div class="tradingview-widget-container__widget"></div>
                    <script type="text/javascript"
                        src="https://s3.tradingview.com/external-embedding/embed-widget-tickers.js" async>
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
                                    "proName": "BINANCE:SOLUSDT",
                                    "title": "Solana"
                                },
                                {
                                    "proName": "BINANCE:XRPUSDT",
                                    "title": "XRP"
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
        </div>
    </section>

    {{-- =========================================================
    MARKET VISUALIZATION — left: feature copy, right: large chart
    preview. Reuses the exact TradingView Symbol Overview widget/config
    already used on /pasar's chart section (same component, not a
    duplicate implementation).
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="grid lg:grid-cols-[0.8fr_1.2fr] gap-12 lg:gap-16 items-center">
                <div>
                    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">MARKET VISUALIZATION</p>
                    <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
                        Analisis Pergerakan Harga dengan Chart
                    </h2>
                    <p class="text-[16px] text-white/60 leading-relaxed max-w-md">
                        Gunakan visualisasi market untuk memahami pergerakan harga dan perubahan kondisi aset secara
                        lebih jelas.
                    </p>
                </div>

                <div class="rounded-2xl overflow-hidden border border-white/10 w-full" style="background: var(--navy-950);">
                    <div class="h-[340px] sm:h-[420px] lg:h-[480px]">
                        <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                            <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                            <script type="text/javascript"
                                src="https://s3.tradingview.com/external-embedding/embed-widget-symbol-overview.js"
                                async>
                                    {
                                        "symbols": [
                                            ["Bitcoin", "BINANCE:BTCUSDT|1D"],
                                            ["Ethereum", "BINANCE:ETHUSDT|1D"],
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
        </div>
    </section>

    {{-- =========================================================
    ORDER TYPES — 2-column, generously sized (not small cards).
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">ORDER TYPES</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight">
                    Jenis Order yang Fleksibel
                </h2>
            </div>

            <div class="grid sm:grid-cols-2 gap-5">
                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-7 lg:p-8">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-[var(--gold-500)] mb-4"
                        style="background: rgba(212, 169, 76, 0.1);">
                        <x-icon name="trade" class="h-5 w-5" />
                    </span>
                    <h3 class="text-[19px] font-bold text-white mb-2">Market Order</h3>
                    <p class="text-[15px] text-white/50 leading-relaxed">
                        Order dieksekusi berdasarkan harga market yang tersedia.
                    </p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-7 lg:p-8">
                    <span class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-[var(--gold-500)] mb-4"
                        style="background: rgba(212, 169, 76, 0.1);">
                        <x-icon name="clock" class="h-5 w-5" />
                    </span>
                    <h3 class="text-[19px] font-bold text-white mb-2">Limit Order</h3>
                    <p class="text-[15px] text-white/50 leading-relaxed">
                        Order dieksekusi ketika harga mencapai harga yang kamu tentukan.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    MULTI-ASSET — same mini-card pattern already built for /trading's
    Market Charts mini cards (icon, pair, 24h change, price, mini
    sparkline widget), reused here as pure display (no click-to-select
    interaction — this page has no main-chart slot to swap into).
    Mobile: horizontal scroll. Tablet: 2 cols. Desktop: up to 5 cols.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-10 lg:mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">MULTI-ASSET</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
                    Pantau Lebih Banyak Aset
                </h2>
                <p class="text-[16px] text-white/60 leading-relaxed">
                    {{ $brand }} memungkinkan kamu memantau berbagai aset digital dalam satu platform.
                </p>
            </div>

            <div class="flex gap-3 overflow-x-auto scrollbar-none pb-1 sm:grid sm:grid-cols-2 sm:overflow-visible lg:grid-cols-5">
                @foreach ($featureAssets as $asset)
                    <div class="shrink-0 w-[168px] sm:w-auto h-[132px] rounded-xl border border-white/10 bg-white/[0.03] overflow-hidden">
                        <div class="flex items-center justify-between gap-2 px-3 pt-2.5 pb-1.5">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <x-coin-logo :symbol="$asset['code']" size="h-5 w-5" />
                                <span class="text-[12.5px] font-bold text-white truncate">{{ $asset['pair'] }}</span>
                            </div>
                            @if ($asset['quote'])
                                <span class="text-[11px] font-semibold tabular-nums shrink-0 {{ $asset['quote']['change_24h'] >= 0 ? 'text-[var(--green-600)]' : 'text-[var(--red-600)]' }}">
                                    {{ $asset['quote']['change_24h'] >= 0 ? '+' : '' }}{{ number_format($asset['quote']['change_24h'], 2) }}%
                                </span>
                            @endif
                        </div>

                        @if ($asset['quote'])
                            <p class="px-3 font-mono text-[14px] font-bold text-white tabular-nums mb-1">
                                {{ number_format($asset['quote']['price'], 2) }}
                            </p>
                            <div class="h-[58px] w-full">
                                <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                                    <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                                    <script type="text/javascript"
                                        src="https://s3.tradingview.com/external-embedding/embed-widget-mini-symbol-overview.js"
                                        async>
                                            {
                                                "symbol": "{{ $asset['tv'] }}",
                                                    "width": "100%",
                                                        "height": "100%",
                                                            "locale": "id_ID",
                                                                "dateRange": "1D",
                                                                    "colorTheme": "dark",
                                                                        "isTransparent": true,
                                                                            "autosize": true,
                                                                                "chartOnly": true,
                                                                                    "noTimeScale": true,
                                                                                        "underLineColor": "rgba(212, 169, 76, 0.6)",
                                                                                            "trendLineColor": "rgba(212, 169, 76, 0.9)"
                                            }
                                        </script>
                                </div>
                            </div>
                        @else
                            <div class="h-[86px] w-full">
                                <div class="tradingview-widget-container js-chart-skeleton" style="height:100%;width:100%">
                                    <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                                    <script type="text/javascript"
                                        src="https://s3.tradingview.com/external-embedding/embed-widget-mini-symbol-overview.js"
                                        async>
                                            {
                                                "symbol": "{{ $asset['tv'] }}",
                                                    "width": "100%",
                                                        "height": "100%",
                                                            "locale": "id_ID",
                                                                "dateRange": "1D",
                                                                    "colorTheme": "dark",
                                                                        "isTransparent": true,
                                                                            "autosize": true,
                                                                                "chartOnly": false,
                                                                                    "underLineColor": "rgba(212, 169, 76, 0.6)",
                                                                                        "trendLineColor": "rgba(212, 169, 76, 0.9)"
                                            }
                                        </script>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =========================================================
    ASSET CONVERTER — reuses partials.asset-converter-section verbatim
    (extracted from /pasar's converter — same Alpine component/logic,
    zero duplication).
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-900);">
        <div class="max-w-3xl mx-auto px-5 sm:px-8">
            @include('partials.asset-converter-section')
        </div>
    </section>

    {{-- =========================================================
    TRADING TOOLS — editorial bento layout: 2 large featured tiles +
    6 smaller tiles, deliberately not uniform so this section doesn't
    read as another repeated card grid.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="max-w-2xl mb-10 lg:mb-12">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">TRADING TOOLS</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight">
                    Perlengkapan Lengkap untuk Membaca Market
                </h2>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 auto-rows-[minmax(140px,auto)]">
                <div class="col-span-2 lg:col-span-2 lg:row-span-2 rounded-2xl border border-white/10 p-6 lg:p-7 flex flex-col justify-end"
                    style="background: linear-gradient(160deg, rgba(37,99,235,0.14), rgba(11,17,32,0.4));">
                    <x-icon name="chart-bar" class="h-7 w-7 text-[var(--blue-500)] mb-3" />
                    <h3 class="text-[19px] font-bold text-white mb-1.5">Market Visualization</h3>
                    <p class="text-[14px] text-white/55 leading-relaxed max-w-xs">Grafik pergerakan harga yang jelas untuk membantu memahami tren market.</p>
                </div>

                <div class="col-span-2 lg:col-span-2 rounded-2xl border border-white/10 p-6 flex flex-col justify-end"
                    style="background: linear-gradient(160deg, rgba(212,169,76,0.14), rgba(11,17,32,0.4));">
                    <x-icon name="trend-up" class="h-6 w-6 text-[var(--gold-500)] mb-2.5" />
                    <h3 class="text-[17px] font-bold text-white mb-1">Live Market Data</h3>
                    <p class="text-[13.5px] text-white/55 leading-relaxed">Harga dan perubahan market yang terus diperbarui.</p>
                </div>

                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="dashboard" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">Market Overview</h4>
                    <p class="text-[12.5px] text-white/45">Ringkasan kondisi pasar.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="markets" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">Trading Pair</h4>
                    <p class="text-[12.5px] text-white/45">BTC/USDT, ETH/USDT, dan lainnya.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="coin" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">Price Information</h4>
                    <p class="text-[12.5px] text-white/45">Harga terkini tiap aset.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="trend-down" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">24H Change</h4>
                    <p class="text-[12.5px] text-white/45">Perubahan harga 24 jam terakhir.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="chevrons-right" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">High / Low</h4>
                    <p class="text-[12.5px] text-white/45">Harga tertinggi dan terendah 24 jam.</p>
                </div>
                <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5 flex flex-col justify-end">
                    <x-icon name="deposits" class="h-5 w-5 text-white/60 mb-2" />
                    <h4 class="text-[14px] font-bold text-white mb-0.5">Asset Converter</h4>
                    <p class="text-[12.5px] text-white/45">Estimasi nilai aset ke Rupiah.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    ACCOUNT — factual step overview only (registration/login/KYC exist
    today; no security claims beyond what's actually implemented).
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-900);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="text-center max-w-2xl mx-auto mb-12 lg:mb-14">
                <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--gold-500)] mb-3">ACCOUNT</p>
                <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight">
                    Siapkan Akun Sebelum Trading
                </h2>
            </div>

            @php
                $accountSteps = [
                    ['n' => '01', 'title' => 'Registrasi Akun', 'desc' => 'Buat akun {{ $brand }} menggunakan email untuk mulai mengakses platform.'],
                    ['n' => '02', 'title' => 'Login', 'desc' => 'Masuk ke akun melalui mekanisme autentikasi Laravel yang terstandardisasi.'],
                    ['n' => '03', 'title' => 'Verifikasi Akun', 'desc' => 'Lengkapi proses KYC untuk mendapatkan akses ke fitur trading dan penarikan.'],
                    ['n' => '04', 'title' => 'Kelola Akun', 'desc' => 'Atur profil dan pengaturan akun sesuai kebutuhan trading kamu.'],
                    ['n' => '05', 'title' => 'Mulai Trading', 'desc' => 'Akses market, chart, dan trading spot setelah akun siap digunakan.'],
                ];
            @endphp

            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
                @foreach ($accountSteps as $step)
                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                        <span class="text-[13px] font-bold text-[var(--gold-500)] mb-3 block">{{ $step['n'] }}</span>
                        <h3 class="text-[15px] font-bold text-white mb-1.5">{{ $step['title'] }}</h3>
                        <p class="text-[13px] text-white/50 leading-relaxed">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5 mt-10">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-7 py-3 rounded-xl font-bold text-[14.5px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    Daftar Sekarang
                </a>
                <a href="{{ route('login') }}"
                    class="text-[14px] font-semibold text-white/70 hover:text-white transition-colors">
                    Sudah punya akun? Masuk
                </a>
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
                Siap Mulai <span class="gold-text">Trading</span>?
            </h2>
            <p class="text-[16px] text-white/60 mb-9 max-w-lg mx-auto">
                Kenali market, analisis pergerakan harga, dan mulai trading dalam satu platform.
            </p>
            <div class="flex items-center justify-center">
                <a href="{{ route('pasar') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-semibold text-[15px] text-white border border-white/18 hover:bg-white/5 transition-colors">
                    Jelajahi Pasar
                </a>
            </div>
        </div>
    </section>

    @include('partials.guest-footer')

</body>

</html>
