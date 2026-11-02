@extends('layouts.admin')

@section('title', 'Trading Control')

@section('content')
    @php
        $resultColor = fn ($result) => match ($result) {
            'win' => 'text-emerald-600',
            'lose' => 'text-red-600',
            default => 'text-slate-500',
        };
    @endphp

    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/adjustment-history/index.blade.php, admin/payment-methods/index.blade.php,
        admin/kyc/index.blade.php and admin/users/index.blade.php.
        Everything below the header reintroduces that horizontal padding on
        itself (px-4 sm:px-6 lg:px-10) so cards/text land where they did
        before.
    -->
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @click="if ($event.target.closest('a')) loading = true"
    >
        <!-- Navy hero header + floating summary cards, same composition as admin/adjustment-history/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-8 lg:px-10 lg:pb-16">
                <h2 class="text-xl font-semibold tracking-tight text-white">Trading Control</h2>
                <p class="mt-1 text-sm text-slate-300">Monitor Fast Trading activity across the platform. Win/lose/draw is always decided automatically by market price — admin only confirms releasing a win's payout.</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-2 lg:-mt-10 lg:grid-cols-4 lg:px-10 sm:px-6">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Active Positions</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ number_format($stats['active']) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Pending Payouts</p>
                    <p class="mt-1 text-xl font-semibold text-amber-600 sm:text-2xl">{{ number_format($stats['pending_payouts']) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Stake (USDT)</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ rtrim(rtrim(number_format($stats['total_stake'], 2), '0'), '.') }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Payouts (USDT)</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-600 sm:text-2xl">{{ rtrim(rtrim(number_format($stats['total_payout'], 2), '0'), '.') }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            <!-- Search, filter & Fast Trades table — unified in one white card -->
            <div class="rounded-2xl bg-white shadow-sm">
                <!-- Search & filter -->
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <form method="GET" action="{{ route('admin.fast-trades.index') }}" class="space-y-3">
                        <div>
                            <label for="search" class="sr-only">Search by user</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    id="search"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Search by user name or email..."
                                    class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-4 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7 lg:items-end">
                            <div>
                                <label for="status" class="mb-1.5 block text-xs font-medium text-slate-500">Status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="active" @selected(request('status') === 'active')>Active</option>
                                    <option value="settled" @selected(request('status') === 'settled')>Settled</option>
                                </select>
                            </div>

                            <div>
                                <label for="result" class="mb-1.5 block text-xs font-medium text-slate-500">Result</label>
                                <select id="result" name="result" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="win" @selected(request('result') === 'win')>Win</option>
                                    <option value="lose" @selected(request('result') === 'lose')>Lose</option>
                                    <option value="draw" @selected(request('result') === 'draw')>Draw</option>
                                </select>
                            </div>

                            <div>
                                <label for="payout_status" class="mb-1.5 block text-xs font-medium text-slate-500">Payout</label>
                                <select id="payout_status" name="payout_status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="pending" @selected(request('payout_status') === 'pending')>Pending</option>
                                    <option value="completed" @selected(request('payout_status') === 'completed')>Completed</option>
                                    <option value="rejected" @selected(request('payout_status') === 'rejected')>Rejected</option>
                                </select>
                            </div>

                            <div>
                                <label for="pair" class="mb-1.5 block text-xs font-medium text-slate-500">Pair</label>
                                <select id="pair" name="pair" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    @foreach ($pairs as $p)
                                        <option value="{{ $p }}" @selected(request('pair') === $p)>{{ $p }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="from_date" class="mb-1.5 block text-xs font-medium text-slate-500">From</label>
                                <input type="date" id="from_date" name="from_date" value="{{ request('from_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            </div>

                            <div>
                                <label for="to_date" class="mb-1.5 block text-xs font-medium text-slate-500">To</label>
                                <input type="date" id="to_date" name="to_date" value="{{ request('to_date') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700">Apply</button>
                                @if (request()->hasAny(['search', 'status', 'result', 'payout_status', 'pair', 'from_date', 'to_date']))
                                    <a href="{{ route('admin.fast-trades.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">Reset</a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                @if ($fastTrades->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                        <p class="text-sm font-medium text-slate-500">No fast trades found.</p>
                    </div>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50">
                                <tr class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-5 py-3.5 sm:px-6">User</th>
                                    <th class="px-5 py-3.5">Pair</th>
                                    <th class="px-5 py-3.5">Direction</th>
                                    <th class="px-5 py-3.5 text-right">Stake</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5">Result</th>
                                    <th class="px-5 py-3.5">Payout</th>
                                    <th class="px-5 py-3.5">Opened</th>
                                    <th class="px-5 py-3.5 text-right sm:pr-6">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($fastTrades as $trade)
                                    <tr class="transition-colors hover:bg-slate-50/60">
                                        <td class="px-5 py-3.5 sm:px-6 text-sm font-medium text-[#06142F]">
                                            {{ $trade->user->name }}
                                            <span class="block text-xs font-normal text-slate-400">{{ $trade->user->email }}</span>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="flex items-center gap-2">
                                                <x-coin-logo :symbol="$trade->pair" size="h-7 w-7" />
                                                <span class="text-sm font-medium text-slate-700">{{ $trade->pair }}</span>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-sm font-semibold {{ $trade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($trade->side) }}</td>
                                        <td class="px-5 py-3.5 text-right text-sm font-semibold text-[#06142F]">{{ rtrim(rtrim(number_format($trade->amount, 2), '0'), '.') }} USDT</td>
                                        <td class="px-5 py-3.5 text-sm">
                                            @if ($trade->status === 'active')
                                                <span class="font-semibold text-blue-600">Active</span>
                                            @else
                                                <span class="font-medium text-slate-500">Settled</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-sm font-semibold {{ $resultColor($trade->result) }}">{{ $trade->result ? ucfirst($trade->result) : '—' }}</td>
                                        <td class="px-5 py-3.5 text-sm">
                                            @if ($trade->payout_status === 'pending')
                                                <span class="font-semibold text-amber-600">Pending</span>
                                            @elseif ($trade->payout_status === 'completed')
                                                <span class="font-semibold text-emerald-600">Completed</span>
                                            @elseif ($trade->payout_status === 'rejected')
                                                <span class="font-semibold text-red-600">Rejected</span>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-sm text-slate-400">{{ $trade->created_at->format('d M Y H:i') }}</td>
                                        <td class="px-5 py-3.5 text-right sm:pr-6 text-sm">
                                            <a href="{{ route('admin.fast-trades.show', $trade) }}" class="font-medium text-blue-600 transition-colors hover:text-blue-700">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($fastTrades as $trade)
                            <div class="px-5 py-4">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-semibold text-[#06142F]">{{ $trade->user->name }}</span>
                                    @if ($trade->status === 'active')
                                        <span class="text-xs font-semibold text-blue-600">Active</span>
                                    @else
                                        <span class="text-xs font-medium text-slate-500">Settled</span>
                                    @endif
                                </div>
                                <dl class="mt-2.5 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-400">Pair / Direction</dt>
                                        <dd class="flex items-center justify-end gap-1.5 text-xs font-semibold text-slate-700"><x-coin-logo :symbol="$trade->pair" size="h-5 w-5" /><span>{{ $trade->pair }} &middot; <span class="{{ $trade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($trade->side) }}</span></span></dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-400">Stake</dt>
                                        <dd class="text-xs font-semibold text-[#06142F]">{{ rtrim(rtrim(number_format($trade->amount, 2), '0'), '.') }} USDT</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-400">Result</dt>
                                        <dd class="text-xs font-semibold {{ $resultColor($trade->result) }}">{{ $trade->result ? ucfirst($trade->result) : '—' }}</dd>
                                    </div>
                                    @if ($trade->payout_status)
                                        <div class="flex items-center justify-between">
                                            <dt class="text-xs text-slate-400">Payout</dt>
                                            <dd class="text-xs font-semibold">
                                                @if ($trade->payout_status === 'pending')
                                                    <span class="text-amber-600">Pending</span>
                                                @elseif ($trade->payout_status === 'completed')
                                                    <span class="text-emerald-600">Completed</span>
                                                @elseif ($trade->payout_status === 'rejected')
                                                    <span class="text-red-600">Rejected</span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif
                                </dl>
                                <div class="mt-3.5 border-t border-slate-100 pt-3 flex justify-end">
                                    <a href="{{ route('admin.fast-trades.show', $trade) }}" class="text-xs font-medium text-blue-600 transition-colors hover:text-blue-700">View</a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                        {{ $fastTrades->links('vendor.pagination.tailwind') }}
                    </div>
                @endif
            </div>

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
    </div>
@endsection
