@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'approved', 'completed', 'verified', 'win' => 'text-emerald-600',
            'rejected', 'lose' => 'text-red-600',
            'pending' => 'text-amber-600',
            default => 'text-slate-500',
        };
    @endphp

    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @pageshow="loading = false"
        @click="const dLink = $event.target.closest('a'); if (dLink && dLink.target !== '_blank') loading = true"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <h2 class="text-xl font-semibold tracking-tight text-white">Dashboard Overview</h2>
                <p class="mt-1 text-sm text-slate-300">Ringkasan aktivitas platform, pengguna, transaksi, dan statistik operasional.</p>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Asset Value</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold text-[#06142F]">{{ rtrim(rtrim(number_format($totalAssetValue, 2), '0'), '.') }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Trading Volume</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z" />
                                </svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold text-[#06142F]">{{ rtrim(rtrim(number_format($totalTradingVolume, 2), '0'), '.') }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:col-span-2 lg:col-span-1">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Pending Actions</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </span>
                        </div>
                        <div class="mt-2 flex items-center gap-3">
                            <div>
                                <span class="text-xs text-slate-400">Deposits</span>
                                <p class="text-sm font-bold text-amber-600">{{ number_format($pendingDeposits) }}</p>
                            </div>
                            <span class="text-slate-200">&middot;</span>
                            <div>
                                <span class="text-xs text-slate-400">Withdrawals</span>
                                <p class="text-sm font-bold text-amber-600">{{ number_format($pendingWithdrawals) }}</p>
                            </div>
                            <span class="text-slate-200">&middot;</span>
                            <div>
                                <span class="text-xs text-slate-400">Payouts</span>
                                <p class="text-sm font-bold text-amber-600">{{ number_format($pendingPayouts) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10 space-y-6 pb-12">
            <!-- User Statistics Grid -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-3.5">
                    <h3 class="text-base font-semibold text-[#06142F]">Statistik Pengguna &amp; Trading</h3>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">Total Users</span>
                        <p class="mt-1 text-lg font-bold text-[#06142F]">{{ number_format($userStats['total']) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">Active Users</span>
                        <p class="mt-1 text-lg font-bold text-emerald-600">{{ number_format($userStats['active']) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">Frozen Users</span>
                        <p class="mt-1 text-lg font-bold text-red-600">{{ number_format($userStats['frozen']) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">KYC Pending</span>
                        <p class="mt-1 text-lg font-bold text-amber-600">{{ number_format($userStats['kyc_pending']) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">KYC Verified</span>
                        <p class="mt-1 text-lg font-bold text-emerald-600">{{ number_format($userStats['kyc_verified']) }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3.5">
                        <span class="text-xs text-slate-400">Total Trades</span>
                        <p class="mt-1 text-lg font-bold text-blue-600">{{ number_format($totalTrades) }}</p>
                    </div>
                </div>
            </div>

            <!-- Deposit vs Withdrawal Chart -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-3.5">
                    <h3 class="text-base font-semibold text-[#06142F]">Deposit vs Withdrawal (30 Hari)</h3>
                </div>
                <div class="mt-4">
                    <div class="relative" style="height: 280px;">
                        <canvas id="dwChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Activity 3-Column Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Recent Deposits -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-[#06142F]">Deposit Terbaru</h3>
                            <a href="{{ route('admin.deposits.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors">Lihat semua</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($recentDeposits as $deposit)
                                <div class="px-5 py-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-sm font-medium text-[#06142F]">{{ $deposit->user->name }}</span>
                                        <span class="text-xs font-semibold {{ $statusColor($deposit->status) }}">{{ ucfirst($deposit->status) }}</span>
                                    </div>
                                    <p class="mt-0.5 flex items-center gap-1 font-mono text-xs text-slate-400"><span>{{ rtrim(rtrim($deposit->amount, '0'), '.') }}</span><x-coin-logo :symbol="$deposit->asset" size="h-4 w-4" /><span>{{ $deposit->asset }} &middot; {{ $deposit->created_at->diffForHumans() }}</span></p>
                                </div>
                            @empty
                                <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada deposit.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Recent Withdrawals -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-[#06142F]">Withdrawal Terbaru</h3>
                            <a href="{{ route('admin.withdrawals.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors">Lihat semua</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($recentWithdrawals as $withdrawal)
                                <div class="px-5 py-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-sm font-medium text-[#06142F]">{{ $withdrawal->user->name }}</span>
                                        <span class="text-xs font-semibold {{ $statusColor($withdrawal->status) }}">{{ ucfirst($withdrawal->status) }}</span>
                                    </div>
                                    <p class="mt-0.5 flex items-center gap-1 font-mono text-xs text-slate-400"><span>{{ rtrim(rtrim($withdrawal->amount, '0'), '.') }}</span><x-coin-logo :symbol="$withdrawal->asset" size="h-4 w-4" /><span>{{ $withdrawal->asset }} &middot; {{ $withdrawal->created_at->diffForHumans() }}</span></p>
                                </div>
                            @empty
                                <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada withdrawal.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Recent Trading Activity -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-[#06142F]">Trading Terbaru</h3>
                            <a href="{{ route('admin.fast-trades.index') }}" class="text-xs font-medium text-blue-600 hover:text-blue-700 transition-colors">Lihat Fast Trading</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($recentTrades as $trade)
                                <div class="px-5 py-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate text-sm font-medium text-[#06142F]">{{ $trade['user']->name }}</span>
                                        <span class="text-xs font-semibold {{ in_array($trade['side'], ['buy', 'up']) ? 'text-emerald-600' : 'text-red-600' }}">
                                            {{ $trade['type'] === 'fast' ? strtoupper($trade['side']) : ucfirst($trade['side']) }}
                                            <span class="text-slate-400 font-normal">({{ $trade['type'] === 'fast' ? 'Fast' : 'Spot' }})</span>
                                        </span>
                                    </div>
                                    <p class="mt-0.5 flex items-center gap-1 font-mono text-xs text-slate-400"><x-coin-logo :symbol="$trade['pair']" size="h-4 w-4" /><span>{{ $trade['pair'] }} &middot; {{ rtrim(rtrim(number_format($trade['amount'], 8), '0'), '.') }} &middot; {{ $trade['status'] }} &middot; {{ $trade['date']->diffForHumans() }}</span></p>
                                </div>
                            @empty
                                <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada trading.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Global loading overlay -->
        <div
            x-show="loading"
            style="display: none;"
            class="fixed inset-0 z-[60] flex items-center justify-center gap-2 bg-white/80 backdrop-blur-sm"
            role="status"
            aria-live="polite"
            aria-label="Loading"
        >
            <div class="h-6 w-6 animate-spin rounded-full border-2 border-slate-200 border-t-blue-600"></div>
            <span class="text-sm text-slate-600">Loading...</span>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('dwChart');
        if (!ctx) return;

        // Series data never changes — only the colours do. Rebuilding the chart
        // on theme change is therefore safe, and cheaper and far less
        // error-prone than trying to mutate every one of Chart.js's nested
        // colour options in place (legend labels, both axis tick colours,
        // both grid colours, four tooltip fields...).
        const labels = @json($chartLabels);
        const deposits = @json($chartDeposits);
        const withdrawals = @json($chartWithdrawals);
        let chart = null;

        function token(name, fallback) {
            const value = getComputedStyle(document.documentElement)
                .getPropertyValue(name)
                .trim();

            return value || fallback;
        }

        function build() {
            const text = token('--tt-text-muted', '#475569');
            const grid = token('--tt-divide', '#f1f5f9');
            const surface = token('--tt-surface', '#ffffff');
            const strong = token('--tt-text', '#06142F');
            const up = token('--tt-up', '#16a34a');
            const down = token('--tt-down', '#dc2626');

            // Chart.js wants concrete colours, and the tokens are hex, so the
            // alpha variants are built here rather than hardcoded.
            const alpha = (hex, a) => {
                const match = /^#?([0-9a-f]{6})$/i.exec(hex.trim());

                if (!match) return hex;

                const int = parseInt(match[1], 16);
                const r = (int >> 16) & 255;
                const g = (int >> 8) & 255;
                const b = int & 255;

                return `rgba(${r},${g},${b},${a})`;
            };

            if (chart) chart.destroy();

            chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Deposit',
                            data: deposits,
                            backgroundColor: alpha(up, 0.8),
                            borderColor: up,
                            borderWidth: 1,
                            borderRadius: 3,
                        },
                        {
                            label: 'Withdrawal',
                            data: withdrawals,
                            backgroundColor: alpha(down, 0.8),
                            borderColor: down,
                            borderWidth: 1,
                            borderRadius: 3,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        intersect: false,
                        mode: 'index',
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: text,
                                font: { size: 12 },
                                usePointStyle: true,
                                pointStyle: 'rectRounded',
                                padding: 16,
                            },
                        },
                        tooltip: {
                            backgroundColor: surface,
                            titleColor: strong,
                            bodyColor: text,
                            borderColor: grid,
                            borderWidth: 1,
                            padding: 12,
                            callbacks: {
                                label: function (context) {
                                    return context.dataset.label + ': $' + context.parsed.y.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                },
                            },
                        },
                    },
                    scales: {
                        x: {
                            ticks: {
                                color: text,
                                font: { size: 10 },
                                maxRotation: 45,
                                autoSkip: true,
                                maxTicksLimit: 15,
                            },
                            grid: { color: grid },
                        },
                        y: {
                            ticks: {
                                color: text,
                                font: { size: 11 },
                                callback: function (value) {
                                    return '$' + value.toLocaleString();
                                },
                            },
                            grid: { color: grid },
                        },
                    },
                },
            });
        }

        build();

        window.watchTheme(build);
    });
</script>
@endsection
