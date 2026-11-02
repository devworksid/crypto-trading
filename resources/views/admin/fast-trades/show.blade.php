@extends('layouts.admin')

@section('title', 'Fast Trade Detail')

@section('content')
    @php
        $resultColor = match ($fastTrade->result) {
            'win' => 'text-emerald-600',
            'lose' => 'text-red-600',
            default => 'text-slate-500',
        };
    @endphp

    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @pageshow="loading = false"
        @click="const ftLink = $event.target.closest('a'); if (ftLink && ftLink.target !== '_blank') loading = true"
    >
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-16 pt-6 sm:px-6 sm:pb-20 sm:pt-8 lg:px-10 lg:pb-24">
                <h2 class="text-xl font-semibold tracking-tight text-white">Fast Trade Detail</h2>
                <p class="mt-1 text-sm text-slate-300">Position #{{ $fastTrade->id }} trade details and payout settlement.</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.fast-trades.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Fast Trades</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">Position #{{ $fastTrade->id }}</span>
                </nav>
            </div>

            <!-- Floating Trade Identity Card -->
            <div class="relative z-10 -mt-10 px-4 sm:-mt-12 sm:px-6 lg:-mt-14 lg:px-10">
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-600 text-lg font-semibold text-white">
                            {{ Str::of($fastTrade->user->name)->substr(0, 1)->upper() }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="flex items-center gap-2">
                                <x-coin-logo :symbol="$fastTrade->pair" size="h-8 w-8" />
                                <h3 class="truncate text-lg font-semibold text-[#06142F]">{{ $fastTrade->pair }} &middot; <span class="{{ $fastTrade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($fastTrade->side) }}</span></h3>
                            </div>
                                @if ($fastTrade->status === 'active')
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                        Settled
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-sm text-slate-500">Traded by {{ $fastTrade->user->name }} ({{ $fastTrade->user->email }})</p>
                            <p class="text-xs text-slate-400">Position #{{ $fastTrade->id }} &middot; opened {{ $fastTrade->created_at->format('d M Y H:i') }}</p>
                        </div>
                    </div>

                    @if ($fastTrade->result)
                        <div class="text-right">
                            <span class="text-xs text-slate-400">Result</span>
                            <p class="text-lg font-bold {{ $resultColor }}">{{ ucfirst($fastTrade->result) }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10 space-y-4 pb-12">
            @if (session('status') === 'payout-confirmed')
                <x-auth-session-status class="mb-4" status="Payout dikonfirmasi, saldo USDT user sudah ditambahkan." />
            @elseif (session('status') === 'payout-rejected')
                <x-auth-session-status class="mb-4" status="Payout ditolak. Tidak ada saldo yang ditambahkan." />
            @endif

            @if (session('error') === 'payout-not-pending')
                <p class="mb-4 text-sm font-medium text-red-600">Payout ini sudah diproses sebelumnya.</p>
            @elseif (session('error'))
                <p class="mb-4 text-sm font-medium text-red-600">Gagal memproses aksi ini.</p>
            @endif

            <!-- Position Information Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">Position Information</h3>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-slate-400">Pair</dt>
                        <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]"><x-coin-logo :symbol="$fastTrade->pair" size="h-5 w-5" />{{ $fastTrade->pair }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Direction</dt>
                        <dd class="mt-0.5 text-sm font-semibold {{ $fastTrade->side === 'up' ? 'text-emerald-600' : 'text-red-600' }}">{{ strtoupper($fastTrade->side) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Stake</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-[#06142F]">{{ rtrim(rtrim(number_format($fastTrade->amount, 2), '0'), '.') }} USDT</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Duration</dt>
                        <dd class="mt-0.5 text-sm text-slate-600">{{ $fastTrade->duration_seconds }}s</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Payout Multiplier</dt>
                        <dd class="mt-0.5 text-sm text-slate-600">{{ $fastTrade->payout_multiplier }}x</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Status</dt>
                        <dd class="mt-0.5 text-sm">
                            @if ($fastTrade->status === 'active')
                                <span class="font-semibold text-blue-600">Active</span>
                            @else
                                <span class="font-medium text-slate-500">Settled</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Entry Price</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ rtrim(rtrim(number_format($fastTrade->entry_price, 8), '0'), '.') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Exit Price</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $fastTrade->exit_price ? rtrim(rtrim(number_format($fastTrade->exit_price, 8), '0'), '.') : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Result <span class="text-slate-400 font-normal">(otomatis dari harga)</span></dt>
                        <dd class="mt-0.5 text-sm font-semibold {{ $resultColor }}">{{ $fastTrade->result ? ucfirst($fastTrade->result) : 'Pending' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Payout Amount</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-[#06142F]">{{ $fastTrade->payout_amount !== null ? rtrim(rtrim(number_format($fastTrade->payout_amount, 2), '0'), '.').' USDT' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Opened At</dt>
                        <dd class="mt-0.5 text-sm text-slate-600">{{ $fastTrade->created_at->format('d M Y H:i') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">Expires / Settled At</dt>
                        <dd class="mt-0.5 text-sm text-slate-600">{{ ($fastTrade->settled_at ?? $fastTrade->expires_at)->format('d M Y H:i') }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Payout Confirmation Card (if Win result) -->
            @if ($fastTrade->result === 'win')
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Payout Confirmation <span class="font-normal text-xs text-slate-400">(wajib dikonfirmasi admin sebelum saldo bertambah)</span></h3>

                    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-slate-400">Payout Status</dt>
                            <dd class="mt-0.5 text-sm">
                                @if ($fastTrade->payout_status === 'pending')
                                    <span class="font-semibold text-amber-600">Pending</span>
                                @elseif ($fastTrade->payout_status === 'completed')
                                    <span class="font-semibold text-emerald-600">Completed</span>
                                @elseif ($fastTrade->payout_status === 'rejected')
                                    <span class="font-semibold text-red-600">Rejected</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </dd>
                        </div>
                        @if ($fastTrade->payoutConfirmedBy)
                            <div>
                                <dt class="text-xs text-slate-400">Diproses Oleh</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $fastTrade->payoutConfirmedBy->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Diproses Pada</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $fastTrade->payout_confirmed_at->format('d M Y H:i') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($fastTrade->payout_status === 'rejected' && $fastTrade->payout_rejection_reason)
                        <div class="mt-4 rounded-lg border border-red-100 bg-red-50/50 p-4">
                            <dt class="text-xs font-medium text-red-500">Alasan Ditolak</dt>
                            <dd class="mt-1 text-sm text-red-700">{{ $fastTrade->payout_rejection_reason }}</dd>
                        </div>
                    @endif

                    @if ($fastTrade->payout_status === 'pending')
                        <div class="mt-4 flex flex-wrap gap-3 border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                x-data=""
                                x-on:click="$dispatch('open-modal', 'confirm-payout')"
                                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700"
                            >
                                Confirm &amp; Credit Payout
                            </button>
                            <button
                                type="button"
                                x-data=""
                                x-on:click="$dispatch('open-modal', 'reject-payout')"
                                class="inline-flex items-center gap-2 rounded-lg border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50"
                            >
                                Reject Payout
                            </button>
                        </div>
                    @endif
                </div>
            @endif

            <!-- User Information Card -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <h3 class="text-sm font-semibold text-[#06142F]">User Information</h3>

                <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Nickname</dt>
                        <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $fastTrade->user->name }}</dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-400">Email</dt>
                        <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $fastTrade->user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-400">User ID</dt>
                        <dd class="mt-0.5 text-sm font-medium text-[#06142F]">#{{ $fastTrade->user->id }}</dd>
                    </div>
                </dl>

                <div class="mt-4 border-t border-slate-100 pt-4">
                    <a href="{{ route('admin.users.show', $fastTrade->user) }}" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">View User</a>
                </div>
            </div>
        </div>

        @if ($fastTrade->result === 'win' && $fastTrade->payout_status === 'pending')
            <x-modal name="confirm-payout" focusable>
                <form method="post" action="{{ route('admin.fast-trades.confirm-payout', $fastTrade) }}" class="bg-white p-6">
                    @csrf
                    <h2 class="text-base font-semibold text-[#06142F]">Confirm &amp; Credit Payout</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ rtrim(rtrim(number_format($fastTrade->payout_amount, 2), '0'), '.') }} USDT akan langsung ditambahkan ke wallet user
                        ({{ $fastTrade->user->email }}). Hasil menang ini sudah ditentukan otomatis dari harga pasar dan tidak bisa diubah.
                    </p>
                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 disabled:opacity-50">Confirm &amp; Credit</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reject-payout" :show="$errors->rejectPayout->isNotEmpty()" focusable>
                <form method="post" action="{{ route('admin.fast-trades.reject-payout', $fastTrade) }}" class="bg-white p-6" x-effect="! show && $el.reset()">
                    @csrf
                    <h2 class="text-base font-semibold text-[#06142F]">Reject Payout</h2>
                    <p class="mt-2 text-sm text-slate-500">Tidak ada saldo yang akan ditambahkan ke user. Gunakan ini hanya untuk kasus dispute/kecurangan.</p>

                    <div class="mt-4">
                        <x-input-label for="payout_rejection_reason" value="Rejection Reason" hint="Wajib diisi, tercatat di audit" />
                        <textarea id="payout_rejection_reason" name="payout_rejection_reason" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <x-input-error :messages="$errors->rejectPayout->get('payout_rejection_reason')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="inline-flex items-center justify-center rounded-lg border border-red-500/30 px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50">Reject Payout</button>
                    </div>
                </form>
            </x-modal>
        @endif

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
