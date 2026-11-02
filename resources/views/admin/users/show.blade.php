@extends('layouts.admin')

@section('title', 'User Detail')

@section('content')
    @php
        // Text-only status/role treatment — consistent with
        // admin/users/index.blade.php (components/admin/user-row.blade.php).
        $accountText = $user->account_status === 'frozen'
            ? ['label' => 'Tidak Aktif', 'class' => 'text-red-600']
            : ['label' => 'Aktif', 'class' => 'text-emerald-600'];

        $kycText = match ($user->kyc_status) {
            'verified' => ['label' => 'Verified', 'class' => 'text-emerald-600'],
            'pending' => ['label' => 'Pending', 'class' => 'text-amber-600'],
            'rejected' => ['label' => 'Rejected', 'class' => 'text-red-600'],
            default => ['label' => 'Unverified', 'class' => 'text-slate-400'],
        };

        $roleText = [
            'label' => Str::of($user->role)->ucfirst(),
            'class' => $user->role === 'admin' ? 'text-blue-700 font-semibold' : 'text-slate-600 font-medium',
        ];

        $tradeStatusColor = fn ($status) => match (strtolower($status)) {
            'completed' => 'text-[#06142F]',
            'cancelled', 'rejected' => 'text-red-600',
            default => 'text-slate-500',
        };

        $financialStatusColor = fn ($status) => match (strtolower($status)) {
            'approved' => 'text-[#06142F]',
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
        admin/deposits/show.blade.php. Everything below the header
        reintroduces that horizontal padding on itself (px-4 sm:px-6
        lg:px-10) so cards/text land where they did before.
    -->
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8" x-data="{ loading: false }" @click="if ($event.target.closest('a')) loading = true" @submit="loading = true">

        <!-- Navy hero header + floating profile card, same composition as admin/deposits/show.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-16 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-10 lg:pb-24">
                <h2 class="text-xl font-semibold tracking-tight text-white">User Detail</h2>
                <p class="mt-1 text-sm text-slate-300">Informasi lengkap akun, status, dan aktivitas pengguna.</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.users.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Users</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">User Detail</span>
                </nav>
            </div>

            <!-- Floating profile identity card: pulled up into the header's reserved bottom padding via negative margin, so it overlaps the navy header. -->
            <div class="relative z-10 -mt-10 px-4 sm:-mt-12 sm:px-6 lg:-mt-14 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-4">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-600 text-lg font-semibold text-white">
                                {{ Str::of($user->name)->substr(0, 1)->upper() }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-lg font-semibold text-[#06142F]">{{ $user->name }}</h3>
                                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                                <p class="mt-1 text-sm text-slate-500">
                                    <span class="{{ $roleText['class'] }}">{{ $roleText['label'] }}</span>
                                    <span class="mx-1.5 text-slate-300">&middot;</span>
                                    <span class="font-medium {{ $accountText['class'] }}">{{ $accountText['label'] }}</span>
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('admin.chat.by-user', $user) }}" class="shrink-0 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 hover:text-[#06142F]">
                            Chat User Ini
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <div class="mt-6 px-4 sm:px-6 lg:px-10">

        <!-- Flash messages -->
        @if (session('status') === 'account-frozen')
            <x-auth-session-status class="mb-4" status="Account successfully frozen." />
        @elseif (session('status') === 'account-unfrozen')
            <x-auth-session-status class="mb-4" status="Account successfully unfrozen." />
        @elseif (session('status') === 'account-already-frozen')
            <x-auth-session-status class="mb-4" status="This account is already frozen." />
        @elseif (session('status') === 'account-already-active')
            <x-auth-session-status class="mb-4" status="This account is already active." />
        @elseif (session('status') === 'password-reset')
            <x-auth-session-status class="mb-4" status="Login password successfully reset." />
        @elseif (session('status') === 'withdrawal-password-reset')
            <x-auth-session-status class="mb-4" status="Withdrawal password successfully reset." />
        @elseif (session('status') === 'balance-added')
            <x-auth-session-status class="mb-4" status="Balance successfully added to the wallet." />
        @elseif (session('status') === 'balance-deducted')
            <x-auth-session-status class="mb-4" status="Balance successfully deducted from the wallet." />
        @endif

        @if (session('error') === 'account-freeze-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to freeze this account.</p>
        @elseif (session('error') === 'account-unfreeze-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to unfreeze this account.</p>
        @elseif (session('error') === 'password-reset-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to reset login password.</p>
        @elseif (session('error') === 'withdrawal-password-reset-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to reset withdrawal password.</p>
        @elseif (session('error') === 'balance-add-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to add balance.</p>
        @elseif (session('error') === 'balance-deduct-failed')
            <p class="mb-4 text-sm font-medium text-red-600">Unable to deduct balance.</p>
        @elseif (session('error') === 'invalid-adjustment-action')
            <p class="mb-4 text-sm font-medium text-red-600">Invalid balance adjustment request.</p>
        @endif

        <div class="space-y-4">
            <!-- Account Overview — full-width row, uses the extra horizontal space -->
            <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h3 class="mb-4 text-sm font-semibold text-[#06142F]">Account Overview</h3>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Email</dt>
                        <dd class="mt-1 truncate text-sm font-medium text-[#06142F]">{{ $user->email }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Phone</dt>
                        <dd class="mt-1 truncate text-sm font-medium text-[#06142F]">{{ $user->phone ?? 'N/A' }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Registration Date</dt>
                        <dd class="mt-1 truncate text-sm font-medium text-[#06142F]">{{ $user->created_at->format('d M Y') }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Referral Code</dt>
                        <dd class="mt-1 truncate text-sm font-medium text-[#06142F]">{{ $user->referral_code ?? 'N/A' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Account Status — full-width row, three columns -->
            <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h3 class="mb-4 text-sm font-semibold text-[#06142F]">Account Status</h3>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Role</dt>
                        <dd class="mt-1 truncate text-sm {{ $roleText['class'] }}">{{ $roleText['label'] }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Account Status</dt>
                        <dd class="mt-1 truncate text-sm font-medium {{ $accountText['class'] }}">{{ $accountText['label'] }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">KYC Status</dt>
                        <dd class="mt-1 truncate text-sm font-medium {{ $kycText['class'] }}">{{ $kycText['label'] }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Account Actions (existing freeze/unfreeze + security actions, unchanged logic) -->
            @if ($user->role === 'user')
                <div class="rounded-2xl bg-white shadow-sm">
                    <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                        <h3 class="text-sm font-semibold text-[#06142F]">Account Actions</h3>
                    </div>
                    <div class="divide-y divide-slate-100">
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                            <div>
                                <p class="text-sm font-medium text-[#06142F]">Account Access</p>
                                <p class="mt-0.5 text-xs text-slate-500">Freeze or reactivate this user's account access.</p>
                            </div>
                            @if ($user->account_status === 'frozen')
                                <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'unfreeze-account')" class="shrink-0 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                                    Unfreeze Account
                                </button>
                            @else
                                <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'freeze-account')" class="shrink-0 rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-50">
                                    Freeze Account
                                </button>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                            <div>
                                <p class="text-sm font-medium text-[#06142F]">Login Password</p>
                                <p class="mt-0.5 text-xs text-slate-500">Reset this user's login password.</p>
                            </div>
                            <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'reset-login-password')" class="shrink-0 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                                Reset Login Password
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4 sm:px-6">
                            <div>
                                <p class="text-sm font-medium text-[#06142F]">Withdrawal Password</p>
                                <p class="mt-0.5 text-xs text-slate-500">Reset this user's withdrawal PIN.</p>
                            </div>
                            <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'reset-withdrawal-password')" class="shrink-0 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                                Reset Withdrawal Password
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Asset Overview -->
            <div class="rounded-2xl bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 sm:px-6">
                    <div>
                        <h3 class="text-sm font-semibold text-[#06142F]">Asset Overview</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Wallet balances currently held by this user.</p>
                    </div>
                    @if ($user->role === 'user' && $user->wallets->isNotEmpty())
                        <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'adjust-balance')" class="shrink-0 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">
                            Adjust Balance
                        </button>
                    @endif
                </div>

                @if ($user->wallets->isEmpty())
                    <div class="flex flex-col items-center gap-1 px-6 py-10 text-center">
                        <p class="text-sm font-medium text-slate-500">No wallet data</p>
                        <p class="text-xs text-slate-400">Belum ada data aset yang tersedia untuk akun ini.</p>
                    </div>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 bg-slate-50/60">
                                    <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Asset</th>
                                    <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Balance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($user->wallets as $wallet)
                                    <tr>
                                        <td class="px-5 py-3 sm:px-6">
                                            <span class="flex items-center gap-2">
                                                <x-coin-logo :symbol="$wallet->asset" size="h-7 w-7" />
                                                <span class="text-sm font-medium text-[#06142F]">{{ $wallet->asset }}</span>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono text-sm text-slate-600 sm:px-6">{{ rtrim(rtrim($wallet->balance, '0'), '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($user->wallets as $wallet)
                            <div class="flex items-center justify-between px-5 py-3">
                                <span class="text-sm font-medium text-[#06142F]">{{ $wallet->asset }}</span>
                                <span class="font-mono text-sm text-slate-600">{{ rtrim(rtrim($wallet->balance, '0'), '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Activity -->
            <div>
                <h3 class="mb-4 text-sm font-semibold text-[#06142F]">Activity</h3>

                <div class="space-y-4">
                    <!-- Trading History -->
                    <div class="rounded-2xl bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                            <h4 class="text-sm font-semibold text-[#06142F]">Trading History</h4>
                        </div>

                        @if ($trades->isEmpty())
                            <p class="px-5 py-8 text-center text-sm text-slate-400 sm:px-6">No trading history found.</p>
                        @else
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 bg-slate-50/60">
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Pair</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Side</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Price</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:pr-6">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($trades as $trade)
                                            <tr>
                                                <td class="px-5 py-3 sm:px-6">
                                                    <span class="flex items-center gap-2">
                                                        <x-coin-logo :symbol="$trade->pair" size="h-7 w-7" />
                                                        <span class="text-sm font-medium text-[#06142F]">{{ $trade->pair }}</span>
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3 text-sm text-slate-600">{{ ucfirst($trade->side) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ rtrim(rtrim($trade->amount, '0'), '.') }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ rtrim(rtrim($trade->price, '0'), '.') }}</td>
                                                <td class="px-5 py-3 text-sm font-medium {{ $tradeStatusColor($trade->status) }}">{{ ucfirst($trade->status) }}</td>
                                                <td class="px-5 py-3 text-sm text-slate-400 sm:pr-6">{{ $trade->created_at->format('d M Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="divide-y divide-slate-100 md:hidden">
                                @foreach ($trades as $trade)
                                    <div class="px-5 py-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-2">
                                            <x-coin-logo :symbol="$trade->pair" size="h-6 w-6" class="shrink-0" />
                                            <span class="truncate text-sm font-medium text-[#06142F]">{{ $trade->pair }}</span>
                                        </div>
                                            <span class="text-sm text-slate-600">{{ ucfirst($trade->side) }}</span>
                                        </div>
                                        <dl class="mt-2 space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Amount</dt>
                                                <dd class="text-sm text-slate-600">{{ rtrim(rtrim($trade->amount, '0'), '.') }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Price</dt>
                                                <dd class="text-sm text-slate-600">{{ rtrim(rtrim($trade->price, '0'), '.') }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Status</dt>
                                                <dd class="text-sm font-medium {{ $tradeStatusColor($trade->status) }}">{{ ucfirst($trade->status) }}</dd>
                                            </div>
                                        </dl>
                                        <p class="mt-2 text-xs text-slate-400">{{ $trade->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                                {{ $trades->links() }}
                            </div>
                        @endif
                    </div>

                    <!-- Fast Trading History -->
                    <div class="rounded-2xl bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                            <h4 class="text-sm font-semibold text-[#06142F]">Fast Trading History</h4>
                        </div>

                        @if ($fastTrades->isEmpty())
                            <p class="px-5 py-8 text-center text-sm text-slate-400 sm:px-6">No fast trading history found.</p>
                        @else
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 bg-slate-50/60">
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Pair</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Direction</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Stake</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Result</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Payout</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:pr-6">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($fastTrades as $fastTrade)
                                            <tr>
                                                <td class="px-5 py-3 sm:px-6">
                                                    <span class="flex items-center gap-2">
                                                        <x-coin-logo :symbol="$fastTrade->pair" size="h-7 w-7" />
                                                        <span class="text-sm font-medium text-[#06142F]">{{ $fastTrade->pair }}</span>
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3 text-sm {{ $fastTrade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($fastTrade->side) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ rtrim(rtrim($fastTrade->amount, '0'), '.') }}</td>
                                                <td class="px-5 py-3 text-sm"><x-badge :status="$fastTrade->status" /></td>
                                                <td class="px-5 py-3 text-sm font-medium {{ $fastTrade->result === 'win' ? 'text-emerald-600' : ($fastTrade->result === 'lose' ? 'text-red-600' : 'text-slate-500') }}">{{ $fastTrade->result ? ucfirst($fastTrade->result) : '—' }}</td>
                                                <td class="px-5 py-3 text-sm font-medium {{ $fastTrade->payout_status ? (strtolower($fastTrade->payout_status) === 'completed' || strtolower($fastTrade->payout_status) === 'approved' ? 'text-emerald-600' : (strtolower($fastTrade->payout_status) === 'pending' || strtolower($fastTrade->payout_status) === 'processing' ? 'text-amber-600' : (strtolower($fastTrade->payout_status) === 'failed' || strtolower($fastTrade->payout_status) === 'rejected' || strtolower($fastTrade->payout_status) === 'frozen' ? 'text-red-600' : 'text-slate-500'))) : 'text-slate-500' }}">{{ $fastTrade->payout_status ? ucfirst($fastTrade->payout_status) : '—' }}</td>
                                                <td class="px-5 py-3 text-sm text-slate-400 sm:pr-6">{{ $fastTrade->created_at->format('d M Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="divide-y divide-slate-100 md:hidden">
                                @foreach ($fastTrades as $fastTrade)
                                    <div class="px-5 py-4">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-2">
                                            <x-coin-logo :symbol="$fastTrade->pair" size="h-6 w-6" class="shrink-0" />
                                            <span class="truncate text-sm font-medium text-[#06142F]">{{ $fastTrade->pair }}</span>
                                        </div>
                                            <span class="text-sm {{ $fastTrade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($fastTrade->side) }}</span>
                                        </div>
                                        <dl class="mt-2 space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Stake</dt>
                                                <dd class="text-sm text-slate-600">{{ rtrim(rtrim($fastTrade->amount, '0'), '.') }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Result</dt>
                                                <dd class="text-sm font-medium {{ $fastTrade->result === 'win' ? 'text-emerald-600' : ($fastTrade->result === 'lose' ? 'text-red-600' : 'text-slate-500') }}">{{ $fastTrade->result ? ucfirst($fastTrade->result) : '—' }}</dd>
                                            </div>
                                            @if ($fastTrade->payout_status)
                                                <div class="flex items-center justify-between">
                                                    <dt class="text-xs text-slate-400">Payout</dt>
                                                    <dd class="text-sm font-medium {{ strtolower($fastTrade->payout_status) === 'completed' || strtolower($fastTrade->payout_status) === 'approved' ? 'text-emerald-600' : (strtolower($fastTrade->payout_status) === 'pending' || strtolower($fastTrade->payout_status) === 'processing' ? 'text-amber-600' : (strtolower($fastTrade->payout_status) === 'failed' || strtolower($fastTrade->payout_status) === 'rejected' || strtolower($fastTrade->payout_status) === 'frozen' ? 'text-red-600' : 'text-slate-500')) }}">{{ ucfirst($fastTrade->payout_status) }}</dd>
                                                </div>
                                            @endif
                                        </dl>
                                        <p class="mt-2 text-xs text-slate-400">{{ $fastTrade->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                                {{ $fastTrades->links() }}
                            </div>
                        @endif
                    </div>

                    <!-- Deposit History -->
                    <div class="rounded-2xl bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                            <h4 class="text-sm font-semibold text-[#06142F]">Deposit History</h4>
                        </div>

                        @if ($deposits->isEmpty())
                            <p class="px-5 py-8 text-center text-sm text-slate-400 sm:px-6">No deposit history found.</p>
                        @else
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 bg-slate-50/60">
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Method</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:pr-6">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($deposits as $deposit)
                                            <tr>
                                                <td class="px-5 py-3 text-sm font-medium text-[#06142F] sm:px-6">{{ ucfirst($deposit->method) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span>{{ rtrim(rtrim($deposit->amount, '0'), '.') }}</span>
                                                        <x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" />
                                                        <span>{{ $deposit->asset }}</span>
                                                    </span>
                                                </td>
                                                <td class="px-5 py-3 text-sm font-medium {{ $financialStatusColor($deposit->status) }}">{{ ucfirst($deposit->status) }}</td>
                                                <td class="px-5 py-3 text-sm text-slate-400 sm:pr-6">{{ $deposit->created_at->format('d M Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="divide-y divide-slate-100 md:hidden">
                                @foreach ($deposits as $deposit)
                                    <div class="px-5 py-4">
                                        <span class="text-sm font-medium text-[#06142F]">{{ ucfirst($deposit->method) }}</span>
                                        <dl class="mt-2 space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Amount</dt>
                                                <dd class="flex items-center justify-end gap-1.5 text-sm text-slate-600"><span>{{ rtrim(rtrim($deposit->amount, '0'), '.') }}</span><x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" /><span>{{ $deposit->asset }}</span></dd>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Status</dt>
                                                <dd class="text-sm font-medium {{ $financialStatusColor($deposit->status) }}">{{ ucfirst($deposit->status) }}</dd>
                                            </div>
                                        </dl>
                                        <p class="mt-2 text-xs text-slate-400">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                                {{ $deposits->links() }}
                            </div>
                        @endif
                    </div>

                    <!-- Withdrawal History -->
                    <div class="rounded-2xl bg-white shadow-sm">
                        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
                            <h4 class="text-sm font-semibold text-[#06142F]">Withdrawal History</h4>
                        </div>

                        @if ($withdrawals->isEmpty())
                            <p class="px-5 py-8 text-center text-sm text-slate-400 sm:px-6">No withdrawal history found.</p>
                        @else
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200 bg-slate-50/60">
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:px-6">Method</th>
                                            <th class="px-5 py-2.5 text-right text-xs font-medium uppercase tracking-wide text-slate-500">Amount</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Destination</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500">Status</th>
                                            <th class="px-5 py-2.5 text-xs font-medium uppercase tracking-wide text-slate-500 sm:pr-6">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($withdrawals as $withdrawal)
                                            <tr>
                                                <td class="px-5 py-3 text-sm font-medium text-[#06142F] sm:px-6">{{ ucfirst($withdrawal->method) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">
                                                    <span class="inline-flex items-center gap-1.5">
                                                        <span>{{ rtrim(rtrim($withdrawal->amount, '0'), '.') }}</span>
                                                        <x-coin-logo :symbol="$withdrawal->asset" size="h-5 w-5" />
                                                        <span>{{ $withdrawal->asset }}</span>
                                                    </span>
                                                </td>
                                                <td class="max-w-[160px] truncate px-5 py-3 text-sm text-slate-600" title="{{ $withdrawal->destination }}">{{ $withdrawal->destination }}</td>
                                                <td class="px-5 py-3 text-sm font-medium {{ $financialStatusColor($withdrawal->status) }}">{{ ucfirst($withdrawal->status) }}</td>
                                                <td class="px-5 py-3 text-sm text-slate-400 sm:pr-6">{{ $withdrawal->created_at->format('d M Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="divide-y divide-slate-100 md:hidden">
                                @foreach ($withdrawals as $withdrawal)
                                    <div class="px-5 py-4">
                                        <span class="text-sm font-medium text-[#06142F]">{{ ucfirst($withdrawal->method) }}</span>
                                        <dl class="mt-2 space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Amount</dt>
                                                <dd class="flex items-center justify-end gap-1.5 text-sm text-slate-600"><span>{{ rtrim(rtrim($withdrawal->amount, '0'), '.') }}</span><x-coin-logo :symbol="$withdrawal->asset" size="h-5 w-5" /><span>{{ $withdrawal->asset }}</span></dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-3">
                                                <dt class="shrink-0 text-xs text-slate-400">Destination</dt>
                                                <dd class="truncate text-sm text-slate-600" title="{{ $withdrawal->destination }}">{{ $withdrawal->destination }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <dt class="text-xs text-slate-400">Status</dt>
                                                <dd class="text-sm font-medium {{ $financialStatusColor($withdrawal->status) }}">{{ ucfirst($withdrawal->status) }}</dd>
                                            </div>
                                        </dl>
                                        <p class="mt-2 text-xs text-slate-400">{{ $withdrawal->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                @endforeach
                            </div>

                            <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                                {{ $withdrawals->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

        @if ($user->role === 'user')
            <x-modal name="freeze-account" focusable>
                <form method="post" action="{{ route('admin.users.freeze', $user) }}" class="bg-white p-6">
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Freeze Account</h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Are you sure you want to freeze this account? The user will no longer be able to access the user area until the account is unfrozen.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:opacity-50"
                        >
                            Freeze Account
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="unfreeze-account" focusable>
                <form method="post" action="{{ route('admin.users.unfreeze', $user) }}" class="bg-white p-6">
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Unfreeze Account</h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Are you sure you want to unfreeze this account? The user will be able to access the user area again.
                    </p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            Unfreeze Account
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reset-login-password" :show="$errors->resetLoginPassword->isNotEmpty()" focusable>
                <form
                    method="post"
                    action="{{ route('admin.users.reset-password', $user) }}"
                    class="bg-white p-6"
                    x-effect="! show && $el.reset()"
                >
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Reset Login Password</h2>

                    <p class="mt-1 text-sm text-slate-500">User: {{ $user->email }} <span class="text-slate-600">(reset password login)</span></p>

                    <div class="mt-4">
                        <x-input-label for="reset_password_password" value="New Password" hint="Password login baru" />
                        <x-password-input id="reset_password_password" name="password" class="mt-1" autocomplete="new-password" />
                        <x-input-error :messages="$errors->resetLoginPassword->get('password')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="reset_password_password_confirmation" value="Confirm Password" hint="Ulangi password" />
                        <x-password-input id="reset_password_password_confirmation" name="password_confirmation" class="mt-1" autocomplete="new-password" />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            Reset Password
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reset-withdrawal-password" :show="$errors->resetWithdrawalPassword->isNotEmpty()" focusable>
                <form
                    method="post"
                    action="{{ route('admin.users.reset-withdrawal-password', $user) }}"
                    class="bg-white p-6"
                    x-effect="! show && $el.reset()"
                >
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Reset Withdrawal Password</h2>

                    <p class="mt-1 text-sm text-slate-500">User: {{ $user->email }} <span class="text-slate-600">(reset PIN penarikan)</span></p>

                    <div class="mt-4">
                        <x-input-label for="reset_withdrawal_password" value="New Withdrawal Password" hint="PIN 6 digit baru" />
                        <x-password-input
                            id="reset_withdrawal_password"
                            name="withdrawal_password"
                            class="mt-1"
                            autocomplete="off"
                            inputmode="numeric"
                            maxlength="6"
                        />
                        <x-input-error :messages="$errors->resetWithdrawalPassword->get('withdrawal_password')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="reset_withdrawal_password_confirmation" value="Confirm Withdrawal Password" hint="Ulangi PIN" />
                        <x-password-input
                            id="reset_withdrawal_password_confirmation"
                            name="withdrawal_password_confirmation"
                            class="mt-1"
                            autocomplete="off"
                            inputmode="numeric"
                            maxlength="6"
                        />
                    </div>

                    <p class="mt-2 text-xs text-slate-500">Password must contain exactly 6 numeric digits.</p>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            Reset Password
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="adjust-balance" :show="$errors->adjustBalance->isNotEmpty()" focusable>
                <div
                    class="bg-white p-6"
                    x-data="{
                        step: 'form',
                        asset: @js(old('asset', '')),
                        adjustmentType: @js(old('action', 'add')),
                        amount: @js(old('amount', '')),
                        reason: @js(old('reason', '')),
                        errors: {
                            asset: @js($errors->adjustBalance->first('asset') ?: ''),
                            amount: @js($errors->adjustBalance->first('amount') ?: ''),
                            reason: @js($errors->adjustBalance->first('reason') ?: ''),
                        },
                        reset() {
                            this.step = 'form';
                            this.asset = '';
                            this.adjustmentType = 'add';
                            this.amount = '';
                            this.reason = '';
                            this.errors = { asset: '', amount: '', reason: '' };
                        },
                        validate() {
                            this.errors = { asset: '', amount: '', reason: '' };
                            let valid = true;

                            if (! this.asset) {
                                this.errors.asset = 'Asset is required.';
                                valid = false;
                            }

                            if (this.amount === '' || this.amount === null) {
                                this.errors.amount = 'Amount is required.';
                                valid = false;
                            } else if (isNaN(this.amount) || parseFloat(this.amount) <= 0) {
                                this.errors.amount = 'Amount must be greater than 0.';
                                valid = false;
                            }

                            if (! this.reason.trim()) {
                                this.errors.reason = 'Reason is required.';
                                valid = false;
                            }

                            return valid;
                        },
                        continueToConfirm() {
                            if (this.validate()) {
                                this.step = 'confirm';
                            }
                        },
                    }"
                    x-effect="! show && reset()"
                >
                    <!-- Step 1: Form -->
                    <form x-show="step === 'form'" x-on:submit.prevent.stop="continueToConfirm()">
                        <h2 class="text-base font-semibold text-[#06142F]">Adjust Balance</h2>

                        <p class="mt-1 text-sm text-slate-500">User: {{ $user->email }} <span class="text-slate-600">(ubah saldo manual)</span></p>

                        <div class="mt-4">
                            <x-input-label for="adjust_balance_asset" value="Asset" hint="Pilih wallet" />
                            <select
                                id="adjust_balance_asset"
                                x-model="asset"
                                class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                <option value="">-- Pilih aset --</option>
                                @foreach ($user->wallets as $wallet)
                                    <option value="{{ $wallet->asset }}">{{ $wallet->asset }}</option>
                                @endforeach
                            </select>
                            <p x-show="errors.asset" x-text="errors.asset" class="mt-2 text-sm text-red-600" style="display: none;"></p>
                        </div>

                        <div class="mt-4">
                            <span class="block font-medium text-sm text-slate-600">Adjustment <span class="font-normal text-slate-600">(tambah/kurangi saldo)</span></span>
                            <div class="mt-2 space-y-2">
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="radio" name="adjustment_type" value="add" x-model="adjustmentType" class="border-slate-300 text-blue-600 focus:ring-blue-500">
                                    Add Balance <span class="text-slate-600">(Tambah)</span>
                                </label>
                                <label class="flex items-center gap-2 text-sm text-slate-600">
                                    <input type="radio" name="adjustment_type" value="deduct" x-model="adjustmentType" class="border-slate-300 text-blue-600 focus:ring-blue-500">
                                    Deduct Balance <span class="text-slate-600">(Kurangi)</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-4">
                            <x-input-label for="adjust_balance_amount" value="Amount" hint="Jumlah penyesuaian" />
                            <input
                                type="text"
                                id="adjust_balance_amount"
                                x-model="amount"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="0.00"
                                class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                            <p x-show="errors.amount" x-text="errors.amount" class="mt-2 text-sm text-red-600" style="display: none;"></p>
                        </div>

                        <div class="mt-4">
                            <x-input-label for="adjust_balance_reason" value="Reason" hint="Tercatat di riwayat audit" />
                            <textarea
                                id="adjust_balance_reason"
                                x-model="reason"
                                rows="3"
                                class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            ></textarea>
                            <p x-show="errors.reason" x-text="errors.reason" class="mt-2 text-sm text-red-600" style="display: none;"></p>
                        </div>

                        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                x-on:click="$dispatch('close')"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                            >
                                Continue
                            </button>
                        </div>
                    </form>

                    <!-- Step 2: Confirmation -->
                    <div x-show="step === 'confirm'" style="display: none;">
                        <h2 class="text-base font-semibold text-[#06142F]">Confirm Balance Adjustment</h2>

                        <dl class="mt-4 space-y-3">
                            <div>
                                <dt class="text-xs text-slate-400">User</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $user->email }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Asset</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]" x-text="asset"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Action</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]" x-text="adjustmentType === 'add' ? 'Add Balance' : 'Deduct Balance'"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Amount</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]" x-text="amount + ' ' + asset"></dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Reason</dt>
                                <dd class="mt-0.5 text-sm text-slate-600" x-text="reason"></dd>
                            </div>
                        </dl>

                        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                x-on:click="step = 'form'"
                                class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"
                            >
                                Back
                            </button>

                            <form method="POST" action="{{ route('admin.users.adjust-balance', $user) }}">
                                @csrf
                                <input type="hidden" name="action" :value="adjustmentType">
                                <input type="hidden" name="asset" :value="asset">
                                <input type="hidden" name="amount" :value="amount">
                                <input type="hidden" name="reason" :value="reason">
                                <button
                                    type="submit"
                                    :disabled="loading"
                                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                                >
                                    Confirm
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </x-modal>
        @endif

        <!-- Global full-page loading overlay: same mechanism as admin/users/index.blade.php -->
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
