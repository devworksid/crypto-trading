@extends('layouts.users')

@section('title', $pair . ' · Trading Spot')

@section('content')
    <div
        x-data="tradePanel({
            pair: @js($pair),
            symbol: @js($symbol),
            price: @js($quote['price']),
            baseBalance: @js((float) $baseBalance),
            quoteBalance: @js((float) $quoteBalance),
            isBinanceSymbol: @js($isBinanceSymbol),
        })"
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-16 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-10 lg:pb-24">
                <div>
                    <p class="mb-2 flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-blue-300">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.306a11.95 11.95 0 015.814-5.518l2.74-1.22m0 0l-5.94-2.281m5.94 2.28l-2.28 5.941" /></svg>
                            Trading Spot
                        </p>
                        <div class="flex items-center gap-3">
                            <x-coin-logo :symbol="$symbol" size="h-10 w-10" />
                            <div>
                                <div class="flex items-center gap-2">
                                    <h2 class="text-lg font-bold tracking-tight text-white">{{ $quote['name'] }}</h2>
                                    <span class="rounded-md bg-white/10 px-2 py-0.5 text-xs font-semibold text-slate-200">{{ $symbol }}</span>
                                    <span class="relative flex h-2 w-2" title="Live">
                                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                                        <span class="relative inline-flex h-2 w-2 rounded-full bg-green-400"></span>
                                    </span>
                                </div>
                                <div class="mt-1 flex items-baseline gap-2">
                                    <span class="font-mono text-2xl font-bold tabular-nums text-white" x-text="price.toFixed(2)">{{ number_format($quote['price'], 2) }}</span>
                                    <span class="text-sm text-slate-400">USDT</span>
                                    <span
                                        class="flex items-center gap-0.5 text-sm font-semibold tabular-nums"
                                        :class="change24h >= 0 ? 'text-emerald-400' : 'text-red-400'"
                                    >
                                        <span x-text="change24h >= 0 ? '▲' : '▼'"></span>
                                        <span x-text="(change24h >= 0 ? '+' : '') + change24h.toFixed(2) + '%'">{{ $quote['change_24h'] >= 0 ? '+' : '' }}{{ number_format($quote['change_24h'], 2) }}%</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <nav aria-label="Breadcrumb" class="mt-5 flex items-center gap-1.5 text-xs">
                        <a href="{{ route('market.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Market</a>
                        <span class="text-slate-500">&gt;</span>
                        <span class="font-medium text-slate-300">{{ $pair }}</span>
                    </nav>
                </div>

            <!-- Floating Stats Row (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3 sm:gap-6 sm:p-5">
                    <div>
                        <p class="text-xs font-medium text-slate-500">24h Tertinggi</p>
                        <p class="mt-1 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="high24h.toFixed(2)">{{ number_format($quote['high_24h'], 2) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">24h Terendah</p>
                        <p class="mt-1 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="low24h.toFixed(2)">{{ number_format($quote['low_24h'], 2) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-slate-500">Volume (24h)</p>
                        <p class="mt-1 font-mono text-sm font-semibold tabular-nums text-[#06142F]" x-text="Math.round(volume24h).toLocaleString('en-US')">{{ number_format($quote['volume_24h']) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 pb-12 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Chart -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Grafik Harga</h3>
                        <div class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-0.5">
                            @foreach ($timeframes as $tf)
                                <button
                                    type="button"
                                    @click="setTimeframe('{{ $tf }}')"
                                    :class="timeframe === '{{ $tf }}' ? 'bg-white text-[#06142F] shadow-sm' : 'text-slate-500 hover:text-[#06142F]'"
                                    class="rounded-md px-2.5 py-1 text-xs font-semibold uppercase transition-colors"
                                >
                                    {{ str_replace('mo', 'M', $tf) }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div
                        x-ref="chart"
                        wire:ignore
                        class="h-[420px] w-full p-2"
                        x-init="initChart($refs.chart, @js($candles))"
                    ></div>
                </div>

                <!-- Order Panel -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex border-b border-slate-100">
                        <button
                            type="button"
                            @click="side = 'buy'"
                            :class="side === 'buy' ? 'border-b-2 border-emerald-600 text-emerald-600' : 'text-slate-400 hover:text-slate-600'"
                            class="flex-1 py-3 text-sm font-semibold transition-colors"
                        >
                            Buy <span class="font-normal text-slate-400">(Beli)</span>
                        </button>
                        <button
                            type="button"
                            @click="side = 'sell'"
                            :class="side === 'sell' ? 'border-b-2 border-red-600 text-red-600' : 'text-slate-400 hover:text-slate-600'"
                            class="flex-1 py-3 text-sm font-semibold transition-colors"
                        >
                            Sell <span class="font-normal text-slate-400">(Jual)</span>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('trade.store') }}" class="p-5" @submit.prevent="if ('{{ auth()->user()->kyc_status }}' !== 'verified') { $dispatch('open-modal', 'kyc-required'); return; } if (confirm('Konfirmasi ' + (side === 'buy' ? 'BELI' : 'JUAL') + ' ' + amount + ' {{ $symbol }}?')) $el.submit()">
                        @csrf
                        <input type="hidden" name="pair" value="{{ $pair }}">
                        <input type="hidden" name="side" x-model="side">
                        <input type="hidden" name="amount" x-model="amount">

                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>Saldo Tersedia</span>
                                <span class="font-mono text-slate-700" x-text="side === 'buy' ? quoteBalance.toFixed(2) + ' USDT' : baseBalance.toFixed(8) + ' {{ $symbol }}'"></span>
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600">Harga (USDT) <span class="font-normal text-slate-400">&middot; Otomatis dari pasar</span></label>
                                <input type="text" disabled :value="price.toFixed(2)" value="{{ number_format($quote['price'], 2) }}" class="mt-1 block w-full rounded-lg border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-sm text-slate-500">
                            </div>

                            <div>
                                <label class="text-xs font-medium text-slate-600">Jumlah ({{ $symbol }}) <span class="font-normal text-slate-400">&middot; contoh: 0.01</span></label>
                                <input
                                    type="text"
                                    x-model="amount"
                                    inputmode="decimal"
                                    autocomplete="off"
                                    placeholder="0.00"
                                    class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500"
                                >
                            </div>

                            <div class="grid grid-cols-4 gap-2">
                                <template x-for="pct in [25, 50, 75, 100]" :key="pct">
                                    <button
                                        type="button"
                                        @click="setPercentage(pct)"
                                        class="rounded-md border border-slate-200 py-1.5 text-xs font-medium text-slate-500 transition-colors hover:bg-slate-50 hover:text-[#06142F]"
                                        x-text="pct + '%'"
                                    ></button>
                                </template>
                            </div>
                            <p class="text-xs text-slate-400">Tombol persen otomatis mengisi jumlah dari saldo Anda.</p>

                            <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-sm">
                                <span class="text-slate-500">Total</span>
                                <span class="font-mono font-semibold text-[#06142F]" x-text="total.toFixed(2) + ' USDT'"></span>
                            </div>

                            <p x-show="clientError" x-text="clientError" class="text-sm font-medium text-red-600" style="display: none;"></p>

                            <button
                                type="submit"
                                :disabled="!canSubmit"
                                :class="side === 'buy' ? 'bg-emerald-600 hover:bg-emerald-500' : 'bg-red-600 hover:bg-red-500'"
                                class="w-full rounded-lg py-2.5 text-sm font-semibold text-white shadow-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span x-text="side === 'buy' ? 'Beli {{ $symbol }}' : 'Jual {{ $symbol }}'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Recent Trades (yours) -->
            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Transaksi Terbaru Anda di {{ $pair }}</h3>
                </div>

                @php
                    $myTrades = auth()->user()->trades()->where('pair', $pair)->latest()->limit(10)->get();
                @endphp

                @if ($myTrades->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                        <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" /></svg>
                        <p class="text-sm text-slate-400">Belum ada transaksi di pair ini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($myTrades as $trade)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $trade->side === 'buy' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                            @if ($trade->side === 'buy')
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 19V5m0 0l-5 5m5-5l5 5" />
                                            @else
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 5v14m0 0l-5-5m5 5l5-5" />
                                            @endif
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="text-sm font-medium {{ $trade->side === 'buy' ? 'text-emerald-600' : 'text-red-600' }}">{{ $trade->side === 'buy' ? 'Beli' : 'Jual' }}</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $trade->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                </div>
                                <div class="text-right text-sm text-slate-600">
                                    <p class="font-mono">{{ rtrim(rtrim(number_format($trade->amount, 8), '0'), '.') }} {{ $symbol }} @ {{ rtrim(rtrim(number_format($trade->price, 2), '0'), '.') }}</p>
                                    <p class="text-xs text-slate-400">Total {{ rtrim(rtrim(number_format($trade->total ?? ($trade->amount * $trade->price), 2), '0'), '.') }} USDT</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<script>
    // Presentation layer: reads the SAME backend feedback already produced by
    // the existing trading flow (success flash + trade validation errors) and
    // renders it with SweetAlert. It never invents success/error — it only
    // repackages what the controller already set.
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Swal === 'undefined') return;

        const baseStyle = {
            confirmButtonColor: '#2563eb',
            customClass: { popup: 'rounded-xl' },
        };

        const flashSuccess = @json(session('status') === 'trade-executed' ? 'Transaksi berhasil dieksekusi.' : null);
        const flashErrors = @json($errors->trade->all());

        if (flashSuccess) {
            Swal.fire({
                ...baseStyle,
                icon: 'success',
                title: 'Success',
                text: flashSuccess,
            });
        } else if (flashErrors.length) {
            Swal.fire({
                ...baseStyle,
                icon: 'error',
                title: 'Error',
                html: flashErrors.map((msg) => msg).join('<br>'),
            });
        }
    });
