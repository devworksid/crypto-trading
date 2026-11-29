@extends('layouts.users')

@section('title', 'Fast Trading')

@section('content')
    <style>
        @keyframes ft-badge-pop {
            0% { transform: scale(0.5); opacity: 0; }
            60% { transform: scale(1.15); opacity: 1; }
            100% { transform: scale(1); opacity: 1; }
        }
        .ft-badge-pop {
            animation: ft-badge-pop 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes ft-glow-pulse {
            0%, 100% { opacity: 0.55; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.08); }
        }
        .ft-glow-pulse {
            animation: ft-glow-pulse 2s ease-in-out infinite;
        }
        @keyframes ft-ring-glow {
            0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.45); }
            100% { box-shadow: 0 0 0 16px rgba(34, 197, 94, 0); }
        }
        .ft-ring-glow {
            animation: ft-ring-glow 1.1s ease-out;
        }
        /* Fine tracking-line: a thin, fast-flowing dashed line — the same
           visual language as e-commerce order-tracking ("dikemas -> dikirim
           -> diterima") progress bars, scaled down to sit under the big
           status ring rather than replace it. */
        /* Both track animations move with `transform` only, so they run on
           the compositor. The originals animated background-position (a
           repaint every frame) and `left` (a full page LAYOUT every frame:
           measured 60 layouts/s on /fast-trading while a payout was pending).
           Same paths as before: the dashed layer is 12px wider than the track
           and slides 12px left; the dot rides a full-width carrier whose
           translateX(100%) equals the track width, i.e. the old left: 100%. */
        @keyframes ft-line-flow {
            from { transform: translateX(0); }
            to { transform: translateX(-12px); }
        }
        .ft-line-flow {
            right: -12px;
            background-image: repeating-linear-gradient(90deg, currentColor 0 3px, transparent 3px 7px);
            animation: ft-line-flow 0.5s linear infinite;
            will-change: transform;
        }
        @keyframes ft-dot-travel {
            0% { transform: translateX(-2px); opacity: 0; }
            15% { opacity: 1; }
            85% { opacity: 1; }
            100% { transform: translateX(100%); opacity: 0; }
        }
        .ft-dot-travel {
            animation: ft-dot-travel 0.9s linear infinite;
            will-change: transform, opacity;
        }
        /* Motion for the compact payout rows. The panel is short, so the
           animation has to sell "this is still being processed" from a single
           glance — a slow highlight sweeping across the row plus a breathing
           status label, rather than the tall ring the layout used to need. */
        @keyframes ft-sweep {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(200%); }
        }
        .ft-sweep {
            animation: ft-sweep 2.4s ease-in-out infinite;
        }
        @keyframes ft-text-breathe {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .ft-text-breathe {
            animation: ft-text-breathe 1.8s ease-in-out infinite;
        }
        @keyframes ft-row-flash {
            0% { background-color: rgba(34, 197, 94, 0.16); }
            100% { background-color: transparent; }
        }
        .ft-row-flash {
            animation: ft-row-flash 1.6s ease-out;
        }
        @keyframes ft-row-rise {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .ft-row-rise {
            animation: ft-row-rise 0.35s ease-out both;
        }
        /* ---- Order book tick motion ---------------------------------------
           The visual language of a real exchange depth ladder: a level that just
           received an order flashes its own side's colour and briefly grows a
           filled bar, so "which side just moved, and by how much" is readable
           without comparing numbers across two polls.

           Two separate signals, deliberately not merged:
             - ob-flash-*  : an order arrived at that price (book got deeper)
             - ob-fade-*   : orders were pulled from that price (book thinner)
           They are opposites, so they need opposite treatment — a new order
           should pull the eye, a cancellation should recede. */
        @keyframes ob-flash-bid {
            0% { background-color: rgba(16, 185, 129, 0.30); box-shadow: inset 2px 0 0 0 rgb(16 185 129); }
            40% { background-color: rgba(16, 185, 129, 0.14); }
            100% { background-color: transparent; box-shadow: inset 2px 0 0 0 transparent; }
        }
        @keyframes ob-flash-ask {
            0% { background-color: rgba(239, 68, 68, 0.30); box-shadow: inset -2px 0 0 0 rgb(239 68 68); }
            40% { background-color: rgba(239, 68, 68, 0.14); }
            100% { background-color: transparent; box-shadow: inset -2px 0 0 0 transparent; }
        }
        .ob-flash-bid { animation: ob-flash-bid 900ms cubic-bezier(0.22, 1, 0.36, 1); }
        .ob-flash-ask { animation: ob-flash-ask 900ms cubic-bezier(0.22, 1, 0.36, 1); }

        /* Amount change: the number ticks rather than snapping, so a shrink is
           visible as motion too instead of only as a different digit. */
        @keyframes ob-tick-up {
            0% { transform: translateY(45%); opacity: 0.25; }
            100% { transform: translateY(0); opacity: 1; }
        }
        @keyframes ob-tick-down {
            0% { transform: translateY(-45%); opacity: 0.25; }
            100% { transform: translateY(0); opacity: 1; }
        }
        .ob-tick-up { animation: ob-tick-up 260ms cubic-bezier(0.34, 1.56, 0.64, 1); }
        .ob-tick-down { animation: ob-tick-down 260ms cubic-bezier(0.34, 1.56, 0.64, 1); }

        /* Best bid/ask marker: a small dot that breathes only while the top of
           book is being repriced, which is the moment a trader cares about. */
        @keyframes ob-top-pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.6); opacity: 0.55; }
        }
        .ob-top-pulse { animation: ob-top-pulse 600ms ease-in-out; }

        /* Activity ribbon: each detected order flies in from the side it
           happened on, then settles. Replayed by keying on a unique token
           rather than by toggling a class, because toggling cannot restart a
           CSS animation that is already running. */
        @keyframes ob-tape-in {
            0% { transform: translateX(var(--ob-from, 0)) scale(0.94); opacity: 0; }
            18% { transform: translateX(0) scale(1.02); opacity: 1; }
            100% { transform: translateX(0) scale(1); opacity: 1; }
        }
        .ob-tape-in { animation: ob-tape-in 380ms cubic-bezier(0.22, 1, 0.36, 1) both; }
        @keyframes ob-tape-fade {
            0%, 62% { opacity: 1; }
            100% { opacity: 0.28; }
        }
        .ob-tape-fade { animation: ob-tape-fade 4.5s ease-out both; }

        /* Depth bar grows from its baseline instead of sliding, which reads as
           the level filling up rather than the row being repainted. */
        @keyframes ob-bar-grow {
            0% { transform: scaleX(0.35); opacity: 0.4; }
            100% { transform: scaleX(1); opacity: 1; }
        }
        .ob-bar-grow { animation: ob-bar-grow 500ms cubic-bezier(0.22, 1, 0.36, 1); transform-origin: right; }
        .ob-bar-grow-ask { transform-origin: left; }

        /* Respect the OS "reduce motion" setting: the payout state is already
           carried by colour and text, so dropping the motion loses no
           information. The order book keeps its flash colours (static) but
           drops the movement. */
        @media (prefers-reduced-motion: reduce) {
            .ft-sweep, .ft-text-breathe, .ft-line-flow, .ft-dot-travel,
            .ft-glow-pulse, .ft-row-flash, .ft-row-rise, .ft-badge-pop,
            .ob-flash-bid, .ob-flash-ask, .ob-tick-up, .ob-tick-down,
            .ob-top-pulse, .ob-tape-in, .ob-tape-fade, .ob-bar-grow {
                animation: none !important;
            }
            .ob-flash-bid { background-color: rgba(16, 185, 129, 0.16) !important; }
            .ob-flash-ask { background-color: rgba(239, 68, 68, 0.16) !important; }
        }
    </style>

    <div
        x-data="fastTradingPanel({
            prices: @js($quotes->filter()->map(fn ($q) => $q['price'])),
            initialSymbol: @js($initialSymbol),
            candlesUrl: @js(url('/fast-trading/candles')),
            binanceSymbols: @js($binanceSymbols),
            balance: @js($walletBalance),
            payoutMultipliers: @js($payoutMultipliers),
            indodaxPairMap: @js(config('market.indodax_cross_pairs')),
            indodaxUsdtPair: @js(config('market.indodax_usdt_idr_pair')),
            smoothLive: @js($smoothLive),
        })"
        x-init="@if ($errors->has('amount') && str_contains($errors->first('amount'), 'Saldo')) $nextTick(() => $dispatch('open-modal', 'insufficient-balance')); @endif"
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-xl font-semibold tracking-tight text-white">Fast Trading</h2>
                            <span class="inline-flex items-center gap-1 rounded-full border border-blue-500/30 bg-blue-500/10 px-2 py-0.5 text-[11px] font-semibold text-blue-400">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
                                Platform Resmi
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-300">Tebak apakah harga akan naik atau turun saat waktu habis. Jika menang, dapat {{ $payoutMultiplier }}x dari modal Anda.</p>
                    </div>
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-green-400">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-green-400"></span>
                        </span>
                        Harga Live
                    </span>
                </div>
            </div>

            <!-- Content grid (overlapping hero, same technique as dashboard/market) -->
            <div class="relative z-10 -mt-8 space-y-6 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
            @if (session('status') === 'position-opened')
                <div class="rounded-lg border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    Posisi berhasil dibuka.
                </div>
            @endif

            @if ($errors->isNotEmpty())
                <div class="rounded-lg border border-red-100 bg-red-50 p-4">
                    @foreach ($errors->all() as $message)
                        <p class="text-sm font-medium text-red-700">{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Main layout: chart + tabs (left) / payout process tracker (right, sticky) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="space-y-6 lg:col-span-8">
                    <!-- Chart with Fullscreen Support -->
                    <div 
                        x-data="chartFullscreen()"
                        x-ref="chartContainer"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all"
                        :class="isFullscreen ? 'fixed inset-0 z-[9999] rounded-none' : ''"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div class="flex items-center gap-3">
                                @foreach ($symbols as $s)
                                    <span x-show="symbol === '{{ $s }}'" x-cloak>
                                        <x-coin-logo :symbol="$s" size="h-7 w-7" />
                                    </span>
                                @endforeach
                                <h3 class="text-sm font-semibold text-[#06142F]">Grafik Harga &middot; <span x-text="pair"></span></h3>
                                <span class="font-mono text-sm font-semibold tabular-nums text-blue-600" x-text="currentPrice + ' USDT'"></span>
                                {{-- Shown only when the smoothed display layer is
                                     active. Without this the moving line reads as a
                                     live exchange quote, which it is not: the wave
                                     only interpolates between real Indodax ticks.
                                     Balances are withdrawable IDR, so the label is
                                     a correctness requirement, not decoration. --}}
                                <span
                                    x-show="smoothLive.enabled && smoothLive.showBadge"
                                    x-cloak
                                    title="Grafik diinterpolasi agar tetap bergerak di antara jeda trade. Hasiltrade diselesaikan dari harga pasar asli."
                                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700"
                                >indikatif</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <!-- Timeframe Selector -->
                                <div class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-0.5">
                                    <template x-for="tf in timeframes" :key="tf.value">
                                        <button
                                            type="button"
                                            @click="setTimeframe(tf.value)"
                                            :class="timeframe === tf.value ? 'bg-white text-[#06142F] shadow-sm' : 'text-slate-500 hover:text-[#06142F]'"
                                            class="rounded-md px-2.5 py-1 text-[11px] font-semibold uppercase transition-colors"
                                            x-text="tf.label"
                                        ></button>
                                    </template>
                                </div>
                                
                                <!-- Fullscreen Toggle Button -->
                                <button
                                    type="button"
                                    @click="toggleFullscreen()"
                                    :title="isFullscreen ? 'Exit Fullscreen (Esc)' : 'Fullscreen'"
                                    class="group relative flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-all hover:border-blue-300 hover:bg-blue-50 hover:text-blue-600"
                                >
                                    <!-- Fullscreen Icon (when not fullscreen) -->
                                    <svg 
                                        x-show="!isFullscreen" 
                                        class="h-4 w-4" 
                                        viewBox="0 0 24 24" 
                                        fill="none" 
                                        stroke="currentColor" 
                                        stroke-width="2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5h-4m4 0v-4m0 4l-5-5" />
                                    </svg>
                                    
                                    <!-- Exit Fullscreen Icon (when fullscreen) -->
                                    <svg 
                                        x-show="isFullscreen" 
                                        x-cloak
                                        class="h-4 w-4" 
                                        viewBox="0 0 24 24" 
                                        fill="none" 
                                        stroke="currentColor" 
                                        stroke-width="2"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9L3.75 3.75M15 9h4.5M15 9V4.5M15 9l5.25-5.25M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 15h4.5M15 15v4.5m0-4.5l5.25 5.25" />
                                    </svg>
                                    
                                    <!-- Tooltip -->
                                    <span class="pointer-events-none absolute -bottom-10 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-800 px-2 py-1 text-xs text-white opacity-0 transition-opacity group-hover:opacity-100">
                                        <span x-text="isFullscreen ? 'Keluar (Esc)' : 'Fullscreen'"></span>
                                    </span>
                                </button>
                            </div>
                        </div>
                        {{-- The chart container stays in the layout at all times
                             (lightweight-charts measures it on creation); the
                             loading / failed / unsupported states are opaque
                             overlays on top of it. "Tidak dapat dihubungi" is
                             shown only after the candle endpoint has really
                             failed — never while loading, and never for an
                             asset that simply has no candle source. --}}
                        <div 
                            class="relative w-full transition-all"
                            :class="isFullscreen ? 'h-[calc(100vh-64px)]' : 'h-[320px]'"
                        >
                            <div x-ref="chart" class="h-full w-full p-2"></div>

                            <div
                                x-show="chartState === 'loading'"
                                class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-white text-center"
                                role="status"
                            >
                                <svg class="h-6 w-6 animate-spin text-slate-400" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" /><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" /></svg>
                                <p class="text-xs text-slate-500">Memuat grafik <span x-text="pair"></span> &middot; <span x-text="timeframe"></span>&hellip;</p>
                            </div>

                            <div
                                x-show="chartState === 'error'"
                                x-cloak
                                class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-white p-6 text-center"
                                role="alert"
                            >
                                <p class="text-sm font-semibold text-slate-700">
                                    Data candle tidak tersedia
                                </p>
                                <p class="max-w-sm text-xs text-slate-500" x-text="chartMessage"></p>
                                <button
                                    type="button"
                                    @click="loadChart()"
                                    class="mt-3 rounded-lg bg-[#06142F] px-4 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0b1f45]"
                                >Coba lagi</button>
                            </div>

                            <div
                                x-show="chartState === 'unsupported'"
                                x-cloak
                                class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-white p-6 text-center"
                            >
                                <p class="text-sm font-semibold text-slate-700">
                                    Grafik candle belum tersedia untuk <span x-text="pair"></span>
                                </p>
                                <p class="max-w-sm text-xs text-slate-500">
                                    Aset ini tidak memiliki sumber data OHLC. Harga di
                                    panel trading tetap real dan berjalan normal.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Real order book for whichever asset is selected: resting
                         buy levels vs resting sell levels, plus the buy/sell
                         pressure derived from their depth. Binance only — see
                         OrderBookService for why no fallback source may be
                         substituted here. --}}
                    <div class="relative border-t border-slate-100 bg-gradient-to-b from-white to-slate-50/60 p-4 sm:p-5">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="grid h-8 w-8 place-items-center rounded-xl bg-[#06142F] shadow-sm shadow-[#06142F]/20">
                                    <svg class="h-4 w-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 7h16M4 12h10M4 17h13" /></svg>
                                </span>
                                <div>
                                    <h4 class="text-sm font-semibold leading-tight text-[#06142F]">Pembelian &amp; Penjualan</h4>
                                    <p class="text-[11px] text-slate-400" x-text="orderBook.symbol ? 'Order book ' + orderBook.symbol + '/' + (orderBook.symbol === 'USDT' ? 'USDT' : 'USDT') : 'Order book'"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                {{-- Age of the snapshot. A ladder that silently stopped
                                     updating looks identical to a live one, so the age is
                                     always shown rather than only when loading. --}}
                                <span
                                    x-show="orderBookLoaded && orderBook.updatedAt"
                                    x-cloak
                                    class="rounded-full bg-slate-100 px-2 py-1 font-mono text-[10px] tabular-nums text-slate-500"
                                    x-text="'⏱ ' + orderBookAge"
                                ></span>
                                <span
                                    x-show="orderBook.stale"
                                    x-cloak
                                    class="rounded-full bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-600 ring-1 ring-inset ring-amber-200"
                                >Data tertunda</span>
                                <span
                                    class="flex items-center gap-1.5 rounded-full px-2 py-1 text-[10px] font-medium ring-1 ring-inset transition-colors duration-300"
                                    :class="orderBookLoading
                                        ? 'bg-slate-100 text-slate-500 ring-slate-200'
                                        : (orderBook.stale
                                            ? 'bg-amber-50 text-amber-600 ring-amber-200'
                                            : 'bg-emerald-50 text-emerald-600 ring-emerald-200')"
                                >
                                    <span class="relative flex h-1.5 w-1.5">
                                        <span
                                            x-show="orderBookLoading"
                                            class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"
                                        ></span>
                                        <span
                                            class="relative inline-flex h-1.5 w-1.5 rounded-full transition-colors duration-300"
                                            :class="orderBookLoading ? 'bg-slate-400' : (orderBook.stale ? 'bg-amber-500' : 'bg-emerald-500')"
                                        ></span>
                                    </span>
                                    <span x-text="orderBookLoading ? 'Sinkron…' : (orderBook.stale ? 'Binance lambat' : 'Live Binance')"></span>
                                </span>
                            </div>
                        </div>

                        {{-- Depth bars behind each row: the shape of the book is what
                             traders actually read, and a bar is far quicker to scan
                             than three numbers per line. --}}
                        <div x-show="orderBook.bids.length || orderBook.asks.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <p class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-600">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                                    Pembelian
                                    <span class="ml-auto rounded-md bg-emerald-50 px-1.5 py-0.5 font-mono text-[10px] tabular-nums text-emerald-600" x-text="formatAmount(orderBook.bidVolume)"></span>
                                </p>
                                <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm shadow-slate-200/40">
                                    <div class="grid grid-cols-3 border-b border-slate-100 bg-slate-50/80 px-3 py-1.5 text-[10px] font-medium text-slate-400">
                                        <span>Harga</span>
                                        <span class="text-right">Jumlah</span>
                                        <span class="text-right">Total</span>
                                    </div>
                                    <ul class="divide-y divide-slate-50">
                                        <template x-for="level in orderBook.bids" :key="'b' + level.price + '#' + (bookPulse.bid[level.price] || 0)">
                                            <li
                                                class="relative grid grid-cols-3 px-3 py-1.5 text-[11px] tabular-nums"
                                                :class="levelFlashClass(level, 'bid')"
                                            >
                                                <span
                                                    class="pointer-events-none absolute inset-y-0 right-0 bg-emerald-500/10"
                                                    :class="bookPulse.bid[level.price] ? 'ob-bar-grow' : ''"
                                                    :style="`width: ${depthWidth(level.total, orderBook.bidVolume)}%`"
                                                ></span>
                                                <span class="relative flex items-center gap-1 font-semibold text-emerald-600">
                                                    <span
                                                        class="h-1 w-1 shrink-0 rounded-full bg-emerald-500"
                                                        :class="level.price === orderBook.bids[0]?.price ? 'ob-top-pulse' : ''"
                                                        :style="level.price === orderBook.bids[0]?.price ? '' : 'visibility: hidden'"
                                                    ></span>
                                                    <span x-text="formatPrice(level.price)"></span>
                                                </span>
                                                <span class="relative text-right text-slate-500" x-text="formatAmount(level.amount)"></span>
                                                <span class="relative text-right text-slate-400" x-text="formatAmount(level.total)"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            <div>
                                <p class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-red-500">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                    Penjualan
                                    <span class="ml-auto rounded-md bg-red-50 px-1.5 py-0.5 font-mono text-[10px] tabular-nums text-red-500" x-text="formatAmount(orderBook.askVolume)"></span>
                                </p>
                                <div class="overflow-hidden rounded-xl border border-slate-100 bg-white shadow-sm shadow-slate-200/40">
                                    <div class="grid grid-cols-3 border-b border-slate-100 bg-slate-50/80 px-3 py-1.5 text-[10px] font-medium text-slate-400">
                                        <span>Harga</span>
                                        <span class="text-right">Jumlah</span>
                                        <span class="text-right">Total</span>
                                    </div>
                                    <ul class="divide-y divide-slate-50">
                                        <template x-for="level in orderBook.asks" :key="'a' + level.price + '#' + (bookPulse.ask[level.price] || 0)">
                                            <li
                                                class="relative grid grid-cols-3 px-3 py-1.5 text-[11px] tabular-nums"
                                                :class="levelFlashClass(level, 'ask')"
                                            >
                                                <span
                                                    class="pointer-events-none absolute inset-y-0 left-0 bg-red-500/10"
                                                    :class="bookPulse.ask[level.price] ? 'ob-bar-grow ob-bar-grow-ask' : ''"
                                                    :style="`width: ${depthWidth(level.total, orderBook.askVolume)}%`"
                                                ></span>
                                                <span class="relative flex items-center gap-1 font-semibold text-red-500">
                                                    <span
                                                        class="h-1 w-1 shrink-0 rounded-full bg-red-500"
                                                        :class="level.price === orderBook.asks[0]?.price ? 'ob-top-pulse' : ''"
                                                        :style="level.price === orderBook.asks[0]?.price ? '' : 'visibility: hidden'"
                                                    ></span>
                                                    <span x-text="formatPrice(level.price)"></span>
                                                </span>
                                                <span class="relative text-right text-slate-500" x-text="formatAmount(level.amount)"></span>
                                                <span class="relative text-right text-slate-400" x-text="formatAmount(level.total)"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Two distinct empty states. "Not listed" (XAU) is a fact
                             about the asset; "unreachable" is a transient network
                             condition and must not read as "untradeable", which is
                             exactly the confusion that prompted this rewrite. Never
                             substitutes another asset's levels either way. --}}
                        <div
                            x-show="orderBookLoaded && !orderBook.bids.length && !orderBook.asks.length"
                            x-cloak
                            class="rounded-xl border border-dashed border-slate-200 bg-white/60 px-4 py-6 text-center"
                        >
                            <template x-if="orderBook.supported">
                                <div>
                                    <span class="mx-auto mb-2 grid h-9 w-9 place-items-center rounded-full bg-amber-50 text-amber-500 ring-1 ring-inset ring-amber-100">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                                    </span>
                                    <p class="text-xs font-semibold text-slate-600">Data Binance sedang tidak dapat dihubungi</p>
                                    <p class="mx-auto mt-1 max-w-md text-[11px] text-slate-400">
                                        Aset ini ada di Binance, tetapi koneksi ke server depth terputus sebentar.
                                        Panel mencoba lagi otomatis setiap 2 detik.
                                    </p>
                                </div>
                            </template>
                            <template x-if="! orderBook.supported">
                                <div>
                                    <span class="mx-auto mb-2 grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-slate-400 ring-1 ring-inset ring-slate-200">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M18.36 6.64l-1.42 1.42m2.84 7.48l1.42-1.42M6.64 18.36l1.42-1.42m9.9 0l1.41 1.41M6.64 6.64l1.41-1.41M12 6a6 6 0 100 12 6 6 0 000-12z" /></svg>
                                    </span>
                                    <p class="text-xs font-semibold text-slate-600">Aset ini tidak ada di Binance</p>
                                    <p class="mx-auto mt-1 max-w-md text-[11px] text-slate-400">
                                        <span x-text="orderBook.symbol || 'Aset ini'"></span> tidak diperdagangkan di Binance,
                                        jadi tidak ada data pembelian dan penjualan yang bisa ditampilkan.
                                    </p>
                                </div>
                            </template>
                        </div>

                        <div x-show="orderBook.bids.length || orderBook.asks.length" x-cloak class="mt-4 rounded-xl border border-slate-100 bg-white p-3.5 shadow-sm shadow-slate-200/40">
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="flex items-center gap-1.5 font-semibold text-slate-600">
                                    <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 3v18M5 8l7-5 7 5" /></svg>
                                    Tekanan jual-beli
                                </span>
                                <span class="text-slate-400">
                                    Spread <span class="font-mono tabular-nums text-slate-500" x-text="orderBook.spreadPct !== null ? formatPrice(orderBook.spreadPct) + '%' : '-'"></span>
                                </span>
                            </div>

                            <div class="mt-2.5 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full bg-gradient-to-r from-emerald-400 to-emerald-500 transition-all duration-700 ease-out"
                                    :style="`width: ${orderBook.bidPressure}%`"
                                ></div>
                                <div
                                    class="h-full bg-gradient-to-r from-red-400 to-red-500 transition-all duration-700 ease-out"
                                    :style="`width: ${orderBook.askPressure}%`"
                                ></div>
                            </div>

                            <div class="mt-2 flex items-center justify-between text-[11px]">
                                <span class="flex items-center gap-1 font-semibold text-emerald-600">
                                    <span x-text="formatAmount(orderBook.bidPressure)"></span>% pembelian
                                </span>
                                <span class="flex items-center gap-1 font-semibold text-red-500">
                                    penjualan <span x-text="formatAmount(orderBook.askPressure)"></span>%
                                </span>
                            </div>

                            {{-- Plain-language read of the bar, so the number is not
                                 the only way to understand it. --}}
                            <p class="mt-2.5 border-t border-slate-100 pt-2.5 text-[11px] leading-relaxed text-slate-500" x-text="pressureVerdict"></p>

                            {{-- Latest detected order arrivals, newest first. Labelled
                                 as book changes rather than trades: this is resting
                                 size appearing or leaving the visible ladder, which
                                 is what a depth snapshot can actually prove. --}}
                            <div class="mt-2.5 border-t border-slate-100 pt-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Order terbaru</span>
                                    <span class="text-[10px] text-slate-300">2 dtk terakhir</span>
                                </div>

                                <div x-show="bookTape.length" x-cloak class="mt-1.5 flex flex-wrap gap-1.5">
                                    <template x-for="entry in bookTape" :key="entry.token">
                                        <span
                                            class="ob-tape-in ob-tape-fade inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 font-mono text-[10px] tabular-nums ring-1 ring-inset"
                                            :style="entry.side === 'bid'
                                                ? '--ob-from:-10px; background:rgba(16,185,129,.10); color:#059669; --tw-ring-color:rgba(16,185,129,.25)'
                                                : '--ob-from:10px; background:rgba(239,68,68,.10); color:#dc2626; --tw-ring-color:rgba(239,68,68,.25)'"
                                        >
                                            <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                                <path stroke-linecap="round" stroke-linejoin="round" x-text="entry.side === 'bid' ? 'M4.5 15.75l7.5-7.5 7.5 7.5' : 'M19.5 8.25l-7.5 7.5-7.5-7.5'" :d="entry.side === 'bid' ? 'M4.5 15.75l7.5-7.5 7.5 7.5' : 'M19.5 8.25l-7.5 7.5-7.5-7.5'" />
                                            </svg>
                                            <span x-text="formatPrice(entry.price)"></span>
                                            <span class="opacity-70" x-text="'+' + formatAmount(entry.amount)"></span>
                                        </span>
                                    </template>
                                </div>

                                <p x-show="! bookTape.length" x-cloak class="mt-1.5 text-[10px] text-slate-300">Belum ada order baru pada level yang terlihat.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Active / History tabs -->
                    <div
                        x-data="{
                            tab: 'active',
                            trades: @js($activeTrades->map(fn ($t) => ['id' => $t->id, 'pair' => $t->pair, 'side' => $t->side, 'amount' => (float) $t->amount, 'entry_price' => (float) $t->entry_price, 'expires_at' => $t->expires_at->timestamp])),
                            
                            getCurrentPrice(pair) {
                                const symbol = pair.replace('/USDT', '');
                                return $parent.prices[symbol] || 0;
                            },
                            
                            calculatePL(side, entryPrice, currentPrice) {
                                if (!currentPrice || currentPrice === 0) return 0;
                                const priceDiff = currentPrice - entryPrice;
                                const percentChange = (priceDiff / entryPrice) * 100;
                                return side === 'up' ? percentChange : -percentChange;
                            },

                            pairSymbol(pair) {
                                return (pair || '').replace('/USDT', '');
                            }
                        }"
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                    >
                        <div class="flex border-b border-slate-100 px-2">
                            <button
                                type="button"
                                @click="tab = 'active'"
                                :class="tab === 'active' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600'"
                                class="relative flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold"
                            >
                                Posisi Aktif
                                <span x-show="trades.length > 0" x-text="trades.length" class="rounded-full bg-blue-50 px-1.5 py-0.5 text-[10px] font-bold text-blue-600"></span>
                            </button>
                            <button
                                type="button"
                                @click="tab = 'history'"
                                :class="tab === 'history' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600'"
                                class="border-b-2 px-4 py-3 text-sm font-semibold"
                            >
                                Riwayat
                            </button>
                        </div>

                        <!-- Posisi Aktif -->
                        <div x-show="tab === 'active'" class="divide-y divide-slate-100">
                            <template x-if="trades.length === 0">
                                <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                                    <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.306a11.95 11.95 0 015.814-5.518l2.74-1.22" /></svg>
                                    <p class="text-sm text-slate-400">Tidak ada posisi aktif saat ini.</p>
                                </div>
                            </template>
                            <template x-for="trade in trades" :key="trade.id">
                                <div class="px-5 py-4" x-data="countdown(trade.expires_at, trade.id)" x-init="start()">
                                    <!-- Header: Side + Pair + Countdown -->
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-full" :class="trade.side === 'up' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600'">
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                                    <path x-show="trade.side === 'up'" stroke-linecap="round" stroke-linejoin="round" d="M8 19V5m0 0l-5 5m5-5l5 5" />
                                                    <path x-show="trade.side === 'down'" stroke-linecap="round" stroke-linejoin="round" d="M8 5v14m0 0l-5-5m5 5l5-5" />
                                                </svg>
                                            </span>
                                            @foreach ($symbols as $s)
                                                <template x-if="pairSymbol(trade.pair) === '{{ $s }}'">
                                                    <x-coin-logo :symbol="$s" size="h-9 w-9" />
                                                </template>
                                            @endforeach
                                            <div>
                                                <p class="text-sm font-semibold" :class="trade.side === 'up' ? 'text-emerald-600' : 'text-red-600'" x-text="trade.pair + ' · ' + (trade.side === 'up' ? 'NAIK' : 'TURUN')"></p>
                                                <p class="mt-0.5 text-xs text-slate-400">
                                                    <span x-text="trade.amount.toFixed(2)"></span> USDT
                                                </p>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="remaining"></p>
                                            <p class="text-[11px] text-slate-400">sisa waktu</p>
                                        </div>
                                    </div>

                                    <!-- Price info + P/L -->
                                    <div class="mt-3 grid grid-cols-3 gap-3 rounded-lg bg-slate-50 p-3">
                                        <div>
                                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">Entry Price</p>
                                            <p class="mt-1 font-mono text-xs font-semibold text-slate-600" x-text="trade.entry_price.toFixed(2)"></p>
                                        </div>
                                        <div>
                                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">Current Price</p>
                                            <p class="mt-1 font-mono text-xs font-semibold text-[#06142F]" x-text="$parent.getCurrentPrice(trade.pair).toFixed(2)"></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">P/L</p>
                                            <p 
                                                class="mt-1 font-mono text-xs font-bold tabular-nums"
                                                :class="$parent.calculatePL(trade.side, trade.entry_price, $parent.getCurrentPrice(trade.pair)) >= 0 ? 'text-emerald-600' : 'text-red-600'"
                                                x-text="($parent.calculatePL(trade.side, trade.entry_price, $parent.getCurrentPrice(trade.pair)) >= 0 ? '+' : '') + $parent.calculatePL(trade.side, trade.entry_price, $parent.getCurrentPrice(trade.pair)).toFixed(2) + '%'"
                                            ></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <!-- Riwayat -->
                        <div x-show="tab === 'history'" class="divide-y divide-slate-100">
                            @forelse ($recentSettled as $trade)
                        @php
                            $detail = [
                                'id' => $trade->id,
                                'pair' => $trade->pair,
                                'side' => $trade->side,
                                'amount' => (float) $trade->amount,
                                'entry_price' => (float) $trade->entry_price,
                                'exit_price' => (float) $trade->exit_price,
                                'duration_label' => $durations[$trade->duration_seconds] ?? ($trade->duration_seconds.' detik'),
                                'result' => $trade->result,
                                'payout_status' => $trade->payout_status,
                                'payout_amount' => (float) ($trade->payout_amount ?? 0),
                                'payout_rejection_reason' => $trade->payout_rejection_reason,
                                'opened_at' => $trade->created_at?->translatedFormat('d M Y, H:i'),
                                'settled_at' => $trade->settled_at?->translatedFormat('d M Y, H:i'),
                            ];
                        @endphp
                        <button
                            type="button"
                            @click="openDetail(@js($detail))"
                            class="flex w-full items-center justify-between px-5 py-3.5 text-left transition-colors hover:bg-slate-50"
                        >
                            <div class="flex items-center gap-3">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $trade->side === 'up' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        @if ($trade->side === 'up')
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 19V5m0 0l-5 5m5-5l5 5" />
                                        @else
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 5v14m0 0l-5-5m5 5l5-5" />
                                        @endif
                                    </svg>
                                </span>
                                <x-coin-logo :symbol="$trade->pair" size="h-8 w-8" />
                                <div>
                                    <p class="text-sm font-semibold {{ $trade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ $trade->pair }} &middot; {{ $trade->side === 'up' ? 'NAIK' : 'TURUN' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">
                                        {{ rtrim(rtrim(number_format($trade->amount, 2), '0'), '.') }} USDT @ {{ rtrim(rtrim(number_format($trade->entry_price, 2), '0'), '.') }} &rarr; {{ rtrim(rtrim(number_format($trade->exit_price, 2), '0'), '.') }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="text-right">
                                    <p class="text-sm font-bold tracking-wide {{ match ($trade->result) { 'win' => 'text-emerald-600', 'lose' => 'text-red-600', default => 'text-slate-400' } }}">
                                        {{ match ($trade->result) { 'win' => 'WIN', 'lose' => 'LOSS', default => 'SERI' } }}
                                    </p>

                                    @if ($trade->result === 'win')
                                        <p class="mt-1 text-xs text-slate-400">
                                            @if ($trade->payout_status === 'completed')
                                                +{{ rtrim(rtrim(number_format($trade->payout_amount, 2), '0'), '.') }} USDT
                                            @elseif ($trade->payout_status === 'rejected')
                                                Payout ditolak
                                            @else
                                                Menunggu admin
                                            @endif
                                        </p>
                                    @elseif ($trade->result === 'lose')
                                        <p class="mt-1 text-xs text-slate-400">-{{ rtrim(rtrim(number_format($trade->amount, 2), '0'), '.') }} USDT</p>
                                    @else
                                        <p class="mt-1 text-xs text-slate-400">Dikembalikan (seri)</p>
                                    @endif
                                </div>
                                <svg class="h-4 w-4 shrink-0 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                            </div>
                        </button>
                    @empty
                        <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                            <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <p class="text-sm text-slate-400">Belum ada posisi yang selesai.</p>
                        </div>
                    @endforelse
                        </div>
                    </div>
                </div>

<!-- Right column: payout process tracker, sticky -->
                <div class="lg:col-span-4">
                    <div class="lg:sticky lg:top-20">
                        @if ($pendingPayoutCount > 0)
                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-pause-offscreen>
                                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-semibold text-[#06142F]">Proses Kemenangan</h3>
                                        <span class="inline-flex min-w-[1.5rem] items-center justify-center rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold tabular-nums text-amber-700">
                                            {{ $pendingPayoutCount }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', 'all-payouts')"
                                        class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50"
                                    >
                                        Lihat semua
                                    </button>
                                </div>

                                <div class="flex items-center justify-between bg-slate-50/80 px-4 py-2">
                                    <span class="text-[11px] text-slate-500">Menunggu verifikasi admin</span>
                                    <span class="font-mono text-xs font-bold tabular-nums text-emerald-600">
                                        +{{ rtrim(rtrim(number_format($pendingPayoutTotal, 2), '0'), '.') }} USDT
                                    </span>
                                </div>

                                <ul class="divide-y divide-slate-100">
                                    @foreach ($visiblePayouts as $trade)
                                        <li
                                            x-data="payoutTracker({{ $trade->id }}, @js($trade->payout_status), {{ (float) ($trade->payout_amount ?? 0) }})"
                                            x-show="visible"
                                            x-transition:enter="transition ease-out duration-300"
                                            x-transition:enter-start="opacity-0"
                                            x-transition:enter-end="opacity-100"
                                            class="ft-row-rise relative flex items-center gap-3 px-4 py-3"
                                            style="animation-delay: {{ $loop->index * 90 }}ms"
                                            :class="{ 'ft-row-flash': justPopped }"
                                        >
                                            <span x-show="status === 'pending'" class="pointer-events-none absolute inset-y-0 left-0 w-1/3 overflow-hidden">
                                                <span class="ft-sweep absolute inset-y-0 w-full bg-gradient-to-r from-transparent via-slate-100 to-transparent"></span>
                                            </span>

                                            <span class="relative flex h-2.5 w-2.5 shrink-0">
                                                <span x-show="status === 'pending'" class="ft-glow-pulse absolute -inset-1 rounded-full bg-amber-400/50 blur-sm"></span>
                                                <span x-show="status === 'pending'" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75"></span>
                                                <span
                                                    class="relative inline-flex h-2.5 w-2.5 rounded-full"
                                                    :class="justPopped ? 'ft-badge-pop bg-emerald-500' : (status === 'completed' ? 'bg-emerald-500' : (status === 'rejected' ? 'bg-red-500' : 'bg-amber-500'))"
                                                ></span>
                                            </span>

                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-[11px] font-semibold text-slate-600">
                                                        REF #{{ str_pad((string) $trade->id, 6, '0', STR_PAD_LEFT) }}
                                                    </span>
                                                    <span class="truncate text-[11px] text-slate-400">{{ $trade->pair }}</span>
                                                </div>

                                                <div class="mt-1.5 flex items-center gap-1">
                                                    <span class="h-1 flex-1 rounded-full bg-emerald-400"></span>
                                                    <span
                                                        class="relative h-1 flex-1 overflow-hidden rounded-full transition-colors duration-500"
                                                        :class="status === 'pending' ? 'bg-amber-200 text-amber-500' : 'bg-red-300'"
                                                    >
                                                        <span x-show="status === 'pending'" class="ft-line-flow absolute inset-y-0 left-0"></span>
                                                        <span x-show="status === 'pending'" class="ft-dot-travel pointer-events-none absolute inset-0"><span class="absolute inset-y-0 left-0 my-auto h-1 w-1 rounded-full bg-amber-600"></span></span>
                                                    </span>
                                                    <span
                                                        class="h-1 flex-1 rounded-full transition-colors duration-500"
                                                        :class="status === 'completed' ? 'bg-emerald-400' : 'bg-slate-200'"
                                                    ></span>
                                                </div>

                                                <p
                                                    class="mt-1 truncate text-[10px] font-medium"
                                                    :class="status === 'pending' ? 'ft-text-breathe text-amber-600' : (status === 'rejected' ? 'text-red-600' : 'text-emerald-600')"
                                                    x-text="statusText"
                                                ></p>
                                            </div>

                                            <span
                                                class="shrink-0 font-mono text-sm font-bold tabular-nums text-emerald-600"
                                                :class="{ 'ft-badge-pop': justPopped }"
                                            >
                                                +{{ rtrim(rtrim(number_format((float) ($trade->payout_amount ?? 0), 2), '0'), '.') }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>

                                @if ($hiddenPayoutCount > 0)
                                    <button
                                        type="button"
                                        x-on:click="$dispatch('open-modal', 'all-payouts')"
                                        class="flex w-full items-center justify-center gap-1.5 border-t border-slate-100 bg-slate-50/80 px-4 py-2.5 text-[11px] font-semibold text-slate-600 transition hover:bg-slate-100"
                                    >
                                        +{{ $hiddenPayoutCount }} proses lainnya
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                                    </button>
                                @endif
                            </div>
                        @else
                            <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:block">
                                <div class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                                    <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 013 3h-15a3 3 0 013-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497" /></svg>
                                    <p class="text-xs text-slate-400">Status kemenangan yang menunggu verifikasi admin akan muncul di sini.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            </div>
        </div>

        <div class="mt-6 space-y-6 px-4 pb-12 sm:px-6 lg:px-10">
            <!-- Order ticket: full-width, below active positions & history -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <svg class="h-4 w-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.306a11.95 11.95 0 015.814-5.518l2.74-1.22m0 0l-5.94-2.281m5.94 2.28l-2.28 5.941" /></svg>
                    <h3 class="text-sm font-semibold text-[#06142F]">Buka Posisi Baru</h3>
                </div>

                <form id="fast-trade-form" method="POST" action="{{ route('fast-trading.store') }}" class="grid grid-cols-1 gap-6 p-5 lg:grid-cols-3">
                    @csrf
                    <input type="hidden" name="pair" :value="pair">
                    <input type="hidden" name="side" x-model="side">
                    <input type="hidden" name="duration" x-model="duration">

                    <!-- Inputs -->
                    <div class="space-y-4 lg:col-span-2">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="text-xs font-medium text-slate-600">Aset</label>
                                <div class="relative mt-1" x-data="{ open: false }">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        class="flex w-full items-center gap-2.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                    >
                                        @foreach ($symbols as $s)
                                            <span x-show="symbol === '{{ $s }}'" x-cloak>
                                                <x-coin-logo :symbol="$s" size="h-7 w-7" />
                                            </span>
                                        @endforeach
                                        <span class="font-medium" x-text="symbol + '/USDT'"></span>
                                        <svg class="ml-auto h-4 w-4 text-slate-400 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                    </button>

                                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                                        @foreach ($symbols as $s)
                                            <button
                                                type="button"
                                                @click="symbol = '{{ $s }}'; open = false; loadChartForSymbol()"
                                                class="flex w-full items-center gap-2.5 px-3 py-2 text-left text-sm transition-colors hover:bg-slate-50"
                                            >
                                                <x-coin-logo :symbol="$s" size="h-6 w-6" />
                                                <span class="font-medium text-slate-700">{{ $s }}/USDT</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600">Harga Saat Ini</label>
                                <div class="mt-1 flex h-[42px] items-center rounded-lg bg-slate-50 px-3.5 text-sm text-slate-500">
                                    <span class="font-mono font-semibold tabular-nums text-[#06142F]" x-text="currentPrice + ' USDT'"></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-slate-600">Prediksi Arah</label>
                            <div class="mt-1 grid grid-cols-2 gap-2">
                                <button type="button" @click="side = 'up'" :class="side === 'up' ? 'border-emerald-500 bg-emerald-50 text-emerald-600' : 'border-slate-200 text-slate-500 hover:border-emerald-300'" class="rounded-lg border py-2.5 text-sm font-semibold transition-colors">
                                    &#9650; Naik (Up)
                                </button>
                                <button type="button" @click="side = 'down'" :class="side === 'down' ? 'border-red-500 bg-red-50 text-red-600' : 'border-slate-200 text-slate-500 hover:border-red-300'" class="rounded-lg border py-2.5 text-sm font-semibold transition-colors">
                                    &#9660; Turun (Down)
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-slate-600">Durasi & Payout</label>
                            <div class="mt-1 grid grid-cols-4 gap-2 sm:grid-cols-8">
                                @foreach ($durations as $seconds => $label)
                                    @php
                                        $payoutPercent = (($payoutMultipliers[$seconds] - 1) * 100);
                                    @endphp
                                    <button
                                        type="button"
                                        @click="duration = {{ $seconds }}"
                                        :class="duration === {{ $seconds }} ? 'bg-blue-600 text-white' : 'border border-slate-200 text-slate-500 hover:border-slate-300'"
                                        class="flex flex-col items-center justify-center rounded-md py-2 text-[11px] font-medium transition-colors"
                                    >
                                        <span class="font-semibold">{{ $label }}</span>
                                        <span class="mt-0.5 text-[10px]" :class="duration === {{ $seconds }} ? 'opacity-90' : 'opacity-70'">{{ $payoutPercent }}%</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-slate-600">Modal (USDT)</label>
                            <input type="hidden" name="amount" :value="amount">
                            <input type="text" :value="amountDisplay" @input="onAmountInput($event)" inputmode="decimal" autocomplete="off" placeholder="0" class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500">
                            <p class="mt-1 text-xs text-slate-400">Minimal {{ $minAmount }} &middot; Maksimal {{ number_format($maxAmount, 0, ',', '.') }} USDT</p>
                        </div>
                    </div>

                    <!-- Summary / CTA -->
                    <div class="flex flex-col justify-between rounded-xl border border-slate-100 bg-slate-50 p-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Ringkasan Posisi</p>
                            <dl class="mt-3 space-y-2 text-sm">
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Pair</dt>
                                    <dd class="font-medium text-[#06142F]" x-text="pair"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Arah</dt>
                                    <dd class="font-semibold" :class="side === 'up' ? 'text-emerald-600' : 'text-red-600'" x-text="side === 'up' ? 'NAIK ▲' : 'TURUN ▼'"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Modal</dt>
                                    <dd class="font-mono font-medium text-[#06142F]" x-text="parseFloat(amount || 0).toFixed(2) + ' USDT'"></dd>
                                </div>
                                <div class="flex items-center justify-between">
                                    <dt class="text-slate-500">Payout</dt>
                                    <dd class="font-semibold text-blue-600" x-text="payoutPercentage + '%'"></dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-4 space-y-2">
                            <div class="rounded-lg border border-emerald-100 bg-emerald-50 p-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-600">Profit Jika Menang</span>
                                    <span class="font-mono text-sm font-bold tabular-nums text-emerald-600" x-text="'+' + potentialProfit + ' USDT'"></span>
                                </div>
                            </div>
                            <div class="rounded-lg border border-blue-100 bg-blue-50 p-3">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-slate-600">Total Return</span>
                                    <span class="font-mono text-sm font-bold tabular-nums text-blue-600" x-text="potentialPayout + ' USDT'"></span>
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            :disabled="!canSubmit"
                            @click="if ('{{ auth()->user()->kyc_status }}' !== 'verified') { $dispatch('open-modal', 'kyc-required'); return; } insufficientBalance ? $dispatch('open-modal', 'insufficient-balance') : $dispatch('open-modal', 'confirm-open-position')"
                            :class="side === 'up' ? 'bg-emerald-600 hover:bg-emerald-500' : 'bg-red-600 hover:bg-red-500'"
                            class="mt-4 w-full rounded-lg py-2.5 text-sm font-semibold text-white shadow-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Buka Posisi
                        </button>

                        <p x-show="insufficientBalance" x-cloak class="mt-2 text-center text-[11px] font-medium text-red-600">
                            Saldo tidak cukup &mdash; tersedia <span x-text="balance.toFixed(2)"></span> USDT
                        </p>

                        <p class="mt-2.5 flex items-center justify-center gap-1.5 text-center text-[11px] text-slate-400">
                            <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" /></svg>
                            Perlu konfirmasi
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <!-- Confirm before opening a position -->
        <x-modal name="confirm-open-position" maxWidth="md" focusable>
            <div class="max-h-[85vh] overflow-y-auto bg-white p-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-amber-50">
                        <svg class="h-5 w-5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" /></svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-[#06142F]">Konfirmasi Buka Posisi</h2>
                        <p class="text-xs text-slate-500">Periksa kembali sebelum melanjutkan</p>
                    </div>
                </div>

                <dl class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-100 bg-slate-50 px-4 text-sm">
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-slate-500">Pair</dt>
                        <dd class="font-semibold text-[#06142F]" x-text="pair"></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-slate-500">Prediksi Arah</dt>
                        <dd class="font-semibold" :class="side === 'up' ? 'text-emerald-600' : 'text-red-600'" x-text="side === 'up' ? 'NAIK ▲' : 'TURUN ▼'"></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-slate-500">Modal</dt>
                        <dd class="font-mono font-semibold tabular-nums text-[#06142F]" x-text="parseFloat(amount || 0).toFixed(2) + ' USDT'"></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-slate-500">Payout</dt>
                        <dd class="font-semibold text-blue-600" x-text="payoutPercentage + '%'"></dd>
                    </div>
                    <div class="flex items-center justify-between py-2.5">
                        <dt class="text-slate-500">Profit Jika Menang</dt>
                        <dd class="font-mono font-semibold tabular-nums text-emerald-600" x-text="'+' + potentialPayout + ' USDT'"></dd>
                    </div>
                </dl>

                <div class="mt-4 overflow-hidden rounded-lg border border-amber-100 bg-amber-50">
                    <div class="flex items-center gap-2 border-b border-amber-100 bg-amber-100/60 px-3.5 py-2">
                        <svg class="h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                        <p class="text-xs font-bold text-amber-800">Panduan Singkat &amp; Peringatan Risiko</p>
                    </div>
                    <ul class="space-y-2 px-3.5 py-3">
                        <li class="flex items-start gap-2 text-xs leading-relaxed text-amber-800">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            Trading ini bersifat spekulatif &amp; berisiko tinggi — modal Anda bisa hilang sepenuhnya jika posisi kalah.
                        </li>
                        <li class="flex items-start gap-2 text-xs leading-relaxed text-amber-800">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Hasil menang/kalah ditentukan otomatis dari pergerakan harga pasar saat posisi berakhir, bukan oleh admin.
                        </li>
                        <li class="flex items-start gap-2 text-xs leading-relaxed text-amber-800">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Kemenangan baru masuk ke wallet setelah diverifikasi admin — pantau progresnya di kartu status.
                        </li>
                        <li class="flex items-start gap-2 text-xs leading-relaxed text-amber-800">
                            <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            Gunakan hanya dana yang siap Anda relakan — jangan trading di luar kemampuan finansial Anda.
                        </li>
                    </ul>
                </div>

                <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Batal
                    </button>
                    <button
                        type="submit"
                        form="fast-trade-form"
                        :class="side === 'up' ? 'bg-emerald-600 hover:bg-emerald-500' : 'bg-red-600 hover:bg-red-500'"
                        class="rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
                    >
                        Ya, Buka Posisi
                    </button>
                </div>
            </div>
        </x-modal>

        <!-- Insufficient balance warning -->
        <x-modal name="insufficient-balance" maxWidth="sm" focusable>
            <div class="bg-white p-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50">
                    <svg class="h-7 w-7 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                </div>

                <h2 class="mt-4 text-base font-bold text-[#06142F]">Saldo Tidak Mencukupi</h2>

                <p class="mt-2 text-sm leading-relaxed text-slate-500">
                    Modal <span class="font-semibold text-[#06142F]" x-text="parseFloat(amount || 0).toFixed(2) + ' USDT'"></span>
                    melebihi saldo USDT Anda saat ini
                    (<span class="font-semibold text-[#06142F]" x-text="balance.toFixed(2) + ' USDT'"></span>).
                    Silakan top up saldo terlebih dahulu sebelum membuka posisi.
                </p>

                <div class="mt-5 flex flex-col gap-2.5">
                    <a href="{{ route('deposits.index') }}" class="w-full rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500">
                        Top Up Saldo Sekarang
                    </a>
                    <button type="button" x-on:click="$dispatch('close')" class="w-full rounded-lg border border-slate-200 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                        Tutup
                    </button>
                </div>
            </div>
        </x-modal>

        <!-- Trade detail popup -->
        <x-modal name="trade-detail" maxWidth="md" focusable>
            <template x-if="selectedTrade">
                <div class="max-h-[85vh] overflow-y-auto bg-white">
                    <div
                        class="flex items-center justify-between px-6 py-5"
                        :class="{
                            'bg-gradient-to-br from-emerald-50 to-transparent': selectedTrade.result === 'win',
                            'bg-gradient-to-br from-red-50 to-transparent': selectedTrade.result === 'lose',
                            'bg-gradient-to-br from-slate-100 to-transparent': selectedTrade.result === 'draw',
                        }"
                    >
                        <div>
                            <p class="font-mono text-[11px] tracking-wide text-slate-400" x-text="'REF #' + String(selectedTrade.id).padStart(6, '0')"></p>
                            <p class="mt-0.5 text-lg font-bold" :class="{ 'text-emerald-600': selectedTrade.result === 'win', 'text-red-600': selectedTrade.result === 'lose', 'text-slate-500': selectedTrade.result === 'draw' }" x-text="selectedTrade.result === 'win' ? 'WIN' : (selectedTrade.result === 'lose' ? 'LOSS' : 'SERI')"></p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-full" :class="{ 'bg-emerald-50': selectedTrade.result === 'win', 'bg-red-50': selectedTrade.result === 'lose', 'bg-slate-100': selectedTrade.result === 'draw' }">
                            <svg x-show="selectedTrade.result === 'win'" class="h-6 w-6 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                            <svg x-show="selectedTrade.result === 'lose'" class="h-6 w-6 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            <svg x-show="selectedTrade.result === 'draw'" class="h-6 w-6 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M18 12H6" /></svg>
                        </div>
                    </div>

                    <div class="space-y-4 px-6 pb-6">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Pair</p>
                                <p class="mt-0.5 text-sm font-semibold text-[#06142F]" x-text="selectedTrade.pair"></p>
                            </div>
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Prediksi Arah</p>
                                <p class="mt-0.5 text-sm font-semibold" :class="selectedTrade.side === 'up' ? 'text-emerald-600' : 'text-red-600'" x-text="selectedTrade.side === 'up' ? 'NAIK ▲' : 'TURUN ▼'"></p>
                            </div>
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Harga Masuk</p>
                                <p class="mt-0.5 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="selectedTrade.entry_price.toFixed(2)"></p>
                            </div>
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Harga Keluar</p>
                                <p class="mt-0.5 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="selectedTrade.exit_price.toFixed(2)"></p>
                            </div>
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Modal</p>
                                <p class="mt-0.5 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="selectedTrade.amount.toFixed(2) + ' USDT'"></p>
                            </div>
                            <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-3">
                                <p class="text-[11px] text-slate-400">Durasi</p>
                                <p class="mt-0.5 text-sm font-semibold text-[#06142F]" x-text="selectedTrade.duration_label"></p>
                            </div>
                        </div>

                        <div
                            class="rounded-lg border px-3.5 py-3"
                            :class="{
                                'border-emerald-100 bg-emerald-50': selectedTrade.result === 'win' && selectedTrade.payout_status === 'completed',
                                'border-amber-100 bg-amber-50': selectedTrade.result === 'win' && selectedTrade.payout_status === 'pending',
                                'border-red-100 bg-red-50': selectedTrade.result === 'win' && selectedTrade.payout_status === 'rejected',
                                'border-slate-100 bg-slate-50': selectedTrade.result !== 'win',
                            }"
                        >
                            <p class="text-[11px] font-semibold uppercase tracking-wide" :class="{
                                'text-emerald-600': selectedTrade.result === 'win' && selectedTrade.payout_status === 'completed',
                                'text-amber-600': selectedTrade.result === 'win' && selectedTrade.payout_status === 'pending',
                                'text-red-600': selectedTrade.result === 'win' && selectedTrade.payout_status === 'rejected',
                                'text-slate-500': selectedTrade.result !== 'win',
                            }">Ringkasan Hasil</p>
                            <template x-if="selectedTrade.result === 'win' && selectedTrade.payout_status === 'completed'">
                                <p class="mt-1 text-sm font-bold tabular-nums text-emerald-600" x-text="'+' + selectedTrade.payout_amount.toFixed(2) + ' USDT masuk wallet'"></p>
                            </template>
                            <template x-if="selectedTrade.result === 'win' && selectedTrade.payout_status === 'pending'">
                                <p class="mt-1 text-sm font-medium text-amber-600">Menunggu verifikasi admin untuk pencairan.</p>
                            </template>
                            <template x-if="selectedTrade.result === 'win' && selectedTrade.payout_status === 'rejected'">
                                <div>
                                    <p class="mt-1 text-sm font-medium text-red-600">Payout ditolak oleh admin.</p>
                                    <p class="mt-1 text-xs text-red-500" x-show="selectedTrade.payout_rejection_reason" x-text="'Alasan: ' + selectedTrade.payout_rejection_reason"></p>
                                </div>
                            </template>
                            <template x-if="selectedTrade.result === 'lose'">
                                <p class="mt-1 text-sm font-bold tabular-nums text-red-600" x-text="'-' + selectedTrade.amount.toFixed(2) + ' USDT (modal hangus)'"></p>
                            </template>
                            <template x-if="selectedTrade.result === 'draw'">
                                <p class="mt-1 text-sm font-medium text-slate-600">Seri — modal dikembalikan penuh.</p>
                            </template>
                        </div>

                        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400">
                            <span x-text="'Dibuka: ' + (selectedTrade.opened_at || '-')"></span>
                            <span x-text="'Selesai: ' + (selectedTrade.settled_at || '-')"></span>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 px-6 py-4">
                        <button type="button" x-on:click="$dispatch('close')" class="w-full rounded-lg border border-slate-200 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </x-modal>

        <!-- Full pending-payout list. Only the newest few get a live tracker
             card on the page; every pending win is still listed here as a
             compact row, so nothing is hidden and the page stops growing. -->
        <x-modal name="all-payouts" maxWidth="lg">
            <div class="flex max-h-[85vh] flex-col bg-white">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                    <div>
                        <h2 class="text-base font-bold text-[#06142F]">Semua Proses Kemenangan</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $pendingPayoutCount }} kemenangan menunggu verifikasi admin.
                        </p>
                    </div>
                    <button type="button" x-on:click="$dispatch('close')" class="shrink-0 rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-6 py-4">
                    <ul
                        class="divide-y divide-slate-100"
                        x-data="{ loaded: false, loading: false, failed: false, html: '' }"
                        x-on:open-modal.window="
                            if ($event.detail !== 'all-payouts' || loaded || loading) return;
                            loading = true; failed = false;
                            fetch(@js(route('fast-trading.payouts.pending')), { headers: { Accept: 'text/html' } })
                                .then((r) => (r.ok ? r.text() : Promise.reject()))
                                .then((t) => { html = t; loaded = true; })
                                .catch(() => { failed = true; })
                                .finally(() => { loading = false; });
                        "
                        x-html="loaded ? html : (loading ? '<li class=&quot;py-6 text-center text-xs text-slate-400&quot;>Memuat…</li>' : (failed ? '<li class=&quot;py-6 text-center text-xs text-slate-400&quot;>Gagal memuat daftar. Tutup lalu buka lagi untuk mencoba ulang.</li>' : ''))"
                    ></ul>
                </div>

                <div class="border-t border-slate-100 px-6 py-4">
                    <button type="button" x-on:click="$dispatch('close')" class="w-full rounded-lg border border-slate-200 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        Tutup
                    </button>
                </div>
            </div>
        </x-modal>
    </div>
