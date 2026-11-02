@extends('layouts.users')

@section('title', 'Wallet')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'approved', 'completed', 'verified', 'active' => 'text-emerald-600',
            'rejected', 'failed', 'cancelled' => 'text-red-600',
            'pending', 'processing' => 'text-amber-600',
            default => 'text-slate-500',
        };
    @endphp

    <div
        x-data="portfolioLive({ totalValue: {{ (float) $portfolio['total_value'] }}, availableBalance: {{ (float) $portfolio['available_balance'] }} })"
        x-init="startLivePolling()"
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Wallet</h2>
                        <p class="mt-1 text-sm text-slate-300">Kelola saldo, deposit, withdrawal, dan aktivitas wallet Anda.</p>
                    </div>
                    <span class="flex items-center gap-1.5 rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-3 py-1.5 text-xs font-medium text-emerald-400">
                        <span class="relative flex h-1.5 w-1.5">
                            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        </span>
                        Nilai Live
                    </span>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Saldo Tersedia</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="wallet" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums" x-text="availableBalance.toFixed(2)">{{ number_format($portfolio['available_balance'], 2) }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Nilai Portofolio</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9v3" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums" x-text="'$' + totalValue.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })">
                            ${{ number_format($portfolio['total_value'], 2) }}
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <a href="{{ route('deposits.index') }}" class="group flex h-full flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-medium text-slate-500">Deposit</p>
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition-colors group-hover:bg-blue-100">
                                    <x-icon name="deposits" class="h-4 w-4" />
                                </span>
                            </div>
                            <p class="mt-2 text-sm font-semibold text-blue-600 transition-colors group-hover:text-blue-700">Tambah Saldo →</p>
                        </a>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <a href="{{ route('withdrawals.index') }}" class="group flex h-full flex-col justify-between">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-medium text-slate-500">Withdrawal</p>
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600 transition-colors group-hover:bg-blue-100">
                                    <x-icon name="withdrawals" class="h-4 w-4" />
                                </span>
                            </div>
                            <p class="mt-2 text-sm font-semibold text-blue-600 transition-colors group-hover:text-blue-700">Tarik Dana →</p>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 space-y-6 px-4 pb-12 sm:px-6 lg:px-10">
            <!-- Portfolio Performance Chart -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Performa Portfolio</h3>
                    <p class="mt-1 text-xs text-slate-400">Nilai portfolio dalam sesi ini</p>
                </div>
                <div class="relative px-5 py-4">
                    <div x-ref="chartContainer" class="h-64 w-full" style="min-height: 256px;">
                        <!-- Chart will be rendered here -->
                    </div>
                    <div x-show="chartDataPoints.length === 0" class="absolute inset-0 flex flex-col items-center justify-center gap-2">
                        <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                        <p class="text-sm text-slate-400">Mengumpulkan data performa...</p>
                    </div>
                </div>
            </div>

            <!-- Assets Overview + Quick Action -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-4">
                <!-- Assets -->
                <div class="flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-3">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-[#06142F]">Aset Anda</h3>
                            @if ($portfolio['holdings']->isNotEmpty())
                                <span class="text-xs font-medium text-slate-400">{{ $portfolio['holdings']->count() }} aset</span>
                            @endif
                        </div>

                        @if ($portfolio['holdings']->isEmpty())
                            <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                                <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 00-2.25-2.25H15a3 3 0 11-6 0H5.25A2.25 2.25 0 003 12m18 0v6a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 18v-6m18 0V9a2.25 2.25 0 00-2.25-2.25H5.25A2.25 2.25 0 003 9v3" /></svg>
                                <p class="text-sm text-slate-400">Belum ada wallet.</p>
                            </div>
                        @else
                            <div class="grid grid-cols-1 gap-px bg-slate-100 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($portfolio['holdings'] as $holding)
                                    <div data-holding="{{ $holding['asset'] }}" class="bg-white px-5 py-4">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2.5">
                                                <x-coin-logo :symbol="$holding['asset']" size="h-8 w-8" />
                                                <div>
                                                    <p class="text-sm font-semibold text-[#06142F]">{{ $holding['asset'] }}</p>
                                                    <p class="font-mono text-xs text-slate-400">{{ rtrim(rtrim(number_format($holding['balance'], 8), '0'), '.') }}</p>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <p data-field="value" class="font-mono text-sm font-semibold tabular-nums text-[#06142F]">{{ rtrim(rtrim(number_format($holding['value'], 2), '0'), '.') }}</p>
                                                <p class="text-xs font-medium text-slate-400">USDT</p>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between text-xs">
                                            <span class="text-slate-400">Harga <span data-field="price" class="font-mono font-medium text-slate-600">{{ rtrim(rtrim(number_format($holding['price'], 2), '0'), '.') }}</span></span>
                                            <span class="text-slate-400">Alokasi <span data-field="allocation" class="font-mono font-medium text-slate-600">{{ $holding['allocation'] }}%</span></span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-100">
                                            <div data-field="allocation-bar" class="h-1.5 rounded-full bg-blue-600 transition-all duration-500" style="width: {{ $holding['allocation'] }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Aksi Cepat</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <a href="{{ route('market.show', 'BTC') }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <x-icon name="trade" class="h-4 w-4" />
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-[#06142F]">Trading Spot</p>
                                <p class="text-xs text-slate-400">Mulai trading BTC</p>
                            </div>
                        </a>
                        <a href="{{ route('deposits.index') }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="deposits" class="h-4 w-4" />
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-[#06142F]">Deposit Detail</p>
                                <p class="text-xs text-slate-400">Lihat riwayat deposit</p>
                            </div>
                        </a>
                        <a href="{{ route('withdrawals.index') }}" class="flex items-center gap-3 px-5 py-3.5 transition-colors hover:bg-slate-50">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <x-icon name="withdrawals" class="h-4 w-4" />
                            </span>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-[#06142F]">Withdrawal Detail</p>
                                <p class="text-xs text-slate-400">Lihat riwayat penarikan</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Riwayat Transaksi</h3>

                    <form method="GET" action="{{ route('wallet.index') }}" class="flex items-center gap-2">
                        <select name="asset" onchange="this.form.submit()" class="rounded-lg border-slate-200 bg-white text-sm text-[#06142F] focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Semua Aset</option>
                            @foreach ($portfolio['holdings']->pluck('asset') as $assetOption)
                                <option value="{{ $assetOption }}" @selected($selectedAsset === $assetOption)>{{ $assetOption }}</option>
                            @endforeach
                        </select>
                        @if ($selectedAsset)
                            <a href="{{ route('wallet.index') }}" class="text-xs font-medium text-blue-600 transition-colors hover:text-blue-700">Reset</a>
                        @endif
                    </form>
                </div>

                @if ($history->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                        <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" /></svg>
                        <p class="text-sm text-slate-400">Belum ada transaksi ditemukan.</p>
                    </div>
                @else
                    <!-- Table (md and up) -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-slate-100">
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Tipe</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Aset</th>
                                    <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-400">Jumlah</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Status</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($history as $entry)
                                    <tr class="border-b border-slate-100 last:border-0">
                                        <td class="px-5 py-3 text-sm text-slate-500">{{ $entry['type'] }}</td>
                                        <td class="px-5 py-3">
                                            <span class="flex items-center gap-2 text-sm text-[#06142F]">
                                                <x-coin-logo :symbol="$entry['asset']" size="h-6 w-6" class="text-[10px]" />
                                                {{ $entry['asset'] }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-[#06142F]">
                                            <span class="{{ $entry['direction'] === 'in' ? 'text-emerald-600' : 'text-red-600' }}">{{ $entry['direction'] === 'in' ? '+' : '-' }}</span>{{ rtrim(rtrim(number_format($entry['amount'], 8), '0'), '.') }}
                                        </td>
                                        <td class="px-5 py-3 text-sm font-semibold {{ $statusColor($entry['status']) }}">{{ $entry['status'] }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-400">{{ $entry['date']->format('d M Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Card list (below md) -->
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($history as $entry)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <x-coin-logo :symbol="$entry['asset']" size="h-7 w-7" class="text-[10px]" />
                                    <div>
                                        <p class="text-sm font-medium text-[#06142F]">{{ $entry['type'] }} &middot; {{ $entry['asset'] }}</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $entry['date']->format('d M Y H:i') }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono text-sm text-[#06142F]">
                                        <span class="{{ $entry['direction'] === 'in' ? 'text-emerald-600' : 'text-red-600' }}">{{ $entry['direction'] === 'in' ? '+' : '-' }}</span>{{ rtrim(rtrim(number_format($entry['amount'], 8), '0'), '.') }}
                                    </p>
                                    <p class="mt-1 text-xs font-semibold {{ $statusColor($entry['status']) }}">{{ $entry['status'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $history->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function portfolioLive({ totalValue, availableBalance }) {
        return {
            totalValue,
            availableBalance,
            chartDataPoints: [],
            chart: null,
            chartSeries: null,

            startLivePolling() {
                // Initialize chart after DOM is ready
                this.$nextTick(() => {
                    this.initChart();
                    // Add initial data point after chart is initialized
                    if (this.chartSeries) {
                        this.addChartDataPoint(totalValue);
                    }
                });

                window.startPolling(@json(route('wallet.value')), (data) => {
                    this.totalValue = data.total_value;
                    this.availableBalance = data.available_balance;

                    // Add new data point to chart
                    if (this.chartSeries) {
                        this.addChartDataPoint(data.total_value);
                    }

                    data.holdings.forEach((h) => {
                        document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="price"]`)
                            .forEach((el) => { el.textContent = h.price.toFixed(2); });

                        document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="value"]`)
                            .forEach((el) => { el.textContent = h.value.toFixed(2); });

                        document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="allocation"]`)
                            .forEach((el) => { el.textContent = h.allocation + '%'; });

                        document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="allocation-bar"]`)
                            .forEach((el) => { el.style.width = h.allocation + '%'; });
                    });
                }, 5000);
            },

            initChart() {
                const container = this.$refs.chartContainer;
                if (!container || typeof window.createChart === 'undefined' || typeof window.LineSeries === 'undefined') {
                    return;
                }

                try {
                    this.chart = window.createChart(container, {
                        width: container.clientWidth,
                        height: 256,
                        layout: {
                            background: { color: 'transparent' },
                            textColor: '#64748b',
                        },
                        grid: {
                            vertLines: { color: '#f1f5f9' },
                            horzLines: { color: '#f1f5f9' },
                        },
                        rightPriceScale: {
                            borderColor: '#e2e8f0',
                        },
                        timeScale: {
                            borderColor: '#e2e8f0',
                            timeVisible: true,
                            secondsVisible: false,
                        },
                        crosshair: {
                            vertLine: {
                                color: '#94a3b8',
                                width: 1,
                                style: 2,
                                labelBackgroundColor: '#06142F',
                            },
                            horzLine: {
                                color: '#94a3b8',
                                width: 1,
                                style: 2,
                                labelBackgroundColor: '#06142F',
                            },
                        },
                    });

                    // Use v5 API: chart.addSeries(SeriesType, options)
                    this.chartSeries = this.chart.addSeries(window.LineSeries, {
                        color: '#3b82f6',
                        lineWidth: 2,
                        crosshairMarkerVisible: true,
                        crosshairMarkerRadius: 4,
                        crosshairMarkerBorderColor: '#3b82f6',
                        crosshairMarkerBackgroundColor: '#ffffff',
                        lastValueVisible: true,
                        priceLineVisible: true,
                    });

                    // Handle responsive resize
                    const resizeObserver = new ResizeObserver(() => {
                        if (this.chart && container.clientWidth > 0) {
                            this.chart.applyOptions({ width: container.clientWidth });
                            this.chart.timeScale().fitContent();
                        }
                    });
                    resizeObserver.observe(container);
                } catch (error) {
                    console.error('Failed to initialize chart:', error);
                }
            },

            addChartDataPoint(value) {
                if (!this.chartSeries) {
                    return;
                }

                try {
                    const timestamp = Math.floor(Date.now() / 1000);
                    
                    this.chartDataPoints.push({
                        time: timestamp,
                        value: parseFloat(value),
                    });

                    // Keep last 300 points (5 minutes at 1s intervals)
                    if (this.chartDataPoints.length > 300) {
                        this.chartDataPoints.shift();
                    }

                    this.chartSeries.setData(this.chartDataPoints);
                    
                    // Auto-fit content after we have some data points
                    if (this.chart && this.chartDataPoints.length > 1) {
                        this.chart.timeScale().fitContent();
                    }
                } catch (error) {
                    console.error('Failed to update chart:', error);
                }
            },
        };
    }
</script>
@endsection
