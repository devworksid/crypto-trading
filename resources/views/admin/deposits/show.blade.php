@extends('layouts.admin')

@section('title', 'Deposit Detail')

@section('content')
    @php
        $statusMeta = match (strtolower($deposit->status)) {
            'approved' => ['label' => 'Approved', 'class' => 'text-emerald-600'],
            'rejected' => ['label' => 'Rejected', 'class' => 'text-red-600'],
            'pending' => ['label' => 'Pending', 'class' => 'text-amber-600'],
            default => ['label' => ucfirst($deposit->status), 'class' => 'text-slate-500'],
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
    @endphp

    <!--
        -mx-4 sm:-mx-6 lg:-mx-10 -mt-5 sm:-mt-6 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so this page's header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar, instead of sitting inset
        inside a narrower/lower column. Each section below reintroduces the
        horizontal half of that padding on itself (px-4 sm:px-6 lg:px-10) so
        text/cards still land where they did before — only the header
        background now reaches the true top/left/right edges.
    -->
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8" x-data="{ loading: false }" @click="if ($event.target.closest('a')) loading = true" @submit="loading = true">

        <!-- Navy hero header — title, subtitle, breadcrumb. No rounding/border/shadow: a true full-bleed hero band, not a card. -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Deposit Detail</h2>
                <p class="mt-1 text-sm text-slate-300">Informasi lengkap mengenai transaksi deposit pengguna.</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.deposits.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Deposits</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">Deposit Detail</span>
                </nav>
            </div>

            <!-- Overlapping summary cards: pulled up into the header's reserved bottom padding via negative margin, so they float between the navy header and the white content below. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Amount</p>
                    <p class="mt-1 flex items-center gap-2 text-xl font-semibold tabular-nums text-[#06142F] sm:text-2xl">
                        {{ $formatAmount($deposit->amount) }}
                        <x-coin-logo :symbol="$deposit->asset" size="h-6 w-6" />
                        <span class="text-sm font-medium text-slate-400 sm:text-base">{{ $deposit->asset }}</span>
                    </p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Status</p>
                    <p class="mt-1 text-xl font-semibold sm:text-2xl {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Submitted At</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ $deposit->created_at->format('d M Y') }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $deposit->created_at->format('H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">
            <!-- Flash messages -->
            @if (session('status') === 'deposit-approved')
                <x-auth-session-status class="mb-4" status="Deposit approved successfully." />
            @elseif (session('status') === 'deposit-rejected')
                <x-auth-session-status class="mb-4" status="Deposit rejected." />
            @endif

            @if (session('error') === 'deposit-already-processed')
                <p class="mb-4 text-sm font-medium text-red-600">This deposit has already been processed.</p>
            @elseif (session('error') === 'deposit-approve-failed')
                <p class="mb-4 text-sm font-medium text-red-600">Unable to approve deposit.</p>
            @elseif (session('error') === 'deposit-reject-failed')
                <p class="mb-4 text-sm font-medium text-red-600">Unable to reject deposit.</p>
            @endif

            <div class="space-y-4">
                <!-- Transaction Details -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Transaction Details</h3>

                    <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-3 lg:grid-cols-4">
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Deposit ID</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">#{{ $deposit->id }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Method</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ ucwords(str_replace('_', ' ', $deposit->method)) }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Asset</dt>
                            <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]"><x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" />{{ $deposit->asset }}</dd>
                        </div>
                        @if ($deposit->network)
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">Network</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $deposit->network }}</dd>
                            </div>
                        @endif
                        @if ($deposit->sender_provider)
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">{{ $deposit->method === 'bank_transfer' ? 'Bank Pengirim' : 'E-Wallet Pengirim' }}</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $deposit->sender_provider }}</dd>
                            </div>
                        @endif
                        @if ($deposit->fiat_currency)
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">Original Fiat Amount</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $deposit->fiat_currency }} {{ rtrim(rtrim(number_format($deposit->fiat_amount, 2), '0'), '.') }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                @if (strtolower($deposit->status) === 'pending')
                    <!-- Actions -->
                    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                        <h3 class="text-sm font-semibold text-[#06142F]">Actions</h3>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <button
                                type="button"
                                x-data=""
                                x-on:click="$dispatch('open-modal', 'approve-deposit')"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700"
                            >
                                Approve Deposit
                            </button>
                            <button
                                type="button"
                                x-data=""
                                x-on:click="$dispatch('open-modal', 'reject-deposit')"
                                class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-50"
                            >
                                Reject Deposit
                            </button>
                        </div>
                    </div>
                @endif

                <!-- User Information -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-center gap-4">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-blue-600 text-base font-semibold text-white">
                                {{ Str::of($deposit->user->name)->substr(0, 1)->upper() }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-semibold text-[#06142F]">{{ $deposit->user->name }}</h3>
                                <p class="truncate text-sm text-slate-500">
                                    {{ $deposit->user->email }}
                                    <span class="mx-1.5 text-slate-300">&middot;</span>
                                    User ID #{{ $deposit->user->id }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('admin.users.show', $deposit->user) }}" class="shrink-0 text-sm font-medium text-blue-600 transition-colors hover:text-blue-700">
                            View User
                        </a>
                    </div>
                </div>

                <!-- Payment Proof -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Payment Proof</h3>

                    @if ($deposit->proof_image_url)
                        <img
                            src="{{ $deposit->proof_image_url }}"
                            alt="Proof of deposit #{{ $deposit->id }}"
                            class="mt-4 max-h-[60vh] w-full max-w-md rounded-lg object-contain ring-1 ring-slate-200/70"
                        >
                    @else
                        <p class="mt-4 text-sm text-slate-500">No payment proof available.</p>
                    @endif
                </div>

                <!-- Review Information -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Review Information</h3>

                    @if ($deposit->reviewed_by)
                        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">Reviewed By</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $deposit->reviewer->name }}</dd>
                            </div>
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">Reviewed At</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $deposit->reviewed_at->format('d M Y H:i') }}</dd>
                            </div>
                        </dl>

                        @if (strtolower($deposit->status) === 'rejected' && $deposit->rejection_reason)
                            <div class="mt-4 rounded-lg bg-slate-50 p-4">
                                <dt class="text-xs text-slate-400">Rejection Reason</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $deposit->rejection_reason }}</dd>
                            </div>
                        @endif
                    @else
                        <p class="mt-4 text-sm text-slate-500">Not reviewed yet.</p>
                    @endif
                </div>
            </div>
        </div>

        @if (strtolower($deposit->status) === 'pending')
            <x-modal name="approve-deposit" focusable>
                <form method="post" action="{{ route('admin.deposits.approve', $deposit) }}" class="bg-white p-6">
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Approve Deposit</h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Are you sure you want to approve this deposit? The amount will be added to the user's wallet.
                    </p>

                    <dl class="mt-4 space-y-3">
                        <div>
                            <dt class="text-xs text-slate-400">User</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $deposit->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Method</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ ucwords(str_replace('_', ' ', $deposit->method)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Asset</dt>
                            <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]"><x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" />{{ $deposit->asset }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Amount</dt>
                            <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]"><x-coin-logo :symbol="$deposit->asset" size="h-5 w-5" />{{ rtrim(rtrim($deposit->amount, '0'), '.') }} {{ $deposit->asset }}</dd>
                        </div>
                    </dl>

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
                            <span x-show="!loading">Approve Deposit</span>
                            <span x-show="loading" style="display: none;">Approving...</span>
                        </button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reject-deposit" :show="$errors->rejectDeposit->isNotEmpty()" focusable>
                <form
                    method="post"
                    action="{{ route('admin.deposits.reject', $deposit) }}"
                    class="bg-white p-6"
                    x-effect="! show && $el.reset()"
                >
                    @csrf

                    <h2 class="text-base font-semibold text-[#06142F]">Reject Deposit</h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Are you sure you want to reject this deposit? No balance will be added to the user's wallet.
                    </p>

                    <div class="mt-4">
                        <x-input-label for="deposit_rejection_reason" value="Rejection Reason" hint="Ditampilkan ke user" />
                        <textarea
                            id="deposit_rejection_reason"
                            name="rejection_reason"
                            rows="3"
                            class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        ></textarea>
                        <x-input-error :messages="$errors->rejectDeposit->get('rejection_reason')" class="mt-2" />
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
                            class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:opacity-50"
                        >
                            Reject Deposit
                        </button>
                    </div>
                </form>
            </x-modal>
        @endif

        <!-- Global full-page loading overlay: same mechanism as admin/users/show.blade.php. -->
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
