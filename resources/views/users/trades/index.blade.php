@extends('layouts.users')

@section('title', 'Trade History')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'completed', 'settled' => 'text-emerald-600',
            'cancelled', 'rejected' => 'text-red-600',
            default => 'text-slate-500',
        };

        // Stats dari data existing tanpa query tambahan
        $totalTrades = $trades->total();
        $buyTrades = auth()->user()->trades()->where('side', 'buy')->count();
        $sellTrades = auth()->user()->trades()->where('side', 'sell')->count();
    @endphp

    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Trade History</h2>
                        <p class="mt-1 text-sm text-slate-300">Kelola dan lihat riwayat trading spot Anda.</p>
                    </div>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Trades</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ number_format($totalTrades) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Buy Trades</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-emerald-600 tabular-nums">{{ number_format($buyTrades) }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Sell Trades</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-50 text-red-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-red-600 tabular-nums">{{ number_format($sellTrades) }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 space-y-6 px-4 pb-12 sm:px-6 lg:px-10">
            <!-- Filter Section -->
            <form method="GET" action="{{ route('trades.index') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Filter Trades</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Cari transaksi berdasarkan pair, side, atau tanggal tertentu.</p>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                        <div>
                            <label for="pair" class="block text-xs font-medium text-slate-700">Pair</label>
                            <select id="pair" name="pair" class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">All</option>
                                @foreach ($pairs as $p)
                                    <option value="{{ $p }}" @selected(request('pair') === $p)>{{ $p }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="side" class="block text-xs font-medium text-slate-700">Side</label>
                            <select id="side" name="side" class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">All</option>
                                <option value="buy" @selected(request('side') === 'buy')>Buy</option>
                                <option value="sell" @selected(request('side') === 'sell')>Sell</option>
                            </select>
                        </div>

                        <div>
                            <label for="from_date" class="block text-xs font-medium text-slate-700">From</label>
                            <input type="date" id="from_date" name="from_date" value="{{ request('from_date') }}" class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div>
                            <label for="to_date" class="block text-xs font-medium text-slate-700">To</label>
                            <input type="date" id="to_date" name="to_date" value="{{ request('to_date') }}" class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>

                        <div class="flex gap-2">
                            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-500">Filter</button>
                            @if (request()->hasAny(['pair', 'side', 'from_date', 'to_date']))
                                <a href="{{ route('trades.index') }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">Reset</a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>

            <!-- Trade History Table -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Riwayat Trading</h3>
                </div>

                @if ($trades->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                        <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185z" /></svg>
                        <p class="text-sm text-slate-400">Belum ada transaksi trading.</p>
                    </div>
                @else
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-slate-100">
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-slate-500">Pair</th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-slate-500">Side</th>
                                    <th class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                    <th class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Price</th>
                                    <th class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Total</th>
                                    <th class="px-5 py-3 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Fee</th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                    <th class="px-5 py-3 text-left text-xs font-medium uppercase tracking-wide text-slate-500">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($trades as $trade)
                                    <tr>
                                        <td class="px-5 py-3">
                                            <span class="flex items-center gap-2">
                                                <x-coin-logo :symbol="$trade->pair" size="h-7 w-7" />
<div class="flex items-center gap-2">
                                            <x-coin-logo :symbol="$trade->pair" size="h-7 w-7" />
                                            <span class="text-sm font-medium text-[#06142F]">{{ $trade->pair }}</span>
                                        </div>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-sm font-semibold {{ $trade->side === 'buy' ? 'text-emerald-600' : 'text-red-600' }}">{{ ucfirst($trade->side) }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-slate-600">{{ rtrim(rtrim(number_format($trade->amount, 8), '0'), '.') }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-slate-600">{{ rtrim(rtrim(number_format($trade->price, 8), '0'), '.') }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-sm font-medium text-[#06142F]">{{ rtrim(rtrim(number_format($trade->total ?? ($trade->amount * $trade->price), 2), '0'), '.') }}</td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-slate-500">{{ rtrim(rtrim(number_format($trade->fee ?? 0, 8), '0'), '.') }}</td>
                                        <td class="px-5 py-3 text-xs font-semibold {{ $statusColor($trade->status) }}">{{ ucfirst($trade->status) }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-400">{{ $trade->created_at->format('d M Y H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($trades as $trade)
                            <div class="px-5 py-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-[#06142F]">{{ $trade->pair }}</span>
                                    <span class="text-sm font-semibold {{ $trade->side === 'buy' ? 'text-emerald-600' : 'text-red-600' }}">{{ ucfirst($trade->side) }}</span>
                                </div>
                                <dl class="mt-2 space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-500">Amount @ Price</dt>
                                        <dd class="font-mono text-sm text-slate-600">{{ rtrim(rtrim(number_format($trade->amount, 8), '0'), '.') }} @ {{ rtrim(rtrim(number_format($trade->price, 8), '0'), '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-500">Total</dt>
                                        <dd class="font-mono text-sm font-medium text-[#06142F]">{{ rtrim(rtrim(number_format($trade->total ?? ($trade->amount * $trade->price), 2), '0'), '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-500">Status</dt>
                                        <dd class="text-xs font-semibold {{ $statusColor($trade->status) }}">{{ ucfirst($trade->status) }}</dd>
                                    </div>
                                </dl>
                                <p class="mt-2 text-xs text-slate-400">{{ $trade->created_at->format('d M Y H:i') }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $trades->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