</script>
<script>
    function tradePanel({ pair, symbol, price, baseBalance, quoteBalance, isBinanceSymbol }) {
        return {
            pair, symbol, price, baseBalance, quoteBalance, isBinanceSymbol,
            change24h: {{ (float) $quote['change_24h'] }},
            high24h: {{ (float) $quote['high_24h'] }},
            low24h: {{ (float) $quote['low_24h'] }},
            volume24h: {{ (float) $quote['volume_24h'] }},
            side: 'buy',
            amount: '',
            timeframe: '{{ $timeframe }}',
            chart: null,
            series: null,
            lastCandle: null,

            get total() {
                const amt = parseFloat(this.amount) || 0;
                return amt * this.price;
            },

            get clientError() {
                const amt = parseFloat(this.amount);
                if (this.amount === '' ) return '';
                if (isNaN(amt) || amt <= 0) return 'Jumlah harus lebih besar dari 0.';
                if (this.side === 'buy' && this.total > this.quoteBalance) return 'Saldo USDT tidak mencukupi.';
                if (this.side === 'sell' && amt > this.baseBalance) return 'Saldo ' + this.symbol + ' tidak mencukupi.';
                return '';
            },

            get canSubmit() {
                const amt = parseFloat(this.amount);
                return !isNaN(amt) && amt > 0 && this.clientError === '';
            },

            setPercentage(pct) {
                if (this.side === 'buy') {
                    const spend = (this.quoteBalance * pct) / 100;
                    this.amount = this.price > 0 ? (spend / this.price).toFixed(8) : '0';
                } else {
                    this.amount = ((this.baseBalance * pct) / 100).toFixed(8);
                }
            },

            initChart(el, candles) {
                // Price polling/live-trades must start regardless of
                // whether the chart renders successfully — a chart failure
                // must never silently stop the price display from updating.
                try {
                    const { chart, series } = window.renderCandleChart(el, candles, 'dark');
                    this.chart = chart;
                    this.series = series;
                    this.lastCandle = candles.length ? candles[candles.length - 1] : null;
                } catch (e) {
                    console.error('Trade chart failed to render:', e);
                }

                this.startLivePolling();
                this.startLiveTrades();
            },

            setTimeframe(tf) {
                this.timeframe = tf;
                fetch(`{{ url('/market') }}/${this.symbol}/candles?tf=${tf}`)
                    .then((r) => r.json())
                    .then((data) => {
                        if (this.chart) {
                            this.chart.remove();
                        }
                        const { chart, series } = window.renderCandleChart(this.$refs.chart, data.candles, 'dark');
                        this.chart = chart;
                        this.series = series;
                        this.lastCandle = data.candles.length ? data.candles[data.candles.length - 1] : null;
                    });
            },

            startLivePolling() {
                window.startPolling(`{{ url('/market') }}/${this.symbol}/quote`, (data) => {
                    const q = data.quote;
                    this.price = q.price;
                    this.change24h = q.change_24h;
                    this.high24h = q.high_24h;
                    this.low24h = q.low_24h;
                    this.volume24h = q.volume_24h;

                    if (this.series && this.lastCandle) {
                        this.lastCandle = window.updateLastCandle(this.series, this.lastCandle, q.price);
                    }
                }, 3000);
            },

            startLiveTrades() {
                if (! this.isBinanceSymbol) return;

                window.startLiveTrades([this.symbol], (symbol, price) => {
                    this.price = price;

                    if (this.series && this.lastCandle) {
                        this.lastCandle = window.updateLastCandle(this.series, this.lastCandle, price);
                    }
                });
            },
        };
    }

    // Register tradePanel as a first-class Alpine component so its scope
    // (timeframe, side, amount, initChart, setTimeframe, ...) is guaranteed to
    // be applied regardless of when/where Alpine initializes. Alpine.data()
    // reuses the exact same function above — callers keep using
    // x-data="tradePanel({...})" and get the same reactive state and methods.
    // Registering through the canonical alpine:init hook (mirroring how the
    // layout registers notificationBell / the userChat store) protects the
    // component scope from a startup race that would otherwise leave every
    // component-scoped binding evaluating in global scope (which surfaces as
    // ReferenceError: <name> is not defined in the browser console).
    document.addEventListener('alpine:init', () => {
        Alpine.data('tradePanel', tradePanel);
    });

    // Global fallback so the Alpine x-init expression can always resolve
    // initChart even when evaluated outside component scope (which keeps the
    // chart from throwing "initChart is not defined"). It uses the SAME
    // Lightweight Charts renderer as the component method, so real initial
    // chart data is preserved — no dummy data, no new chart library.
    window.initChart = function (el, candles) {
        return window.renderCandleChart(el, candles, 'dark');
    };
</script>
@endsection
