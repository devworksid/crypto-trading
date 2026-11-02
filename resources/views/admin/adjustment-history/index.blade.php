@extends('layouts.admin')

@section('title', 'Adjustment History')

@section('content')
    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/deposits/index.blade.php, admin/withdrawals/index.blade.php
        and admin/users/index.blade.php.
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
        <!-- Navy hero header + floating summary cards, same composition as admin/deposits/index.blade.php and admin/withdrawals/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-8 lg:px-10 lg:pb-16">
                <h2 class="text-xl font-semibold tracking-tight text-white">Adjustment History</h2>
                <p class="mt-1 text-sm text-slate-300">Review all balance adjustments performed by administrators.</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Adjustments</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ number_format($totalCount) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Add Balance</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-600 sm:text-2xl">{{ number_format($addCount) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Deduct Balance</p>
                    <p class="mt-1 text-xl font-semibold text-red-600 sm:text-2xl">{{ number_format($deductCount) }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            <!-- Search, filter & adjustment history table — unified in one white card -->
            <div class="rounded-2xl bg-white shadow-sm">
                <!-- Search & filter -->
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <form method="GET" action="{{ route('admin.adjustment-history.index') }}" class="space-y-3">
                        <div>
                            <label for="search" class="sr-only">Search user</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-icon name="search" class="h-4 w-4" />
                                </span>
                                <input
                                    type="text"
                                    id="search"
                                    name="search"
                                    value="{{ request('search') }}"
                                    placeholder="Search user..."
                                    class="w-full rounded-lg border border-slate-300 py-2.5 pl-10 pr-4 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                            <div>
                                <label for="asset" class="mb-1.5 block text-xs font-medium text-slate-500">Asset</label>
                                <select id="asset" name="asset" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    @foreach ($assets as $assetOption)
                                        <option value="{{ $assetOption }}" @selected(request('asset') === $assetOption)>{{ $assetOption }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="type" class="mb-1.5 block text-xs font-medium text-slate-500">Type</label>
                                <select id="type" name="type" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="add" @selected(request('type') === 'add')>Add</option>
                                    <option value="deduct" @selected(request('type') === 'deduct')>Deduct</option>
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
                                <button type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-blue-700 sm:w-auto">
                                    Apply
                                </button>
                                @if (request()->hasAny(['search', 'asset', 'type', 'from_date', 'to_date']))
                                    <a href="{{ route('admin.adjustment-history.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 sm:w-auto">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>

                        @if ($dateFilterInvalid)
                            <p class="text-sm text-red-600">Invalid date filter. Please use a valid date and make sure From date is not after To date. The date filter was not applied.</p>
                        @endif
                    </form>
                </div>

                @if ($adjustments->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                        <p class="text-sm font-medium text-slate-500">
                            @if (request()->hasAny(['search', 'asset', 'type', 'from_date', 'to_date']))
                                No adjustment history found for the selected filters.
                            @else
                                No adjustment history found.
                            @endif
                        </p>
                    </div>
                @else
                    <!-- Desktop / tablet: table -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[1000px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/60">
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Date &amp; Time</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">User</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Asset</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Type</th>
                                    <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                    <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Before</th>
                                    <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">After</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Admin</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Reason</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($adjustments as $adjustment)
                                    <tr class="transition-colors hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $adjustment->created_at->format('d M Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium text-[#06142F]">{{ $adjustment->user->name }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="flex items-center gap-2">
                                                <x-coin-logo :symbol="$adjustment->asset" size="h-7 w-7" />
                                                <span class="text-sm text-slate-600">{{ $adjustment->asset }}</span>
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium {{ $adjustment->type === 'add' ? 'text-emerald-600' : 'text-red-600' }}">{{ ucfirst($adjustment->type) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->amount, '0'), '.') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->balance_before, '0'), '.') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->balance_after, '0'), '.') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $adjustment->admin->name }}</td>
                                        <td class="max-w-[220px] truncate px-5 py-3.5 text-sm text-slate-600" title="{{ $adjustment->reason }}">{{ $adjustment->reason }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile: card list -->
                    <div class="space-y-3 bg-slate-50/60 p-4 md:hidden">
                        @foreach ($adjustments as $adjustment)
                            <div class="w-full min-w-0 rounded-2xl bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-[#06142F]">{{ $adjustment->user->name }}</span>
                                    <span class="shrink-0 text-sm font-medium {{ $adjustment->type === 'add' ? 'text-emerald-600' : 'text-red-600' }}">{{ ucfirst($adjustment->type) }}</span>
                                </div>
                                <dl class="mt-2.5 space-y-1.5 border-t border-slate-100 pt-2.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Asset</dt>
                                        <dd class="flex items-center justify-end gap-1.5 text-sm text-slate-600"><x-coin-logo :symbol="$adjustment->asset" size="h-5 w-5" /><span>{{ $adjustment->asset }}</span></dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Amount</dt>
                                        <dd class="text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->amount, '0'), '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Balance Before</dt>
                                        <dd class="text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->balance_before, '0'), '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Balance After</dt>
                                        <dd class="text-sm tabular-nums text-slate-600">{{ rtrim(rtrim($adjustment->balance_after, '0'), '.') }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Admin</dt>
                                        <dd class="text-sm text-slate-600">{{ $adjustment->admin->name }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="shrink-0 text-slate-400">Reason</dt>
                                        <dd class="truncate text-sm text-slate-600" title="{{ $adjustment->reason }}">{{ $adjustment->reason }}</dd>
                                    </div>
                                </dl>
                                <p class="mt-2.5 text-xs text-slate-400">{{ $adjustment->created_at->format('d M Y H:i') }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                        {{ $adjustments->links() }}
                    </div>
                @endif
            </div>

        </div>

        <!--
            Global full-page loading overlay: same mechanism as admin/users/index.blade.php
            and admin/users/show.blade.php. fixed inset-0 (not absolute) so it covers the
            sidebar/topbar too; z-[60] sits above every existing layer in the app.
        -->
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
