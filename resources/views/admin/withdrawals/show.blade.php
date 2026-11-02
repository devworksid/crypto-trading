@extends('layouts.admin')

@section('title', 'Withdrawal Detail')

@section('content')
    @php
        $statusColor = match (strtolower($withdrawal->status)) {
            'approved', 'completed' => 'text-emerald-600',
            'rejected' => 'text-red-600',
            'pending' => 'text-amber-600',
            default => 'text-slate-500',
        };

        $networkLabel = match ($withdrawal->method) {
            'bank_transfer' => 'Bank Tujuan',
            'e_wallet' => 'Jenis E-Wallet',
            default => 'Network',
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

        $messageTemplates = [
            'Selamat atas kemenangan Anda! Terima kasih telah bertrading bersama kami. Penarikan Anda sudah kami proses dan dikirim ke alamat tujuan. Kami menantikan momen profit berikutnya — selamat bertrading kembali!',
            'Terima kasih banyak atas kepercayaan Anda kepada kami. Penarikan Anda telah kami proses dan dikirim dengan penuh ketelitian. Jangan ragu untuk kembali bertrading — peluang pasar selalu terbuka dan kami siap melayani Anda 24 jam penuh!',
            'Penarikan Anda telah berhasil kami kirim — bukti transfer terlampir pada notifikasi ini. Terima kasih atas kepercayaan Anda kepada kami. Semoga keuntungan Anda terus bertambah, dan sampai jumpa di transaksi berikutnya!',
            'Terima kasih telah mempercayakan transaksi Anda kepada kami. Penarikan Anda selesai diproses dengan aman. Kami menantikan kunjungan Anda berikutnya — selamat bertrading kembali!',
            'Terima kasih telah bertransaksi bersama kami. Kepercayaan Anda adalah energi utama kami untuk terus memberikan yang terbaik. Pasar sedang penuh peluang — mari kembali bertrading dan raih momentum terbaik Anda bersama kami!',
        ];
    @endphp

    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/deposits/show.blade.php.
    -->
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @click="if ($event.target.closest('a')) loading = true"
    >
        <!-- Navy hero header + floating summary cards, same composition as admin/deposits/show.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Withdrawal Detail</h2>
                <p class="mt-1 text-sm text-slate-300">Informasi lengkap mengenai transaksi withdrawal pengguna.</p>
                <nav aria-label="Breadcrumb" class="mt-2 flex items-center gap-1.5 text-xs">
                    <a href="{{ route('admin.withdrawals.index') }}" class="text-slate-400 transition-colors hover:text-slate-200">Withdrawals</a>
                    <span class="text-slate-500">&gt;</span>
                    <span class="font-medium text-slate-300">Withdrawal Detail</span>
                </nav>
            </div>

            <!-- Overlapping summary cards: pulled up into the header's reserved bottom padding via negative margin, so they float between the navy header and the white content below. -->
            <div class="relative z-10 -mt-6 grid grid-cols-1 gap-4 px-4 sm:-mt-8 sm:grid-cols-3 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Amount</p>
                    <p class="mt-1 flex items-center gap-2 text-xl font-semibold tabular-nums text-[#06142F] sm:text-2xl">
                        {{ $formatAmount($withdrawal->amount) }}
                        <x-coin-logo :symbol="$withdrawal->asset" size="h-6 w-6" />
                        <span class="text-sm font-medium text-slate-400 sm:text-base">{{ $withdrawal->asset }}</span>
                    </p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Status</p>
                    <p class="mt-1 text-xl font-semibold sm:text-2xl {{ $statusColor }}">{{ ucfirst($withdrawal->status) }}</p>
                </div>
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <p class="text-xs text-slate-400">Requested At</p>
                    <p class="mt-1 text-xl font-semibold text-[#06142F] sm:text-2xl">{{ $withdrawal->created_at->format('d M Y') }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">{{ $withdrawal->created_at->format('H:i') }}</p>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            <!-- Flash messages -->
            @if (session('status') === 'withdrawal-approved')
                <x-auth-session-status class="mb-4" status="Withdrawal approved." />
            @elseif (session('status') === 'withdrawal-rejected')
                <x-auth-session-status class="mb-4" status="Withdrawal rejected and balance refunded to the user." />
            @elseif (session('status') === 'withdrawal-completed')
                <x-auth-session-status class="mb-4" status="Withdrawal marked as completed." />
            @endif

            @if (session('error') === 'withdrawal-already-processed')
                <p class="mb-4 text-sm font-medium text-red-600">This withdrawal has already been processed.</p>
            @elseif (session('error'))
                <p class="mb-4 text-sm font-medium text-red-600">Unable to process this action.</p>
            @endif

            <div class="space-y-4">
                <!-- Transaction Details -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Transaction Details</h3>

                    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-slate-400">Withdrawal ID</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">#{{ $withdrawal->id }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Method</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ ucwords(str_replace('_', ' ', $withdrawal->method)) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Asset</dt>
                            <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]"><x-coin-logo :symbol="$withdrawal->asset" size="h-5 w-5" />{{ $withdrawal->asset }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">{{ $networkLabel }}</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $withdrawal->network ?? 'N/A' }}</dd>
                        </div>
                        @if ($withdrawal->account_name)
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-400">Account Name</dt>
                                <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $withdrawal->account_name }}</dd>
                            </div>
                        @endif
                        <div class="min-w-0 sm:col-span-3">
                            <dt class="text-xs text-slate-400">{{ $withdrawal->method === 'crypto' ? 'Destination Address' : 'Nomor Rekening / Tujuan' }}</dt>
                            <dd class="mt-0.5 break-all text-sm font-medium text-[#06142F]">{{ $withdrawal->destination }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Actions -->
                @if ($withdrawal->status === 'pending' || $withdrawal->status === 'approved')
                    <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                        <h3 class="text-sm font-semibold text-[#06142F]">Actions</h3>

                        <div class="mt-4 flex flex-wrap gap-3">
                            @if ($withdrawal->status === 'pending')
                                <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'approve-withdrawal')" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                                    Approve
                                </button>
                                <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'reject-withdrawal')" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-50">
                                    Reject
                                </button>
                            @endif

                            @if ($withdrawal->status === 'approved')
                                <button type="button" x-data="" x-on:click="$dispatch('open-modal', 'complete-withdrawal')" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-blue-700">
                                    Mark as Completed
                                </button>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- User Information -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">User Information</h3>

                    <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Nickname</dt>
                            <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $withdrawal->user->name }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Email</dt>
                            <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $withdrawal->user->email }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">User ID</dt>
                            <dd class="mt-0.5 text-sm font-medium text-[#06142F]">#{{ $withdrawal->user->id }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-400">Phone</dt>
                            <dd class="mt-0.5 truncate text-sm font-medium text-[#06142F]">{{ $withdrawal->user->phone ?? 'N/A' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">KYC Status</dt>
                            <dd class="mt-0.5 text-sm font-medium {{ $withdrawal->user->kyc_status === 'verified' ? 'text-emerald-600' : ($withdrawal->user->kyc_status === 'rejected' ? 'text-red-600' : 'text-amber-600') }}">{{ ucfirst($withdrawal->user->kyc_status ?? 'unverified') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-400">Account Status</dt>
                            <dd class="mt-0.5 text-sm font-medium {{ $withdrawal->user->account_status === 'active' ? 'text-emerald-600' : 'text-red-600' }}">{{ ucfirst($withdrawal->user->account_status) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Aktivitas &amp; Saldo (excl. withdrawal ini)</p>

                        <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-4 lg:grid-cols-4">
                            <div>
                                <dt class="text-xs text-slate-400">Saldo Saat Ini</dt>
                                <dd class="mt-0.5 flex items-center gap-2 text-sm font-medium text-[#06142F]">@if ($stats['current_balance'] !== null)<x-coin-logo :symbol="$withdrawal->asset" size="h-5 w-5" /><span>{{ rtrim(rtrim($stats['current_balance'], '0'), '.') }} {{ $withdrawal->asset }}</span>@else<span>N/A</span>@endif</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Total Withdrawals</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $stats['total_withdrawals'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Pending</dt>
                                <dd class="mt-0.5 text-sm font-medium {{ $stats['pending_withdrawals'] > 0 ? 'text-amber-600' : 'text-[#06142F]' }}">{{ $stats['pending_withdrawals'] }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Completed</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $stats['completed_withdrawals'] }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <a href="{{ route('admin.users.show', $withdrawal->user) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700">View User</a>
                    </div>
                </div>

                <!-- Review Information -->
                <div class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <h3 class="text-sm font-semibold text-[#06142F]">Review Information</h3>

                    @if ($withdrawal->reviewed_by)
                        <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-slate-400">Reviewed By</dt>
                                <dd class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $withdrawal->reviewer->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-400">Reviewed At</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $withdrawal->reviewed_at->format('d M Y H:i') }}</dd>
                            </div>
                        </dl>

                        @if ($withdrawal->status === 'rejected' && $withdrawal->rejection_reason)
                            <div class="mt-4 rounded-lg bg-slate-50 p-4">
                                <dt class="text-xs text-slate-400">Rejection Reason</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $withdrawal->rejection_reason }}</dd>
                            </div>
                        @endif
                    @else
                        <p class="mt-4 text-sm text-slate-500">Not reviewed yet.</p>
                    @endif

                    @if ($withdrawal->status === 'completed')
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <dt class="text-xs text-slate-400">TX Hash</dt>
                            <dd class="mt-0.5 break-all text-sm text-slate-600">{{ $withdrawal->tx_hash ?? 'N/A' }}</dd>
                        </div>
                        @if ($withdrawal->processing_notes)
                            <div class="mt-4 border-t border-slate-200 pt-4">
                                <dt class="text-xs text-slate-400">Processing Notes</dt>
                                <dd class="mt-0.5 text-sm text-slate-600">{{ $withdrawal->processing_notes }}</dd>
                            </div>
                        @endif
                    @endif

                    @if ($withdrawal->admin_message)
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <dt class="text-xs text-slate-400">Pesan untuk User</dt>
                            <dd class="mt-0.5 text-sm text-slate-600">{{ $withdrawal->admin_message }}</dd>
                        </div>
                    @endif
                    @if ($withdrawal->proof_image)
                        <div class="mt-4 border-t border-slate-200 pt-4">
                            <dt class="text-xs text-slate-400">Bukti Transfer</dt>
                            <dd class="mt-1">
                                <a href="{{ $withdrawal->proof_image_url }}" target="_blank" rel="noopener" class="inline-block overflow-hidden rounded-lg ring-1 ring-slate-200/70 transition-opacity hover:opacity-80">
                                    <img src="{{ $withdrawal->proof_image_url }}" alt="Bukti transfer withdrawal #{{ $withdrawal->id }}" class="max-h-40 w-auto object-cover" loading="lazy" />
                                </a>
                            </dd>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($withdrawal->status === 'pending')
            <x-modal name="approve-withdrawal" focusable>
                <form method="post" action="{{ route('admin.withdrawals.approve', $withdrawal) }}" class="bg-white p-6">
                    @csrf
                    <h2 class="text-base font-semibold text-[#06142F]">Approve Withdrawal</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        The user's balance has already been deducted. Approving confirms this withdrawal is ready to be processed off-platform.
                    </p>
                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">Approve</button>
                    </div>
                </form>
            </x-modal>

            <x-modal name="reject-withdrawal" :show="$errors->rejectWithdrawal->isNotEmpty()" focusable>
                <form method="post" action="{{ route('admin.withdrawals.reject', $withdrawal) }}" class="bg-white p-6" x-effect="! show && $el.reset()">
                    @csrf
                    <h2 class="text-base font-semibold text-[#06142F]">Reject Withdrawal</h2>
                    <p class="mt-2 text-sm text-slate-500">The deducted balance will be refunded back to the user's wallet.</p>

                    <div class="mt-4">
                        <x-input-label for="withdrawal_rejection_reason" value="Rejection Reason" hint="Ditampilkan ke user" />
                        <textarea id="withdrawal_rejection_reason" name="rejection_reason" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <x-input-error :messages="$errors->rejectWithdrawal->get('rejection_reason')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-600 disabled:opacity-50">Reject &amp; Refund</button>
                    </div>
                </form>
            </x-modal>
        @endif

        @if ($withdrawal->status === 'approved')
            <x-modal name="complete-withdrawal" :show="$errors->completeWithdrawal->isNotEmpty()" focusable>
                <form method="post" action="{{ route('admin.withdrawals.complete', $withdrawal) }}" enctype="multipart/form-data" class="bg-white p-6" x-effect="! show && $el.reset()">
                    @csrf
                    <h2 class="text-base font-semibold text-[#06142F]">Mark as Completed</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        Enter the transaction hash after you've manually sent the crypto off-platform. Pesan dan bukti transfer akan diteruskan ke notifikasi user.
                    </p>

                    <div class="mt-4">
                        <x-input-label for="tx_hash" value="Kode Transaksi" hint="Otomatis terisi — dapat disesuaikan" />
                        <x-text-input id="tx_hash" name="tx_hash" type="text" class="mt-1 block w-full" :value="$autoTxHash" />
                        <x-input-error :messages="$errors->completeWithdrawal->get('tx_hash')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="admin_message" value="Pesan untuk User (optional)" hint="Tampil di notifikasi user" />
                        <select
                            @change="$event.target.closest('form').querySelector('[name=admin_message]').value = $event.target.value"
                            class="mt-1 block w-full cursor-pointer rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            @foreach ($messageTemplates as $template)
                                <option value="{{ $template }}">{{ Str::limit($template, 52) }}</option>
                            @endforeach
                        </select>
                        <textarea id="admin_message" name="admin_message" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <p class="mt-1.5 text-xs text-slate-400">Pilih pesan di atas untuk mengisi otomatis, lalu sunting sesuai kebutuhan.</p>
                        <x-input-error :messages="$errors->completeWithdrawal->get('admin_message')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="processing_notes" value="Processing Notes (optional)" hint="Catatan internal" />
                        <textarea id="processing_notes" name="processing_notes" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        <x-input-error :messages="$errors->completeWithdrawal->get('processing_notes')" class="mt-2" />
                    </div>

                    <div class="mt-4">
                        <x-input-label for="proof_image" value="Bukti Transfer (optional)" hint="Screenshot bukti pengiriman" />
                        <input id="proof_image" name="proof_image" type="file" accept="image/*" class="mt-1 block w-full cursor-pointer rounded-lg border-slate-300 bg-white text-sm text-slate-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 file:mr-3 file:cursor-pointer file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#06142F] hover:file:bg-slate-200" />
                        <x-input-error :messages="$errors->completeWithdrawal->get('proof_image')" class="mt-2" />
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" x-on:click="$dispatch('close')" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button type="submit" :disabled="loading" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50">Mark as Completed</button>
                    </div>
                </form>
            </x-modal>
        @endif

        <!-- Global full-page loading overlay: same mechanism as admin/deposits/show.blade.php. -->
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
