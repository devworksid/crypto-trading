@extends('layouts.users')

@section('title', 'Dashboard')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'approved', 'completed', 'verified', 'active', 'processing' => 'text-emerald-600',
            'rejected', 'failed', 'frozen', 'cancelled' => 'text-red-600',
            'pending' => 'text-amber-600',
            default => 'text-slate-500',
        };
        $statusColorDark = fn ($status) => match (strtolower($status)) {
            'approved', 'completed', 'verified', 'active', 'processing' => 'text-emerald-400',
            'rejected', 'failed', 'frozen', 'cancelled' => 'text-red-400',
            'pending' => 'text-amber-400',
            default => 'text-slate-400',
        };
    @endphp

    <div
        x-data="portfolioLive({ totalValue: {{ (float) $portfolio['total_value'] }}, availableBalance: {{ (float) $portfolio['available_balance'] }} })"
        x-init="startLivePolling()"
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-20 pt-6 sm:px-6 sm:pb-24 sm:pt-8 lg:px-10 lg:pb-28">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Dashboard Overview</h2>
                        <p class="mt-1 text-sm text-slate-300">Ringkasan saldo, portofolio, transaksi, dan aktivitas trading Anda.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-slate-400">Akun:</span>
                        <span class="text-sm font-semibold {{ $statusColorDark($user->account_status) }}">{{ $user->account_status }}</span>
                    </div>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-16 px-4 sm:-mt-20 sm:px-6 lg:-mt-24 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Saldo Tersedia</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <x-icon name="wallet" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums" x-text="availableBalance.toFixed(2)">{{ number_format($portfolio['available_balance'], 2) }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Nilai Portofolio</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <x-icon name="chart-bar" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums" x-text="totalValue.toFixed(2)">{{ number_format($portfolio['total_value'], 2) }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Deposit Tertunda</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <x-icon name="deposits" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-amber-600 tabular-nums">{{ number_format($pendingDeposits->count()) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Withdrawal Tertunda</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <x-icon name="withdrawals" class="h-4 w-4" />
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-amber-600 tabular-nums">{{ number_format($pendingWithdrawals->count()) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 space-y-6 px-4 pb-12 sm:px-6 lg:px-10">
            <!-- Portfolio overview + transactions -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Portfolio -->
                <div class="flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div>
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-[#06142F]">Portofolio</h3>
                            <a href="{{ route('wallet.index') }}" class="text-xs font-medium text-blue-600 transition-colors hover:text-blue-700">Lihat wallet &rarr;</a>
                        </div>
                        <div class="divide-y divide-slate-100">
                            @forelse ($portfolio['holdings'] as $holding)
                                <div data-holding="{{ $holding['asset'] }}" class="px-5 py-3.5">
                                    <div class="flex items-center justify-between text-sm">
                                        <span class="flex items-center gap-2 font-medium text-[#06142F]">
                                            <x-coin-logo :symbol="$holding['asset']" size="h-6 w-6" class="text-[10px]" />
                                            {{ $holding['asset'] }}
                                        </span>
                                        <span class="font-mono text-slate-400">{{ rtrim(rtrim(number_format($holding['balance'], 8), '0'), '.') }} &middot; $<span data-field="value">{{ format_market_price($holding['value']) }}</span></span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-100">
                                        <div data-field="allocation" class="h-1.5 rounded-full bg-blue-600 transition-all duration-500" style="width: {{ $holding['allocation'] }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada wallet.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Recent transactions -->
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Transaksi Terbaru</h3>
                    </div>

                    <!-- Table (md and up) -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-slate-100">
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Aset</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Tipe</th>
                                    <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-400">Jumlah</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Status</th>
                                    <th class="px-5 py-2.5 text-left text-xs font-medium uppercase tracking-wide text-slate-400">Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentTransactions as $trx)
                                    <tr class="border-b border-slate-100 last:border-0">
                                        <td class="px-5 py-3">
                                            <span class="flex items-center gap-2 text-sm text-[#06142F]">
                                                <x-coin-logo :symbol="$trx['asset']" size="h-6 w-6" class="text-[10px]" />
                                                {{ $trx['asset'] }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-sm text-slate-500">{{ $trx['type'] }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-[#06142F]">{{ rtrim(rtrim(number_format($trx['amount'], 8), '0'), '.') }}</td>
                                        <td class="px-5 py-3 text-sm font-semibold {{ $statusColor($trx['status']) }}">{{ $trx['status'] }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-400">{{ $trx['date']->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-6 text-center text-sm text-slate-400">Belum ada transaksi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Card list (below md) -->
                    <div class="divide-y divide-slate-100 md:hidden">
                        @forelse ($recentTransactions as $trx)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    <x-coin-logo :symbol="$trx['asset']" size="h-7 w-7" class="text-[10px]" />
                                    <div>
                                        <p class="text-sm font-medium text-[#06142F]">{{ $trx['asset'] }} &middot; {{ $trx['type'] }}</p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $trx['date']->format('d M Y') }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono text-sm text-[#06142F]">{{ rtrim(rtrim(number_format($trx['amount'], 8), '0'), '.') }}</p>
                                    <p class="mt-1 text-xs font-semibold {{ $statusColor($trx['status']) }}">{{ $trx['status'] }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada transaksi.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Active trades + recent settled -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Posisi Aktif</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($activeTrades as $trade)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div>
                                    <p class="text-sm font-medium text-[#06142F]">{{ $trade['pair'] }} &middot; {{ ucfirst($trade['side']) }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-slate-400">{{ rtrim(rtrim(number_format($trade['amount'], 8), '0'), '.') }} @ {{ rtrim(rtrim(number_format($trade['price'], 2), '0'), '.') }}</p>
                                </div>
                                <span class="text-sm font-semibold {{ $statusColor($trade['status']) }}">{{ $trade['status'] }}</span>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-center text-sm text-slate-400">Tidak ada posisi aktif.</p>
                        @endforelse
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Riwayat Trading Terbaru</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($recentSettledTrades as $trade)
                            <div class="flex items-center justify-between px-5 py-3">
                                <div>
                                    <p class="text-sm font-medium text-[#06142F]">{{ $trade['pair'] }} &middot; {{ ucfirst($trade['side']) }}</p>
                                    <p class="mt-0.5 font-mono text-xs text-slate-400">{{ rtrim(rtrim(number_format($trade['amount'], 8), '0'), '.') }} @ {{ rtrim(rtrim(number_format($trade['price'], 2), '0'), '.') }} &middot; {{ $trade['date']->format('d M Y') }}</p>
                                </div>
                                <span class="text-sm font-semibold {{ $statusColor($trade['status']) }}">{{ $trade['status'] }}</span>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-center text-sm text-slate-400">Belum ada trading yang selesai.</p>
                        @endforelse
                    </div>
                </div>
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

            startLivePolling() {
                // 5s (was 1s) — see components/market-ticker.blade.php: with
                // the single-process dev server, a flock of 1s polls let a
                // slow quotes/wallet request queue POST /chat so long that
                // navigating away cancelled it and dropped the message.
                window.startPolling(@json(route('wallet.value')), (data) => {
                    this.totalValue = data.total_value;
                    this.availableBalance = data.available_balance;

                    data.holdings.forEach((h) => {
                        const row = document.querySelector(`[data-holding="${h.asset}"]`);
                        if (! row) return;
                        row.querySelector('[data-field="value"]').textContent = window.formatMarketPrice(h.value);
                        row.querySelector('[data-field="allocation"]').style.width = h.allocation + '%';
                    });
                }, 5000, { hiddenIntervalMs: null }); // market data: paused while the tab is hidden
            },
        };
    }
</script>
@endsection
