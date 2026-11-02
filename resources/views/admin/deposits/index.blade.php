@extends('layouts.admin')

@section('title', 'Deposits')

@section('content')
    @php
        $statusMeta = fn ($status) => match (strtolower($status)) {
            'approved' => ['label' => 'Approved', 'class' => 'text-emerald-600'],
            'rejected' => ['label' => 'Rejected', 'class' => 'text-red-600'],
            'pending' => ['label' => 'Pending', 'class' => 'text-amber-600'],
            default => ['label' => ucfirst($status), 'class' => 'text-slate-500'],
        };

        // Keeps the full decimal precision already produced by rtrim() below,
        // only adding a thousands separator to the integer part — a plain
        // number_format() on the whole value would round crypto amounts to
        // 2 decimals and lose precision.
        $formatAmount = function ($amount) {
            $trimmed = rtrim(rtrim((string) $amount, '0'), '.');
            if ($trimmed === '' || $trimmed === '-') {
                $trimmed = '0';
            }

            [$intPart, $decPart] = array_pad(explode('.', $trimmed, 2), 2, null);
            $intPart = number_format((float) $intPart);

            return $decPart !== null ? "{$intPart}.{$decPart}" : $intPart;
        };

        $pendingCount = $deposits->where('status', 'pending')->count();
        $approvedCount = $deposits->where('status', 'approved')->count();
        $rejectedCount = $deposits->where('status', 'rejected')->count();
    @endphp

    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/deposits/show.blade.php and admin/users/index.blade.php.
        Everything below the header reintroduces that horizontal padding on
        itself (px-4 sm:px-6 lg:px-10) so cards/text land where they did
        before.
    -->
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @click="if ($event.target.closest('a')) loading = true"
    >
        <!-- Navy hero header + floating summary cards, same composition as admin/deposits/show.blade.php and admin/users/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-8 lg:px-10 lg:pb-16">
                <h2 class="text-xl font-semibold tracking-tight text-white">Deposits</h2>
                <p class="mt-1 text-sm text-slate-300">Kelola dan pantau transaksi deposit pengguna.</p>
            </div>

            <!-- Floating summary cards: pulled up into the header's reserved bottom padding via negative margin, so they overlap the navy header. -->
            <div class="relative z-10 -mt-6 grid grid-cols-2 gap-4 px-4 sm:-mt-8 sm:grid-cols-4 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Total Deposits</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ number_format($deposits->count()) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Pending</p>
                    <p class="mt-1 text-xl font-semibold text-amber-600 sm:text-2xl">{{ number_format($pendingCount) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Approved</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-600 sm:text-2xl">{{ number_format($approvedCount) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Rejected</p>
                    <p class="mt-1 text-xl font-semibold text-red-600 sm:text-2xl">{{ number_format($rejectedCount) }}</p>
                </div>
            </div>
        </div>

    <div class="mt-6 px-4 sm:px-6 lg:px-10">

        <!-- Deposits table card -->
        <div class="rounded-2xl bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-[#06142F]">Daftar Deposits</h3>
                <p class="mt-0.5 text-xs text-slate-500">Transaksi deposit yang diajukan pengguna &middot; {{ number_format($deposits->count()) }} {{ Str::plural('deposit', $deposits->count()) }}</p>
            </div>

            @if ($deposits->isEmpty())
                <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
                    <x-icon name="deposits" class="h-7 w-7 text-slate-300" />
                    <p class="text-sm font-medium text-slate-500">Belum ada data deposit.</p>
                    <p class="text-xs text-slate-400">Transaksi deposit pengguna akan tampil di sini.</p>
                </div>
            @else
                <!-- Desktop / tablet: table -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/60">
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">No</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">User</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Method</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Asset</th>
                                <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Created</th>
                                <th scope="col" class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Proof</th>
                                <th scope="col" class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($deposits as $index => $deposit)
                                @php $status = $statusMeta($deposit->status); @endphp
                                <tr class="transition-colors hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-400">{{ $index + 1 }}</td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-600 text-xs font-semibold text-white">
                                                {{ Str::of($deposit->user->name)->substr(0, 1)->upper() }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium text-[#06142F]">{{ $deposit->user->name }}</p>
                                                <p class="truncate text-xs text-slate-500">{{ $deposit->user->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-600">{{ ucwords(str_replace('_', ' ', $deposit->method)) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5">
                                            <span class="flex items-center gap-2">
                                                <x-coin-logo :symbol="$deposit->asset" size="h-7 w-7" />
                                                <span class="text-sm text-slate-600">{{ $deposit->asset }}{{ $deposit->network ? ' ('.$deposit->network.')' : '' }}</span>
                                            </span>
                                        </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right text-sm tabular-nums text-[#06142F]">{{ $formatAmount($deposit->amount) }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm font-medium {{ $status['class'] }}">{{ $status['label'] }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm text-slate-500">{{ $deposit->created_at->format('d M Y H:i') }}</td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-sm">
                                        @if ($deposit->proof_image)
                                            <button
                                                type="button"
                                                x-data=""
                                                x-on:click="$dispatch('open-modal', 'deposit-proof-{{ $deposit->id }}')"
                                            >
                                                <img
                                                    src="{{ $deposit->proof_image_url }}"
                                                    alt="Proof of deposit #{{ $deposit->id }}"
                                                    class="h-9 w-9 rounded border border-slate-200 object-cover"
                                                >
                                            </button>
                                        @else
                                            <span class="text-slate-400">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                        <a href="{{ route('admin.deposits.show', $deposit) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Mobile: card list -->
                <div class="space-y-3 bg-slate-50/60 p-4 md:hidden">
                    @foreach ($deposits as $deposit)
                        @php $status = $statusMeta($deposit->status); @endphp
                        <div class="w-full min-w-0 rounded-2xl bg-white p-4 shadow-sm">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-semibold text-white">
                                    {{ Str::of($deposit->user->name)->substr(0, 1)->upper() }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-[#06142F]">{{ $deposit->user->name }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $deposit->user->email }}</p>
                                </div>
                                <span class="shrink-0 text-sm font-medium {{ $status['class'] }}">{{ $status['label'] }}</span>
                            </div>

                            <div class="mt-3.5 grid grid-cols-2 gap-x-4 gap-y-2.5 border-t border-slate-100 pt-3.5 text-xs">
                                <div class="min-w-0">
                                    <p class="text-slate-400">Method</p>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ ucwords(str_replace('_', ' ', $deposit->method)) }}</p>
                                </div>
                                <div class="min-w-0">
                                        <p class="text-slate-400">Asset</p>
                                        <div class="mt-0.5 flex items-center gap-1.5">
                                            <x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" />
                                            <p class="text-sm text-slate-600">{{ $deposit->asset }}{{ $deposit->network ? ' ('.$deposit->network.')' : '' }}</p>
                                        </div>
                                    </div>
                                <div class="min-w-0">
                                    <p class="text-slate-400">Amount</p>
                                    <p class="mt-0.5 text-sm tabular-nums text-slate-600">{{ $formatAmount($deposit->amount) }}</p>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-slate-400">Submitted</p>
                                    <p class="mt-0.5 text-sm text-slate-600">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                </div>
                                <div class="col-span-2 min-w-0">
                                    <p class="text-slate-400">Proof</p>
                                    <p class="mt-0.5">
                                        @if ($deposit->proof_image)
                                            <button
                                                type="button"
                                                x-data=""
                                                x-on:click="$dispatch('open-modal', 'deposit-proof-{{ $deposit->id }}')"
                                            >
                                                <img
                                                    src="{{ $deposit->proof_image_url }}"
                                                    alt="Proof of deposit #{{ $deposit->id }}"
                                                    class="h-10 w-10 rounded border border-slate-200 object-cover"
                                                >
                                            </button>
                                        @else
                                            <span class="text-sm text-slate-400">No proof</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="mt-3.5 border-t border-slate-100 pt-3 text-right">
                                <a href="{{ route('admin.deposits.show', $deposit) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">
                                    View
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>

        @foreach ($deposits as $deposit)
            @if ($deposit->proof_image)
                <x-modal :name="'deposit-proof-'.$deposit->id" max-width="lg">
                    <div class="bg-white p-6">
                        <h2 class="text-base font-semibold text-[#06142F]">Proof of Deposit</h2>
                        <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500">{{ $deposit->user->name }} &middot; <x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" /> {{ $deposit->asset }} {{ rtrim(rtrim($deposit->amount, '0'), '.') }}</p>

                        <img
                            src="{{ $deposit->proof_image_url }}"
                            alt="Proof of deposit #{{ $deposit->id }}"
                            class="mt-4 max-h-[70vh] w-full rounded border border-slate-200 object-contain"
                        >

                        <div class="mt-6 flex justify-end">
                            <button
                                type="button"
                                x-on:click="$dispatch('close')"
                                class="rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </x-modal>
            @endif
        @endforeach

        <!--
            Global full-page loading overlay: same mechanism/markup style as
            admin/users/index.blade.php and admin/users/show.blade.php.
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