@endsection

@section('scripts')
<script>
    function formatAmountDisplay(rawAmount) {
        const [intPart, fracPart] = String(rawAmount || '0').split('.');
        const formattedInt = Number(intPart || '0').toLocaleString('id-ID');

        return fracPart ? `${formattedInt},${fracPart}` : formattedInt;
    }

    /**
     * Order-book levels span BTC at ~86,000 down to SHIB at 0.000018, so the
     * number of decimals cannot be fixed — a hardcoded precision would render
     * SHIB as "0,00". Significant digits handle both ends of that range.
     */
    function groupThousands(digits) {
        return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    /**
     * Order-book levels span BTC at ~86,000 down to SHIB at ~0.000012, so a
     * fixed decimal count hides one end of that range: two decimals renders
     * SHIB as "0,00". Decimals are therefore chosen from the magnitude (a
     * shared budget of ~8 significant digits), and the grouping is applied by
     * hand because toLocaleString needs a fixed fraction length to pad the
     * decimal separator reliably across engines.
     */
    function formatPrice(value) {
        // A missing level must read as "-", not "0" — an order book with real
        // gaps is information, and zeroing it would look like a real price.
        if (value === null || value === undefined || value === '') {
            return '-';
        }

        const number = Number(value);

        if (!Number.isFinite(number)) {
            return '-';
        }

        const absolute = Math.abs(number);

        if (absolute === 0) return '0';

        let decimals;

        if (absolute >= 1) {
            // Whole numbers need no decimals at all ("5" reads better than
            // "5,0000"); everything else under 1000 keeps a few.
            if (Number.isInteger(number)) {
                decimals = 0;
            } else if (absolute < 1000) {
                decimals = 4;
            } else {
                const integerDigits = Math.floor(Math.log10(absolute)) + 1;
                decimals = Math.max(0, 8 - integerDigits);
            }
        } else {
            decimals = Math.max(6, Math.ceil(-Math.log10(absolute)) + 4);
        }

        const [integerPart, fractionPart] = Math.abs(number).toFixed(decimals).split('.');
        const formatted = groupThousands(integerPart) + (fractionPart ? ',' + fractionPart : '');

        return number < 0 ? '-' + formatted : formatted;
    }

    function formatAmount(value) {
        return formatPrice(value);
    }

    /** Alpine helper so the order-book template can format without importing. */
    window.formatPrice = formatPrice;
    window.formatAmount = formatAmount;

    function fastTradingPanel({ prices, initialSymbol, candlesUrl, binanceSymbols, balance, payoutMultipliers, indodaxPairMap, indodaxUsdtPair, smoothLive }) {
        return {
            // `prices` is the REAL market price and the single quote source for
            // this page: the chart header, the trading panel AND the live last
            // candle all read it, so the header number and the last candle can
            // never disagree. No smoothing/sine/interpolation is applied to it.
            prices,
            indodaxPairMap,
            indodaxUsdtPair,
            // The server-side smooth_live_ticks option used to bend the shown
            // price and the last candle with a sine wave. It is deliberately
            // NOT applied on this page any more (prices stay real), so the
            // "indikatif" badge that described it is forced off as well.
            smoothLive: { ...(smoothLive || {}), enabled: false, showBadge: false },
            // Shared live-candle controller (resources/js/live-candle.js).
            liveCandle: null,
            // Browser clock minus server clock (ms), from the candle
            // response's Date header; used to bucket live ticks by server time.
            serverClockOffsetMs: 0,
            symbol: initialSymbol || Object.keys(prices)[0] || '',
            side: 'up',
            duration: {{ array_key_first($durations) }},
            amount: '{{ old('amount', $minAmount) }}',
            amountDisplay: formatAmountDisplay('{{ old('amount', $minAmount) }}'),
            balance,
            binanceSymbols,
            payoutMultipliers,
            chart: null,
            series: null,
            lastCandle: null,
            candlesUrl,
            // 'loading' | 'ready' | 'error' | 'unsupported'
            chartState: 'loading',
            chartMessage: '',
            // Bumped per request so a slow response for a previous symbol or
            // timeframe can never paint over the current selection.
            chartRequestId: 0,
            // Real order book for the selected asset. Seeded server-side, then
            // refetched here whenever the symbol changes — the levels belong to
            // one market, so they must never survive a symbol switch.
            orderBook: {
                symbol: @json($initialOrderBook['symbol'] ?? null),
                pair: @json($initialOrderBook['pair'] ?? ''),
                supported: @json((bool) ($initialOrderBook['supported'] ?? false)),
                stale: @json((bool) ($initialOrderBook['stale'] ?? false)),
                bids: @json($initialOrderBook['bids'] ?? []),
                asks: @json($initialOrderBook['asks'] ?? []),
                bidVolume: @json((float) ($initialOrderBook['bidVolume'] ?? 0)),
                askVolume: @json((float) ($initialOrderBook['askVolume'] ?? 0)),
                bidPressure: @json((float) ($initialOrderBook['bidPressure'] ?? 0)),
                askPressure: @json((float) ($initialOrderBook['askPressure'] ?? 0)),
                spreadPct: @json($initialOrderBook['spreadPct'] ?? null),
                updatedAt: @json((int) ($initialOrderBook['updatedAt'] ?? 0)),
            },
            orderBookLoaded: false,
            orderBookLoading: false,
            orderBookSub: null,
            // Ticks every second so the age label counts up between polls; the
            // poll itself only refetches every 2 seconds.
            /**
             * Per-price animation tokens, keyed `price -> counter`.
             *
             * A CSS animation cannot be "re-fired" by setting the same class
             * again while it is already running, so each detected change bumps
             * a counter and the row's :key includes it — Alpine then rebuilds
             * the element and the animation plays from the start. Storing a
             * boolean instead would only highlight a price the first time it
             * moved, which is exactly the opposite of what is wanted here.
             */
            bookPulse: { bid: {}, ask: {} },
            /**
             * Cumulative per-price counters behind bookPulse. The pulse map is
             * rebuilt every poll (so classes do not outlive their event) while
             * these only ever climb, which is what makes the animation replay on
             * a price that moves on consecutive polls.
             */
            bookTokens: { bid: {}, ask: {} },
            bookTapeCounter: 0,
            /**
             * Previous amounts per `price`, so a change can be classified as an
             * arrival (amount grew), a cancellation (shrank) or the first sight
             * of that price. Null before the first snapshot, so initial paint
             * does not fire twelve "new order" flashes at once.
             */
            bookPrevious: null,
            /**
             * Newest order arrivals, newest first. This is the "pembelian dan
             * penjualan terbaru" readout: a 2s poll gives at best two-second
             * resolution, so these are described as detected changes in the
             * visible ladder, not as exchange trade prints.
             */
            bookTape: [],
            selectedTrade: null,
            timeframe: '1m',
            // Server decides which timeframes are real. Binance's /api/v3/klines covers
            // every interval, so on a Binance-reachable deployment the full set
            // is offered; on an Indodax-only deployment it arrives empty and
            // the chart shows why there is nothing to draw. Never hardcode a
            // timeframe here that the active source cannot fill.
            timeframes: @json($candleTimeframes ?? ['1m', '5m']).map((tf) => ({
                value: tf,
                label: tf,
            })),

            get pair() {
                return this.symbol + '/USDT';
            },

            /**
             * How old the displayed ladder is. Without this a stalled feed is
             * indistinguishable from a live one — both render identical
             * numbers, and only the "Live" badge (which cannot be trusted on its
             * own) suggests anything is wrong.
             */
            get orderBookAge() {
                if (! this.orderBook.updatedAt) return '-';

                const seconds = Math.max(0, Math.floor(Date.now() / 1000) - this.orderBook.updatedAt);

                return seconds < 2 ? 'baru saja' : seconds + ' dtk lalu';
            },

            /** Depth bar width for one row, relative to the deepest level. */
            depthWidth(total, sideVolume) {
                const value = Number(total) || 0;
                const max = Number(sideVolume) || 0;

                if (value <= 0 || max <= 0) return '0';

                return Math.max(3, Math.min(100, (value / max) * 100)).toFixed(1);
            },

            /**
             * Compares the incoming book against the previous one and records
             * what changed, so the view can animate only the rows that moved.
             *
             * The ladder is a live picture, not a trade log: an amount that grew
             * at a price means resting size appeared there, which is an order
             * *placed* rather than an order *filled*. It is reported as such —
             * labelling these "pembelian terjadi" would be a factual error, since
             * a new bid means a buyer is waiting, not that a trade printed.
             */
            trackBookChanges(book) {
                const previous = this.bookPrevious;
                const fired = { bid: {}, ask: {} };
                const entries = [];

                if (previous) {
                    [['bid', book.bids || []], ['ask', book.asks || []]].forEach(([side, levels]) => {
                        levels.forEach((level) => {
                            const before = previous[side][level.price];
                            const amount = Number(level.amount) || 0;
                            const added = before === undefined ? amount : amount - (Number(before) || 0);

                            // A brand new price counts as a full arrival; a shrunk
                            // amount is a cancellation and must not pulse — it
                            // would read as a new order when the opposite is true.
                            if (before === undefined || added > 0) {
                                fired[side][level.price] = true;
                                entries.push({ side, price: level.price, amount: added });
                            }
                        });
                    });
                }

                // The token map accumulates; the class map is rebuilt each poll.
                // Collapsing both into one map would leave classes from earlier
                // polls hanging on rows that have since stopped moving.
                const pulse = { bid: {}, ask: {} };

                ['bid', 'ask'].forEach((side) => {
                    Object.keys(fired[side]).forEach((price) => {
                        this.bookTokens[side][price] = (this.bookTokens[side][price] || 0) + 1;
                        pulse[side][price] = this.bookTokens[side][price];
                    });
                });

                this.bookPulse = pulse;
                this.bookPrevious = {
                    bid: Object.fromEntries((book.bids || []).map((l) => [l.price, l.amount])),
                    ask: Object.fromEntries((book.asks || []).map((l) => [l.price, l.amount])),
                };

                if (entries.length) {
                    // Token from a monotonic counter, not Date.now(), so two
                    // entries created in the same millisecond cannot collide.
                    this.bookTapeCounter = (this.bookTapeCounter || 0) + 1;
                    const token = this.bookTapeCounter;

                    this.bookTape = entries
                        .sort((a, b) => b.amount - a.amount)
                        .slice(0, 4)
                        .map((e) => ({ ...e, token: token + '-' + e.side + '-' + e.price }))
                        .concat(this.bookTape)
                        .slice(0, 8);
                }

                return Object.keys(pulse.bid).length + Object.keys(pulse.ask).length;
            },

            /**
             * Flash class for one row. Green/red for an arrival on that side; a
             * shrinkage gets no flash because a cancellation should not compete
             * for attention with a new order.
             */
            levelFlashClass(level, side) {
                return this.bookPulse[side]?.[level.price] ? 'ob-flash-' + side : '';
            },

            /**
             * Turns the pressure ratio into a sentence. A bare "31.6% / 68.4%"
             * leaves the reader to work out which side is winning; the split is
             * reported as depth *value* over the visible levels, so it is a
             * guide to the visible ladder, not a forecast.
             */
            get pressureVerdict() {
                if (! this.orderBook.bids.length && ! this.orderBook.asks.length) return '';

                const bid = Number(this.orderBook.bidPressure) || 0;
                const spread = this.orderBook.spreadPct;

                const depth = bid >= 60
                    ? 'Pembelian jauh lebih dalam daripada penjualan pada level yang terlihat.'
                    : bid <= 40
                        ? 'Penjualan jauh lebih dalam daripada pembelian pada level yang terlihat.'
                        : 'Keseimbangan antara pembelian dan penjualan cukup seimbang.';

                return depth + (spread !== null && spread !== undefined
                    ? ' Spread ' + formatPrice(spread) + '%.'
                    : '');
            },

            get currentPrice() {
                // Sub-1 USDT assets (SHIB ~0.0000034) need more than 2 decimals,
                // or the header and panel read "0.00".
                const n = Number(this.prices[this.symbol]) || 0;
                return n > 0 && n < 1
                    ? n.toFixed(Math.min(10, Math.ceil(-Math.log10(n)) + 3))
                    : n.toFixed(2);
            },

            get payoutMultiplier() {
                return this.payoutMultipliers[this.duration] || {{ $payoutMultiplier }};
            },

            get payoutPercentage() {
                const multiplier = this.payoutMultiplier;
                return ((multiplier - 1) * 100).toFixed(1);
            },

            get potentialPayout() {
                const amt = parseFloat(this.amount) || 0;
                return (amt * this.payoutMultiplier).toFixed(2);
            },

            get potentialProfit() {
                const amt = parseFloat(this.amount) || 0;
                return (amt * (this.payoutMultiplier - 1)).toFixed(2);
            },

            get canSubmit() {
                const amt = parseFloat(this.amount);
                return !isNaN(amt) && amt >= {{ $minAmount }} && amt <= {{ $maxAmount }};
            },

            get insufficientBalance() {
                const amt = parseFloat(this.amount);
                return !isNaN(amt) && amt > this.balance;
            },

            // Shows the modal amount with Indonesian thousands separators
            // ("10.000") as the user types, while `amount` stays the plain
            // dot-decimal string the server validates and debits.
            onAmountInput(event) {
                const cleaned = event.target.value.replace(/[^\d,]/g, '');

                if (cleaned === '') {
                    this.amount = '';
                    this.amountDisplay = '';
                    event.target.value = '';
                    return;
                }

                const [intRaw, ...fracParts] = cleaned.split(',');
                const intPart = intRaw.replace(/^0+(?=\d)/, '') || '0';
                const fracPart = fracParts.length ? fracParts.join('').slice(0, 8) : null;

                this.amount = fracPart !== null ? `${intPart}.${fracPart}` : intPart;
                this.amountDisplay = fracPart !== null
                    ? `${Number(intPart).toLocaleString('id-ID')},${fracPart}`
                    : Number(intPart).toLocaleString('id-ID');

                event.target.value = this.amountDisplay;
            },

            init() {
                // Never leave the selection on a timeframe the active source
                // cannot fill: loadChart() would then request a series that is
                // guaranteed to come back empty.
                if (!this.timeframes.some((tf) => tf.value === this.timeframe)) {
                    this.timeframe = this.timeframes[0]?.value ?? this.timeframe;
                }

                // Each price source is independent and none of them is allowed
                // to take the chart down with it. This is not theoretical:
                // startIndodaxTicks() calls window.startIndodaxLiveTicks(),
                // which only exists once the JS bundle is rebuilt. Against a
                // stale bundle that threw a TypeError straight out of init()
                // and the chart — rendered on the line after — never appeared
                // at all. Each source is therefore isolated, so a missing
                // helper, a blocked socket, or a bad payload degrades that one
                // source only.
                const safely = (label, fn) => {
                    try {
                        fn();
                    } catch (e) {
                        console.error(`Fast Trading: ${label} failed to start:`, e);
                    }
                };

                safely('live polling', () => this.startLivePolling());
                safely('Coinbase live prices', () => this.startLiveTrades());
                safely('Indodax live ticks', () => this.startIndodaxTicks());
                safely('live candle', () => this.startLiveCandle());
                // Seeded server-side already; this starts the live refresh.
                safely('order book', () => this.startOrderBookPolling());

                // Candles are fetched after first paint rather than rendered
                // server-side, so a slow or unreachable upstream can only
                // delay the chart, never the page.
                safely('chart', () => this.loadChart());
            },

            destroyChart() {
                // Before chart removal: it unsubscribes from the time scale.
                this.liveCandle?.dispose();
                this.liveCandle = null;

                if (this.chart) {
                    // dispose() also drops the chart's theme listener (a plain
                    // chart.remove() leaked one per symbol/timeframe switch).
                    (this.chartHandle?.dispose ?? (() => this.chart.remove()))();
                    this.chartHandle = null;
                    this.chart = null;
                    this.series = null;
                    this.lastCandle = null;
                }
            },

            renderChart(candles) {
                this.destroyChart();

                // renderCandleChart cannot plot nothing, and the old fallback
                // invented candles in this exact spot — never fabricate one.
                if (!candles || candles.length === 0) {
                    this.chartState = 'error';
                    return;
                }

                const handle = window.renderCandleChart(this.$refs.chart, candles, 'dark');
                const { chart, series } = handle;
                this.chartHandle = handle;
                this.chart = chart;
                this.series = series;
                this.lastCandle = candles[candles.length - 1];
                // Absent only on a bundle built before live-candle.js existed;
                // the chart then simply stays static instead of breaking.
                this.liveCandle = window.createLiveCandle?.({
                    chart,
                    series,
                    candles,
                    timeframe: this.timeframe,
                    host: this.$refs.chart,
                    serverClockOffsetMs: this.serverClockOffsetMs,
                }) ?? null;
                this.liveCandle?.push(this.prices[this.symbol]);
            },

            loadChartForSymbol() {
                // Clear immediately so the previous market's levels are never
                // shown under the newly selected asset while the fetch lands.
                // `supported` deliberately resets to false: until the new market
                // answers, the panel must not claim to know whether it has a book.
                this.orderBook = {
                    symbol: this.symbol,
                    pair: '',
                    supported: false,
                    stale: false,
                    bids: [],
                    asks: [],
                    bidVolume: 0,
                    askVolume: 0,
                    bidPressure: 0,
                    askPressure: 0,
                    spreadPct: null,
                    updatedAt: 0,
                };
                // Animation state belongs to one market; it must not leak into
                // the next one or the first ETH poll flashes every row.
                this.bookPulse = { bid: {}, ask: {} };
                this.bookTokens = { bid: {}, ask: {} };
                this.bookPrevious = null;
                this.bookTape = [];
                this.orderBookLoaded = false;
                this.orderBookLoading = true;
                this.loadChart();
                this.startOrderBookPolling();
            },

            startOrderBookPolling() {
                // One subscription on the shared page poller (2s, paused while
                // the tab is hidden, backs off on errors) instead of a private
                // setInterval. Re-subscribing on symbol change drops the old
                // market's feed. The old 1s "age clock" interval was a no-op
                // (it ran an empty function) and is gone.
                this.orderBookSub?.stop();

                const symbol = this.symbol;

                this.orderBookSub = window.livePoller.subscribe(
                    `{{ url('/market') }}/${symbol}/order-book?limit=12`,
                    (data) => this.applyOrderBook(symbol, data),
                    { intervalMs: 2000, onError: () => this.orderBookFailed(symbol) },
                );
            },

            loadOrderBook() {
                this.orderBookSub?.refresh();
            },

            applyOrderBook(symbol, data) {
                // Drop a response that arrived after the user switched
                // assets — otherwise BTC's ladder could land on top of
                // the ETH panel.
                if (!data || symbol !== this.symbol) return;

                const previousSymbol = this.orderBook.symbol;

                this.orderBook = { ...this.orderBook, ...data.order_book };

                // Switching assets resets the baseline: without this,
                // ETH's first snapshot would be diffed against BTC's
                // prices and every level would look like a new order.
                if (previousSymbol !== this.orderBook.symbol) {
                    this.bookPrevious = null;
                    this.bookPulse = { bid: {}, ask: {} };
                    this.bookTokens = { bid: {}, ask: {} };
                    this.bookTape = [];
                    this.orderBookLoaded = true;
                    this.orderBookLoading = false;

                    return;
                }

                this.trackBookChanges(data.order_book);
                this.orderBookLoaded = true;
                this.orderBookLoading = false;
            },

            orderBookFailed(symbol) {
                if (symbol !== this.symbol) return;

                // Keep whatever ladder is already on screen and label it
                // stale. Blanking it here would be the same bug the panel
                // originally had: one dropped request replaced real data
                // with an error message.
                this.orderBook = {
                    ...this.orderBook,
                    stale: this.orderBook.bids.length > 0 || this.orderBook.asks.length > 0,
                };
                this.orderBookLoaded = true;
                this.orderBookLoading = false;
            },

            setTimeframe(tf) {
                this.timeframe = tf;
                this.loadChart();
            },

            loadChart() {
                const symbol = this.symbol;
                const timeframe = this.timeframe;
                const requestId = ++this.chartRequestId;
                const failed = (message) => {
                    if (requestId !== this.chartRequestId) return;
                    this.destroyChart();
                    this.chartMessage = message;
                    this.chartState = 'error';
                };

                // Never leave the previous asset's or timeframe's bars on screen
                // under the new selection while the request is in flight.
                this.destroyChart();

                if (!symbol || !this.binanceSymbols.includes(symbol)) {
                    this.chartState = 'unsupported';
                    return;
                }

                if (this.timeframes.length === 0) {
                    failed('Sumber data candle (Binance) dinonaktifkan di server, jadi grafik tidak ditampilkan. Harga di panel trading tetap real dan berjalan normal.');
                    return;
                }

                this.chartState = 'loading';

                const controller = typeof AbortController === 'function' ? new AbortController() : null;
                const abortTimer = controller ? setTimeout(() => controller.abort(), 15000) : null;
                // Timeframe is sent verbatim: '1m' (minute) and '1M' (month)
                // must reach the server as distinct values.
                const url = `${this.candlesUrl}/${encodeURIComponent(symbol)}?tf=${encodeURIComponent(timeframe)}`;

                // The chart library is a lazily loaded chunk; download it in
                // parallel with the candles instead of after them.
                const library = window.loadCharts ? window.loadCharts() : Promise.resolve();

                fetch(url, { headers: { Accept: 'application/json' }, signal: controller?.signal })
                    .then((r) => {
                        const serverDate = Date.parse(r.headers.get('Date') || '');
                        if (Number.isFinite(serverDate)) this.serverClockOffsetMs = Date.now() - serverDate;
                        return r.json().catch(() => null).then((data) => ({ ok: r.ok, data }));
                    })
                    .then((result) => library.then(() => result))
                    .then(({ ok, data }) => {
                        if (requestId !== this.chartRequestId) return;

                        if (data?.status === 'unsupported') {
                            this.chartState = 'unsupported';
                            return;
                        }

                        if (!ok || !data || data.status !== 'ok' || !Array.isArray(data.candles) || data.candles.length === 0) {
                            failed('Sumber data OHLC tidak dapat dihubungi saat ini, jadi grafik tidak ditampilkan. Harga di panel trading tetap real dan berjalan normal.');
                            return;
                        }

                        try {
                            this.renderChart(data.candles);
                            this.chartState = 'ready';
                        } catch (e) {
                            console.error('Fast Trading chart failed to render:', e);
                            failed('Grafik gagal digambar di browser. Muat ulang halaman atau coba lagi.');
                        }
                    })
                    .catch(() => failed('Sumber data OHLC tidak dapat dihubungi saat ini, jadi grafik tidak ditampilkan. Harga di panel trading tetap real dan berjalan normal.'))
                    .finally(() => abortTimer && clearTimeout(abortTimer));
            },

            startLivePolling() {
                window.startPolling(@json(route('market.quotes')), (data) => {
                    const updated = { ...this.prices };
                    data.quotes.forEach((q) => {
                        updated[q.symbol] = q.price;
                    });
                    this.prices = updated;
                }, @json($livePollIntervalMs), { hiddenIntervalMs: null }); // market data: paused while the tab is hidden
            },

            // Live last candle. Every price source (REST poll, Binance WS,
            // Indodax WS) writes only `prices`; the same real value that
            // currentPrice shows is pushed to the shared live-candle module,
            // which throttles renders and owns the cosmetic pulse.
            startLiveCandle() {
                this.$watch('prices', () => this.liveCandle?.push(this.prices[this.symbol]));
            },

            // Direct Indodax WebSocket: delivers a real trade in well under a
            // second instead of waiting for the REST poll. Deliberately writes
            // only to `prices` — startLiveCandle() pushes it onto the chart.
            startIndodaxTicks() {
                // Explicit guard: this helper lives in app.js, so it is absent
                // whenever the bundle is older than that function. Bail quietly
                // — REST polling already covers the same prices.
                if (typeof window.startIndodaxLiveTicks !== 'function') return;

                if (!this.indodaxPairMap) return;

                const meta = (name) => {
                    const el = document.querySelector(
                        `meta[name="${name}"]`,
                    );
                    return el ? el.content : '';
                };

                window.startIndodaxLiveTicks(
                    this.indodaxPairMap,
                    this.indodaxUsdtPair,
                    {
                        url: meta('indodax-ws-url'),
                        token: meta('indodax-ws-token'),
                    },
                    (symbol, price) => {
                        this.prices = { ...this.prices, [symbol]: price };
                    },
                );
            },

            startLiveTrades() {
                // The shared Coinbase ticker socket can push several updates a
                // second for BTC, and each assignment to `prices` re-runs every Alpine
                // effect reading it. Keep only the latest price per symbol and
                // apply them once per animation frame (at most ~60/s, and not
                // at all while the tab is hidden: rAF pauses there).
                let pending = null;
                let frame = 0;

                if (typeof window.startLivePrices !== 'function') return;

                window.startLivePrices(Object.keys(this.prices), (symbol, price) => {
                    (pending ??= {})[symbol] = price;

                    if (frame) return;

                    frame = requestAnimationFrame(() => {
                        frame = 0;
                        const batch = pending;
                        pending = null;
                        if (batch) this.prices = { ...this.prices, ...batch };
                    });
                });
            },

            openDetail(trade) {
                this.selectedTrade = trade;
                this.$dispatch('open-modal', 'trade-detail');
            },
        };
    }

    /**
     * One batched status poll for every payout card and expired countdown on
     * the page (GET /fast-trading/statuses?ids=...), on the shared page poller.
     *
     * Previously each card ran its own 2s setInterval — and because the cards
     * also had x-init="init()" on top of Alpine's automatic init(), each card
     * ran TWO. With 3 visible cards that measured 180 requests/min, forever,
     * even in a background tab. Now: one request every 5s while any payout is
     * pending (2s while a position is waiting to settle), paused when the tab
     * is hidden, and each card unsubscribes as soon as its status is final.
     */
    const fastTradeStatusHub = (() => {
        const subs = new Map(); // tradeId -> Set<{ fn, fast }>
        let handle = null;
        let currentKey = '';

        function sync() {
            const ids = [...subs.keys()].sort((x, y) => x - y);
            const fast = [...subs.values()].some((set) => [...set].some((s) => s.fast));
            const key = ids.length ? `${ids.join(',')}|${fast ? 'fast' : 'slow'}` : '';

            if (key === currentKey) return;
            currentKey = key;

            handle?.stop();
            handle = null;

            if (!ids.length) return;

            handle = window.livePoller.subscribe(
                `{{ route('fast-trading.statuses') }}?ids=${ids.join(',')}`,
                (data) => {
                    for (const [id, set] of [...subs]) {
                        const trade = data?.trades?.[id];
                        if (trade) [...set].forEach((s) => s.fn(trade));
                    }
                },
                { intervalMs: fast ? 2000 : 5000 },
            );
        }

        return {
            watch(tradeId, fn, { fast = false } = {}) {
                const id = Number(tradeId);
                const entry = { fn, fast };

                if (!subs.has(id)) subs.set(id, new Set());
                subs.get(id).add(entry);
                sync();

                return () => {
                    const set = subs.get(id);
                    if (!set) return;
                    set.delete(entry);
                    if (set.size === 0) subs.delete(id);
                    sync();
                };
            },
        };
    })();

    function payoutTracker(tradeId, initialStatus, initialAmount) {
        return {
            status: initialStatus,
            amount: initialAmount,
            justPopped: false,
            visible: false,
            unwatch: null,

            get statusText() {
                if (this.status === 'pending') return 'Memproses hasil kemenangan...';
                if (this.status === 'rejected') return 'Payout ditolak';
                return 'Dana telah masuk wallet';
            },

            // Called once by Alpine (no x-init on the element — that ran it twice).
            init() {
                requestAnimationFrame(() => { this.visible = true; });

                if (this.status === 'pending') {
                    this.unwatch = fastTradeStatusHub.watch(tradeId, (data) => this.apply(data));
                }
            },

            destroy() {
                this.unwatch?.();
                this.unwatch = null;
            },

            apply(data) {
                if (!data || data.payout_status === 'pending') return;

                // Final status: stop polling for this card.
                this.destroy();
                this.status = data.payout_status;
                this.amount = data.payout_amount;

                if (data.payout_status === 'completed') {
                    // Long enough for the row flash (1.6s) and the dot
                    // pop to finish, rather than cutting them off
                    // halfway and looking like a glitch.
                    this.justPopped = true;
                    setTimeout(() => { this.justPopped = false; }, 1700);
                }
            },
        };
    }

/**
 * Live countdown for one open position.
 *
 * On expiry this does NOT reload blindly. Settlement can be legitimately
 * deferred (FastTradingService::settle() refuses to guess an exit price while
 * the exchange is unreadable), so a blind reload produced an infinite
 * ~1.5s reload loop for the entire grace window — hammering the server during
 * an outage. Instead it polls the status endpoint and only reloads once the
 * trade is genuinely settled.
 */
function countdown(expiresAt, tradeId) {
    return {
        remaining: '--:--',
        stopClock: null,
        unwatch: null,

        start() {
            this.tick();
            // Shared 1s clock (one timer for every countdown on the page,
            // paused with the tab) instead of a setInterval per position.
            if (!this.unwatch) this.stopClock = window.sharedClock.subscribe(() => this.tick());
        },

        destroy() {
            this.stopClock?.();
            this.stopClock = null;
            this.unwatch?.();
            this.unwatch = null;
        },

        tick() {
            const diff = expiresAt - Math.floor(Date.now() / 1000);

            if (diff > 0) {
                const days = Math.floor(diff / 86400);
                const hours = Math.floor((diff % 86400) / 3600);
                const minutes = Math.floor((diff % 3600) / 60);
                const seconds = diff % 60;

                if (days > 0) {
                    this.remaining = `${days}h ${hours}j ${minutes.toString().padStart(2, '0')}m`;
                } else if (hours > 0) {
                    this.remaining = `${hours}j ${minutes.toString().padStart(2, '0')}m ${seconds.toString().padStart(2, '0')}d`;
                } else {
                    this.remaining = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                }

                return;
            }

            this.stopClock?.();
            this.stopClock = null;
            this.waitForSettlement();
        },

        waitForSettlement() {
            if (this.unwatch) return;

            const startedAt = Date.now();

            this.remaining = 'Menyelesaikan...';

            // Polled only after expires_at, every 2s via the batched hub, and
            // stopped (page reload) once the server reports it settled.
            this.unwatch = fastTradeStatusHub.watch(tradeId, (data) => {
                if (data.status === 'settled') {
                    this.destroy();
                    window.location.reload();

                    return;
                }

                // Still open. Settlement is being deferred, which means the
                // exchange price is unreadable right now — say so instead of
                // spinning silently.
                if (Date.now() - startedAt >= 4000) {
                    this.remaining = 'Menunggu data pasar';
                }
            }, { fast: true });
        },
    };
}
</script>
@endsection
