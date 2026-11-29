@extends('layouts.users')

@section('title', 'Markets')

@section('content')
    @php
        $totalMarkets = $quotes->count();
        $gainers = $quotes->where('change_24h', '>', 0)->count();
        $losers = $quotes->where('change_24h', '<', 0)->count();
        $totalVolume = $quotes->sum('volume_24h');
    @endphp

    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Market Overview</h2>
                        <p class="mt-1 text-sm text-slate-300">Monitor harga aset, perubahan pasar, dan aktivitas trading secara real-time.</p>
                    </div>
                    <span class="flex items-center gap-1.5 text-sm font-semibold text-green-400">
                        <span class="relative flex h-2 w-2">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            <span class="relative inline-flex h-2 w-2 rounded-full bg-green-400"></span>
                        </span>
                        Live
                    </span>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Markets</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <x-icon name="markets" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ number_format($totalMarkets) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Gainers (24h)</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="trend-up" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-emerald-600 tabular-nums">{{ number_format($gainers) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Losers (24h)</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600">
                                <x-icon name="trend-down" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-red-600 tabular-nums">{{ number_format($losers) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Volume 24h (USDT)</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <x-icon name="chart-bar" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ number_format($totalVolume) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 pb-12 sm:px-6 lg:px-10">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($quotes as $q)
                    <a
                        href="{{ route('market.show', $q['symbol']) }}"
                        data-quote-card="{{ $q['symbol'] }}"
                        class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-md"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-coin-logo :symbol="$q['symbol']" size="h-11 w-11" class="text-base" />
                                <div class="min-w-0 leading-tight">
                                    <p class="truncate text-sm font-bold text-[#06142F]">{{ $q['symbol'] }}/USDT</p>
                                    <p class="truncate text-xs text-slate-500">{{ $q['name'] }}</p>
                                </div>
                            </div>
                            <span
                                data-field="change_badge"
                                class="flex shrink-0 items-center gap-0.5 text-sm font-semibold tabular-nums {{ $q['change_24h'] >= 0 ? 'text-emerald-600' : 'text-red-600' }}"
                            >
                                <span data-field="arrow">{{ $q['change_24h'] >= 0 ? '▲' : '▼' }}</span>
                                <span data-field="change_24h">{{ $q['change_24h'] >= 0 ? '+' : '' }}{{ number_format($q['change_24h'], 2) }}%</span>
                            </span>
                        </div>

                        <p data-field="price" class="mt-4 font-mono text-2xl font-bold tabular-nums text-[#06142F] transition-colors duration-500">{{ format_market_price($q['price']) }}</p>
                        <p class="text-xs text-slate-400">USDT</p>

                        <div class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-xs">
                            <div>
                                <p class="text-slate-500">Tertinggi</p>
                                <p data-field="high_24h" class="mt-0.5 font-mono tabular-nums text-slate-600">{{ number_format($q['high_24h'], 2) }}</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Terendah</p>
                                <p data-field="low_24h" class="mt-0.5 font-mono tabular-nums text-slate-600">{{ number_format($q['low_24h'], 2) }}</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Volume</p>
                                <p data-field="volume_24h" class="mt-0.5 font-mono tabular-nums text-slate-600">{{ number_format($q['volume_24h']) }}</p>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function updateMarketCard(symbol, price) {
        document.querySelectorAll(`[data-quote-card="${symbol}"] [data-field="price"]`).forEach((el) => {
            const previous = parseFloat(el.dataset.rawPrice || el.textContent.replace(/,/g, ''));
            const formatted = window.formatMarketPrice(price);

            el.textContent = formatted;
            el.dataset.rawPrice = price;

            if (! isNaN(previous) && price !== previous) {
                const wentUp = price > previous;
                el.classList.remove('text-emerald-600', 'text-red-600');
                el.classList.add(wentUp ? 'text-emerald-600' : 'text-red-600');
                clearTimeout(el._flashTimer);
                el._flashTimer = setTimeout(() => {
                    el.classList.remove('text-emerald-600', 'text-red-600');
                    el.classList.add('text-[#06142F]');
                }, 700);
            }
        });
    }

    // window.startPolling/startLivePrices live in the Vite bundle, which is
    // loaded as a deferred <script type="module"> — it only finishes
    // executing once the whole document has parsed. A plain inline <script>
    // like this one runs synchronously at its position in the HTML, which
    // is *before* that module has run, even though this tag appears after
    // it in source order. Waiting for DOMContentLoaded (which fires only
    // after deferred/module scripts complete) avoids calling either
    // function before it exists.
    document.addEventListener('DOMContentLoaded', function () {
        window.startPolling(@json(route('market.quotes')), (data) => {
            data.quotes.forEach((q) => {
                updateMarketCard(q.symbol, q.price);

                const positive = q.change_24h >= 0;
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="change_badge"]`).forEach((el) => {
                    el.classList.remove('text-emerald-600', 'text-red-600');
                    el.classList.add(positive ? 'text-emerald-600' : 'text-red-600');
                });
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="arrow"]`).forEach((el) => { el.textContent = positive ? '▲' : '▼'; });
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="change_24h"]`).forEach((el) => { el.textContent = (positive ? '+' : '') + q.change_24h.toFixed(2) + '%'; });
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="high_24h"]`).forEach((el) => { el.textContent = q.high_24h.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 8 }); });
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="low_24h"]`).forEach((el) => { el.textContent = q.low_24h.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 8 }); });
                document.querySelectorAll(`[data-quote-card="${q.symbol}"] [data-field="volume_24h"]`).forEach((el) => { el.textContent = updated.volume_24h.toLocaleString('en-US'); });
            });
        }, 3000, { hiddenIntervalMs: null }); // market data: paused while the tab is hidden

        if (typeof window.startLivePrices === 'function') {
            window.startLivePrices(null, updateMarketCard);
        }
    });
</script>
@endsection
