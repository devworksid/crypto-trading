@php
    // Public trading showcase — distinct from /pasar (market overview) and
    // from the authenticated /market/{symbol} trade flow (TradeController,
    // role:user + KYC).
    if (auth()->check()) {
        $isAdmin = auth()->user()->role === 'admin';
        header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
        exit;
    }

    // Real quote service — same provider the authenticated Trade page and
    // the topbar ticker (market-ticker.blade.php) use, not the auth-gated
    // /market/quote route, just the underlying service.
    $marketData = app(\App\Contracts\MarketDataProvider::class);

    // Six pairs shown as individual chart cards below. Only BTC/ETH/SOL/XAU
    // are symbols this app's own MarketDataProvider actually prices (see
    // config/market.php's `symbols` list) — BNB and XRP have no backend
    // quote source here, so `quote` is null for them and their price/change
    // readout instead comes from the TradingView widget's own live legend
    // (hide_legend stays false below) rather than a fabricated number.
    $marketAssets = [
        ['code' => 'BTC', 'pair' => 'BTC/USDT', 'name' => 'Bitcoin / TetherUS', 'tv' => 'BINANCE:BTCUSDT'],
        ['code' => 'ETH', 'pair' => 'ETH/USDT', 'name' => 'Ethereum / TetherUS', 'tv' => 'BINANCE:ETHUSDT'],
        ['code' => 'BNB', 'pair' => 'BNB/USDT', 'name' => 'BNB / TetherUS', 'tv' => 'BINANCE:BNBUSDT'],
        ['code' => 'SOL', 'pair' => 'SOL/USDT', 'name' => 'Solana / TetherUS', 'tv' => 'BINANCE:SOLUSDT'],
        ['code' => 'XRP', 'pair' => 'XRP/USDT', 'name' => 'XRP / TetherUS', 'tv' => 'BINANCE:XRPUSDT'],
        ['code' => 'XAU', 'pair' => 'XAU/USD', 'name' => 'Gold / US Dollar', 'tv' => 'OANDA:XAUUSD'],
    ];

    foreach ($marketAssets as $i => $asset) {
        $marketAssets[$i]['quote'] = $marketData->getQuote($asset['code']);
    }

    // Reshaped (not re-fetched) view of $marketAssets above for the Market
    // Charts panel's Alpine component — same quote data, just flattened so
    // the main-chart header can bind to `active.price`/`active.change24h`
    // reactively when a mini card is clicked.
    $chartAssets = collect($marketAssets)->map(fn ($a) => [
        'code' => $a['code'],
        'pair' => $a['pair'],
        'name' => $a['name'],
        'tv' => $a['tv'],
        'price' => $a['quote']['price'] ?? null,
        'change24h' => $a['quote']['change_24h'] ?? null,
    ])->values();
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
    <title>Trading — {{ site_brand() }}</title>
    <meta name="description"
        content="Analisis market, pantau pergerakan harga, dan lakukan trading aset digital dalam satu platform.">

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
    PAGE HEADER — same structure/spacing as /pasar's header.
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
                <span class="text-white/80 font-medium" aria-current="page">Trading</span>
            </nav>

            <h1 class="fade-up fade-up-2 text-[34px] sm:text-[42px] lg:text-[48px] font-extrabold text-white tracking-tight mb-4">
                Trading
            </h1>
            <p class="fade-up fade-up-3 text-[16px] sm:text-[17px] text-white/60 leading-relaxed">
                Analisis market, pantau pergerakan harga, dan lakukan trading aset digital dalam satu platform.
            </p>
        </div>
    </section>

    {{-- =========================================================
    MARKET OVERVIEW — TradingView Tickers widget, same widget/config
    family already used on the landing page ("Pergerakan Market Hari
    Ini") and previously on this page — one instance, six symbols.
    ========================================================== --}}
    <section class="pt-10 pb-12 lg:pt-14 lg:pb-16 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <h2 class="text-[22px] sm:text-[26px] font-extrabold text-white tracking-tight mb-1">
                Market Overview
            </h2>
            <p class="text-[14.5px] text-white/50 mb-6">
                Ringkasan harga aset digital secara real-time.
            </p>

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
                                },
                                {
                                    "proName": "OANDA:XAUUSD",
                                    "title": "Gold"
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
    MARKET CHARTS — trading-terminal layout: one large main chart on
    top (default BTC/USDT), the other five assets as compact horizontal
    mini cards below. Clicking a mini card swaps it into the main chart
    (marketChartsPanel() in resources/js/app.js) by recreating the main
    widget's <script> tag with the new symbol — the same TradingView
    Advanced Chart embed already used here, just re-triggered instead of
    only rendered once. Mini cards stay plain server-rendered TradingView
    Mini Symbol Overview widgets (exact technique already used on
    landing/fitur) and are only ever shown/hidden via x-show — never
    added/removed from the DOM — so there's exactly one TradingView
    widget instance per asset at all times, never recreated except the
    single main chart slot.
    ========================================================== --}}
    <section class="py-12 lg:py-16 border-t border-white/5" style="background: var(--navy-950);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <h2 class="text-[22px] sm:text-[26px] font-extrabold text-white tracking-tight mb-1">
                Market Charts
            </h2>
            <p class="text-[14.5px] text-white/50 mb-6">
                Pantau pergerakan harga setiap aset secara lebih detail.
            </p>

            <div x-data="marketChartsPanel(@js($chartAssets))" x-init="init()">
                {{-- MAIN CHART --}}
                <div class="w-full min-w-0 rounded-2xl border border-white/10 bg-white/[0.03] overflow-hidden mb-4 lg:mb-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 sm:px-6 py-4 border-b border-white/10">
                        <div class="flex items-center gap-3 min-w-0">
                            @foreach ($chartAssets as $ca)
                                <x-crypto-logo :symbol="$ca['code']" size="h-8 w-8"
                                    x-show="active.code === '{{ $ca['code'] }}'" x-cloak />
                            @endforeach
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold text-[var(--navy-950)]"
                                style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));"
                                x-text="active.code">{{ $marketAssets[0]['code'] }}</span>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-[16px] sm:text-[17px] font-bold text-white truncate"
                                        x-text="active.pair">{{ $marketAssets[0]['pair'] }}</h3>
                                    <span class="relative flex h-1.5 w-1.5 shrink-0" title="Live">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[var(--green-600)] opacity-75"></span>
                                        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[var(--green-600)]"></span>
                                    </span>
                                </div>
                                <p class="text-[13px] text-white/50 truncate" x-text="active.name">{{ $marketAssets[0]['name'] }}</p>
                            </div>
                        </div>

                        <template x-if="active.price !== null">
                            <div class="flex items-center gap-4 shrink-0">
                                <span class="font-mono text-[17px] sm:text-[18px] font-bold text-white tabular-nums"
                                    x-text="active.price.toFixed(2)"></span>
                                <span class="font-mono text-[13.5px] font-semibold tabular-nums"
                                    :class="active.change24h >= 0 ? 'text-[var(--green-600)]' : 'text-[var(--red-600)]'"
                                    x-text="(active.change24h >= 0 ? '▲ +' : '▼ ') + active.change24h.toFixed(2) + '%'"></span>
                            </div>
                        </template>
                    </div>

                    <div class="relative w-full min-w-0 h-[420px] sm:h-[480px] lg:h-[560px] xl:h-[620px]">
                        <div class="tradingview-widget-container" style="height:100%;width:100%" x-ref="mainWidget">
                            <div class="tradingview-widget-container__widget" style="height:100%;width:100%"></div>
                            <script type="text/javascript"
                                src="https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js"
                                async>
                                    {
                                        "autosize": true,
                                            "symbol": "{{ $marketAssets[0]['tv'] }}",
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

                        {{-- Skeleton — driven by Alpine (mainLoading/mainError) instead of the
                        generic js-chart-skeleton auto-observer, since this container's content
                        gets recreated on every asset switch (see reloadMain() in app.js). --}}
                        <div class="chart-skeleton" x-show="mainLoading" x-cloak>
                            <div class="flex items-center justify-between">
                                <div class="chart-skeleton__bar" style="width:35%;max-width:110px;height:13px;"></div>
                                <div class="chart-skeleton__bar" style="width:18%;max-width:60px;height:13px;"></div>
                            </div>
                            <div class="chart-skeleton__bar" style="width:45%;max-width:150px;height:22px;"></div>
                            <div class="chart-skeleton__chart-area">
                                <svg viewBox="0 0 300 100" preserveAspectRatio="none" class="chart-skeleton__line">
                                    <polyline points="0,70 30,55 60,62 90,35 120,46 150,20 180,40 210,26 240,44 270,16 300,30" />
                                </svg>
                            </div>
                        </div>
                        <div class="chart-skeleton__error" x-show="mainError" x-cloak>
                            <p class="chart-skeleton__error-text">Data chart gagal dimuat.</p>
                            <button type="button" class="chart-skeleton__retry" @click="retryMain()">Coba Lagi</button>
                        </div>
                    </div>
                </div>

                {{-- MINI MARKET CARDS — horizontal on desktop, wraps to a compact grid on
                tablet, horizontal scroll strip on mobile. Every asset is always rendered
                (so there's exactly one TradingView widget per asset, never destroyed) —
                whichever one is currently the main chart is simply hidden via x-show. --}}
                <div class="flex gap-3 overflow-x-auto scrollbar-none pb-1 sm:grid sm:grid-cols-3 sm:overflow-visible lg:grid-cols-5">
                    @foreach ($marketAssets as $i => $asset)
                        <div x-show="activeIndex !== {{ $i }}" x-cloak
                            class="relative shrink-0 w-[168px] sm:w-auto sm:shrink h-[132px] rounded-xl border border-white/10 bg-white/[0.03] overflow-hidden">
                            <button type="button" @click="selectAsset({{ $i }})"
                                class="absolute inset-0 z-10 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--gold-500)]/60"
                                aria-label="Tampilkan {{ $asset['pair'] }} sebagai chart utama"></button>

                            <div class="flex items-center justify-between gap-2 px-3 pt-2.5 pb-1.5">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <x-crypto-logo :symbol="$asset['code']" size="h-5 w-5" />
                                    <span class="shrink-0 rounded-full px-1.5 py-0.5 text-[9.5px] font-bold text-[var(--navy-950)]"
                                        style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                                        {{ $asset['code'] }}
                                    </span>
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
                Analisis market, tentukan strategi, dan mulai trading aset digital dengan pengalaman yang lebih
                jelas.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    Mulai Trading
                </a>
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
