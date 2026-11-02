@extends('layouts.admin')

@section('title', 'KYC Verification')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'verified' => 'text-emerald-600',
            'pending' => 'text-amber-600',
            'rejected' => 'text-red-600',
            default => 'text-slate-500',
        };
    @endphp

    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/adjustment-history/index.blade.php, admin/users/index.blade.php
        and admin/withdrawals/index.blade.php. Everything below the header
        reintroduces that horizontal padding on itself (px-4 sm:px-6
        lg:px-10) so the card lands where it did before.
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
                <h2 class="text-xl font-semibold tracking-tight text-white">KYC Verification</h2>
                <p class="mt-1 text-sm text-slate-300">Review and approve/reject user identity submissions.</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total KYC</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ $submissions->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Pending</p>
                    <p class="mt-1 text-xl font-semibold text-amber-600 sm:text-2xl">{{ $submissions->where('status', 'pending')->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Verified</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-600 sm:text-2xl">{{ $submissions->where('status', 'verified')->count() }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            <!-- Search, filter & KYC submissions table — unified in one white card -->
            <div class="rounded-2xl bg-white shadow-sm">
                <!-- Search & filter -->
                <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                    <form method="GET" action="{{ route('admin.kyc.index') }}" class="space-y-3">
                        <div>
                            <label for="search" class="sr-only">Search submissions</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                    <x-icon name="search" class="h-4 w-4" />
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

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
                            <div>
                                <label for="status" class="mb-1.5 block text-xs font-medium text-slate-500">Status</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                    <option value="">All</option>
                                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                                    <option value="verified" @selected(request('status') === 'verified')>Verified</option>
                                    <option value="rejected" @selected(request('status') === 'rejected')>Rejected</option>
                                </select>
                            </div>

                            <div class="flex gap-2 lg:col-span-2">
                                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                                    Apply Filters
                                </button>

                                @if (request()->hasAny(['search', 'status']))
                                    <a href="{{ route('admin.kyc.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                                        Reset
                                    </a>
                                @endif
                            </div>
                        </div>
                    </form>
                </div>

                @if ($submissions->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                        <p class="text-sm font-medium text-slate-500">No KYC submissions found.</p>
                    </div>
                @else
                    <!-- Desktop / tablet: table -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/60">
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">User</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Name</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Nationality</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Submitted</th>
                                    <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($submissions as $submission)
                                    <tr class="transition-colors hover:bg-slate-50/70">
                                        <td class="px-5 py-3.5 text-sm font-medium text-[#06142F]">
                                            {{ $submission->user->name }}
                                            <span class="block text-xs font-normal text-slate-500">{{ $submission->user->email }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $submission->name }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ $submission->nationality }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium {{ $statusColor($submission->status) }}">{{ ucfirst($submission->status) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $submission->created_at->format('d M Y H:i') }}</td>
                                        <td class="whitespace-nowrap px-5 py-3.5 text-sm">
                                            <a href="{{ route('admin.kyc.show', $submission) }}" class="font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">View</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile: card list -->
                    <div class="space-y-3 bg-slate-50/60 p-4 md:hidden">
                        @foreach ($submissions as $submission)
                            <div class="w-full min-w-0 rounded-2xl bg-white p-4 shadow-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="truncate text-sm font-medium text-[#06142F]">{{ $submission->user->name }}</span>
                                    <span class="shrink-0 text-sm font-medium {{ $statusColor($submission->status) }}">{{ ucfirst($submission->status) }}</span>
                                </div>
                                <p class="truncate text-xs text-slate-500">{{ $submission->user->email }}</p>
                                <dl class="mt-2.5 space-y-1.5 border-t border-slate-100 pt-2.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Name</dt>
                                        <dd class="text-sm text-slate-600">{{ $submission->name }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Nationality</dt>
                                        <dd class="text-sm text-slate-600">{{ $submission->nationality }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-slate-400">Submitted</dt>
                                        <dd class="text-sm text-slate-600">{{ $submission->created_at->format('d M Y H:i') }}</dd>
                                    </div>
                                </dl>
                                <div class="mt-3 border-t border-slate-100 pt-3 text-right">
                                    <a href="{{ route('admin.kyc.show', $submission) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">View</a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                        {{ $submissions->links() }}
                    </div>
                @endif
            </div>

        </div>

        <!--
            Global full-page loading overlay: same mechanism as admin/users/index.blade.php
            and admin/adjustment-history/index.blade.php.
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
