@extends('layouts.users')

@section('title', 'Withdrawals')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'approved', 'completed' => 'text-emerald-600',
            'rejected' => 'text-red-600',
            'pending' => 'text-amber-600',
            default => 'text-slate-500',
        };

        $banks = ['BCA', 'Mandiri', 'BNI', 'BRI', 'CIMB Niaga', 'Permata', 'Danamon', 'BTN', 'SeaBank'];
        $providers = ['OVO', 'GoPay', 'DANA', 'ShopeePay', 'LinkAja'];

        // Stats dari data existing tanpa query tambahan
        $pendingCount = $withdrawals->where('status', 'pending')->count();
        $completedCount = $withdrawals->where('status', 'completed')->count();
        $totalAmount = $withdrawals->where('status', 'completed')->sum('amount');
    @endphp

    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Withdrawal</h2>
                        <p class="mt-1 text-sm text-slate-300">Kelola penarikan dan riwayat transaksi penarikan Anda.</p>
                    </div>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Withdrawal</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ $withdrawals->total() }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Menunggu Verifikasi</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-amber-600 tabular-nums">{{ $pendingCount }}</p>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Selesai</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ number_format($totalAmount, 2) }} <span class="text-xs font-semibold text-slate-400">USDT</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 space-y-6 px-4 pb-12 sm:px-6 lg:px-10">

            @if (session('status') === 'withdrawal-submitted')
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    Permintaan penarikan berhasil dikirim dan sedang menunggu peninjauan admin.
                </div>
            @endif

            @if ($errors->isNotEmpty() && $errors->hasAny(['withdrawal_password', 'amount', 'asset', 'destination', 'network', 'account_name']))
                <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                    @foreach ($errors->all() as $message)
                        <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            @unless (auth()->user()->withdrawal_password)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm font-medium text-amber-700">
                        Anda belum mengatur password penarikan (withdrawal password).
                        <a href="{{ route('profile.edit') }}" class="underline hover:text-amber-800">Atur di halaman Profil</a> sebelum mengajukan penarikan.
                    </p>
                </div>
            @endunless

            <!-- New Withdrawal -->
            <div
                x-data="withdrawForm({
                    balances: @js($balances),
                    networks: @js($cryptoNetworks),
                    banks: @js($banks),
                    providers: @js($providers),
                    defaultAsset: @js(old('asset')),
                    defaultMethod: @js(old('method', 'crypto')),
                    defaultNetwork: @js(old('network')),
                    defaultAmount: @js(old('amount')),
                })"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Form Penarikan Baru</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih metode pencairan — form di bawah menyesuaikan secara otomatis.</p>
                </div>

                <form method="POST" action="{{ route('withdrawals.store') }}" @submit.prevent="submitForm($event)" class="p-5 space-y-4">
                @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="asset" value="Asset" hint="Pilih koin" />
                            <select id="asset" name="asset" x-model="asset" required class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">-- Pilih aset --</option>
                                @foreach ($portfolio['holdings'] as $holding)
                                    <option value="{{ $holding['asset'] }}">
                                        {{ $holding['asset'] }} (Saldo tersedia: {{ rtrim(rtrim($holding['balance'], '0'), '.') }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('asset')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="method" value="Metode" hint="Cara pencairan" />
                            <select id="method" name="method" x-model="method" required class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="crypto">Transfer Kripto</option>
                                <option value="bank_transfer">Transfer Bank</option>
                                <option value="e_wallet">E-Wallet</option>
                            </select>
                            <x-input-error :messages="$errors->get('method')" class="mt-2" />
                        </div>
                    </div>

                    {{-- Crypto: network dropdown + wallet address --}}
                    <template x-if="method === 'crypto'">
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="network_crypto" value="Jaringan Kripto" hint="Pilih jaringan pengiriman" />
                                <select id="network_crypto" name="network" x-model="network" required class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach ($cryptoNetworks as $network)
                                        <option value="{{ $network }}">{{ $network }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('network')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="destination_crypto" value="Alamat Wallet Tujuan" hint="Alamat harus sesuai jaringan yang dipilih" />
                                <x-text-input id="destination_crypto" name="destination" type="text" class="mt-1 block w-full" :value="old('destination')" placeholder="Tempel alamat wallet di sini" required />
                                <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                            </div>

                            <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                                <p class="flex items-center gap-2 text-xs font-bold text-red-900">
                                    <svg class="h-4 w-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                                    Periksa Jaringan Sebelum Mengirim
                                </p>
                                <ul class="mt-1.5 space-y-1 text-xs leading-relaxed text-red-800">
                                    <li>&bull; Kirim hanya <span class="font-semibold" x-text="asset || 'aset'"></span> melalui jaringan <span class="font-semibold" x-text="network"></span>. Salah jaringan = dana bisa hilang permanen.</li>
                                    <li>&bull; Salin alamat wallet langsung dari aplikasi wallet Anda, lalu cocokkan beberapa karakter awal &amp; akhir setelah ditempel.</li>
                                </ul>
                            </div>
                        </div>
                    </template>

                    {{-- Bank transfer: bank select + account number + holder name --}}
                    <template x-if="method === 'bank_transfer'">
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="network_bank" value="Bank Tujuan" hint="Rekening penerima dana" />
                                <select id="network_bank" name="network" x-model="bankName" required class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach ($banks as $bank)
                                        <option value="{{ $bank }}">{{ $bank }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('network')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="destination_bank" value="Nomor Rekening Tujuan" hint="Tanpa spasi / tanda hubung" />
                                <x-text-input id="destination_bank" name="destination" type="text" inputmode="numeric" class="mt-1 block w-full" :value="old('destination')" placeholder="Contoh: 1234567890" required />
                                <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="account_name_bank" value="Nama Pemilik Rekening" hint="Sesuai buku tabungan / m-banking" />
                                <x-text-input id="account_name_bank" name="account_name" type="text" class="mt-1 block w-full" :value="old('account_name')" placeholder="Contoh: Budi Santoso" required />
                                <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
                            </div>
                        </div>
                    </template>

                    {{-- E-wallet: provider select + number + holder name --}}
                    <template x-if="method === 'e_wallet'">
                        <div class="space-y-4">
                            <div>
                                <x-input-label for="network_ewallet" value="Jenis E-Wallet" hint="Penyedia e-wallet tujuan" />
                                <select id="network_ewallet" name="network" x-model="provider" required class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach ($providers as $provider)
                                        <option value="{{ $provider }}">{{ $provider }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('network')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="destination_ewallet" value="Nomor E-Wallet Tujuan" hint="Nomor HP terdaftar e-wallet" />
                                <x-text-input id="destination_ewallet" name="destination" type="text" inputmode="numeric" class="mt-1 block w-full" :value="old('destination')" placeholder="Contoh: 081234567890" required />
                                <x-input-error :messages="$errors->get('destination')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="account_name_ewallet" value="Nama Pemilik E-Wallet" hint="Sesuai akun e-wallet" />
                                <x-text-input id="account_name_ewallet" name="account_name" type="text" class="mt-1 block w-full" :value="old('account_name')" placeholder="Contoh: Budi Santoso" required />
                                <x-input-error :messages="$errors->get('account_name')" class="mt-2" />
                            </div>
                        </div>
                    </template>

                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <x-input-label for="amount_display" value="Jumlah Penarikan" hint="Format otomatis: 1.000.000" />
                            <button
                                type="button"
                                @click="allIn()"
                                title="Tarik seluruh saldo aset ini"
                                class="rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 transition hover:bg-blue-100"
                            >
                                All-In
                            </button>
                        </div>
                        <input type="hidden" name="amount" :value="amountRaw">
                        <input
                            type="text"
                            id="amount_display"
                            :value="amountDisplay"
                            @input="onAmountInput($event)"
                            inputmode="decimal"
                            autocomplete="off"
                            placeholder="0"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500"
                        >
                        <p class="mt-1.5 text-xs text-slate-500">
                            Saldo tersedia: <span class="font-mono font-semibold text-[#06142F]" x-text="currentBalanceDisplay"></span>
                            <span class="font-semibold text-[#06142F]" x-text="asset"></span>
                        </p>
                        <template x-if="insufficientBalance">
                            <p class="mt-1 text-xs font-medium text-red-600">Jumlah melebihi saldo yang tersedia.</p>
                        </template>
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="withdrawal_password" value="Password Penarikan" hint="PIN 6 digit" />
                        <x-password-input id="withdrawal_password" name="withdrawal_password" class="mt-1 block w-full" autocomplete="off" inputmode="numeric" maxlength="6" placeholder="••••••" />
                        <x-input-error :messages="$errors->get('withdrawal_password')" class="mt-2" />
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="insufficientBalance || submitting"
                            class="inline-flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition ease-in-out duration-150 hover:bg-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:opacity-50"
                        >
                            <svg x-show="submitting" x-cloak class="mr-2 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="submitting ? 'Memproses...' : 'Kirim Permintaan Penarikan'"></span>
                        </button>
                    </div>
                </form>

                <!-- Result popup -->
                <template x-if="result">
                    <div
                        class="fixed inset-0 z-[110] flex items-center justify-center bg-black/70 p-4"
                        @click.self="closeResult()"
                        @keydown.escape.window="closeResult()"
                    >
                        <div class="modal-pop-in w-full max-w-sm rounded-xl border border-slate-200 bg-white p-6 text-center shadow-2xl">
                            <template x-if="result.type === 'success'">
                                <div>
                                    <div class="relative mx-auto h-16 w-16">
                                        <span class="notif-glow-pulse absolute inset-0 rounded-full bg-emerald-500/40 blur-md"></span>
                                        <span class="icon-pop relative flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 ring-2 ring-emerald-200">
                                            <svg class="h-8 w-8 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path class="check-draw" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                        </span>
                                    </div>
                                    <h4 class="mt-4 text-base font-bold text-[#06142F]">Permintaan Terkirim!</h4>
                                    <template x-for="(message, i) in result.messages" :key="i">
                                        <p class="mt-1.5 text-xs leading-relaxed text-slate-600" x-text="message"></p>
                                    </template>
                                    <button type="button" @click="closeResult()" class="mt-5 w-full rounded-lg bg-blue-600 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-500">
                                        Mengerti
                                    </button>
                                </div>
                            </template>

                            <template x-if="result.type === 'error'">
                                <div>
                                    <div class="shake-x relative mx-auto h-16 w-16">
                                        <span class="notif-glow-pulse absolute inset-0 rounded-full bg-red-500/40 blur-md"></span>
                                        <span class="icon-pop relative flex h-16 w-16 items-center justify-center rounded-full bg-red-50 ring-2 ring-red-200">
                                            <svg class="h-7 w-7 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path class="cross-draw" d="M6 6l12 12M18 6L6 18"/></svg>
                                        </span>
                                    </div>
                                    <h4 class="mt-4 text-base font-bold text-[#06142F]">Permintaan Gagal</h4>
                                    <p class="mt-0.5 text-xs text-slate-500">Periksa penyebab berikut, lalu coba lagi:</p>
                                    <div class="mt-3 space-y-1.5 rounded-lg border border-red-200 bg-red-50 p-3 text-left">
                                        <template x-for="(message, i) in result.messages" :key="i">
                                            <p class="flex items-start gap-1.5 text-xs leading-relaxed text-red-700">
                                                <svg class="mt-0.5 h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c.866 1.5-.213 3.374-1.948 3.374H4.644c-1.73 0-2.813-1.874-1.948-3.374l8.148-14.748c.866-1.5 3.032-1.5 3.898 0l8.261 14.998zM12 15.75h.007v.008H12v-.008z"/></svg>
                                                <span x-text="message"></span>
                                            </p>
                                        </template>
                                    </div>
                                    <button type="button" @click="closeResult()" class="mt-5 w-full rounded-lg border border-slate-200 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                                        Tutup
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <!-- History -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Riwayat Penarikan</h3>
                </div>

                @if ($withdrawals->isEmpty())
                    <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                        <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19.5v-15m0 0l-6.75 6.75M12 4.5l6.75 6.75" /></svg>
                        <p class="text-sm text-slate-400">Belum ada penarikan.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach ($withdrawals as $withdrawal)
                            <div class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-3">
                                        <x-coin-logo :symbol="$withdrawal->asset" size="h-8 w-8" class="text-[11px]" />
                                        <div>
                                            <p class="text-sm font-medium text-[#06142F]">
                                                {{ $withdrawal->asset }}{{ $withdrawal->network ? ' · '.$withdrawal->network : '' }}
                                                &middot; {{ ucwords(str_replace('_', ' ', $withdrawal->method)) }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ $withdrawal->created_at->format('d M Y H:i') }}</p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-mono text-sm font-medium text-[#06142F]">{{ rtrim(rtrim($withdrawal->amount, '0'), '.') }} {{ $withdrawal->asset }}</p>
                                        <p class="mt-1 text-xs font-semibold {{ $statusColor($withdrawal->status) }}">{{ $withdrawal->status }}</p>
                                    </div>
                                </div>

                                <p class="mt-2 break-all text-xs text-slate-500">
                                    Tujuan: {{ $withdrawal->destination }}
                                    @if ($withdrawal->account_name)
                                        &middot; a.n. {{ $withdrawal->account_name }}
                                    @endif
                                </p>

                                @if ($withdrawal->status === 'rejected' && $withdrawal->rejection_reason)
                                    <p class="mt-2 text-sm text-red-600">Alasan ditolak: {{ $withdrawal->rejection_reason }}</p>
                                @endif

                                @if ($withdrawal->admin_message)
                                    <div class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2.5">
                                        <p class="flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" /></svg>
                                            Pesan dari admin
                                        </p>
                                        <p class="mt-1 text-sm leading-relaxed text-slate-700">{{ $withdrawal->admin_message }}</p>

                                        @if ($withdrawal->proof_image)
                                            <a href="{{ $withdrawal->proof_image_url }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 rounded-md border border-emerald-300 bg-white px-2.5 py-1 text-xs font-medium text-emerald-700 transition-colors hover:bg-emerald-50">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M18 6h.008v.008H18V6z"/><circle cx="12" cy="12" r="9"/></svg>
                                                Lihat Bukti Transfer
                                            </a>
                                        @endif
                                    </div>
                                @elseif ($withdrawal->proof_image)
                                    <a href="{{ $withdrawal->proof_image_url }}" target="_blank" rel="noopener" class="mt-2 inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M18 6h.008v.008H18V6z"/><circle cx="12" cy="12" r="9"/></svg>
                                        Lihat Bukti Transfer
                                    </a>
                                @endif

                                @if ($withdrawal->status === 'completed' && $withdrawal->tx_hash)
                                    <p class="mt-2 break-all font-mono text-xs text-slate-500">TX Hash: {{ $withdrawal->tx_hash }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slate-100 px-5 py-4">
                        {{ $withdrawals->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    function withdrawForm({ balances, networks, banks, providers, defaultAsset, defaultMethod, defaultNetwork, defaultAmount }) {
        return {
            balances,
            networks,
            banks,
            providers,
            asset: defaultAsset || '',
            method: ['crypto', 'bank_transfer', 'e_wallet'].includes(defaultMethod) ? defaultMethod : 'crypto',
            network: networks.includes(defaultNetwork) ? defaultNetwork : networks[0],
            bankName: banks.includes(defaultNetwork) ? defaultNetwork : banks[0],
            provider: providers.includes(defaultNetwork) ? defaultNetwork : providers[0],
            amountRaw: defaultAmount !== null && defaultAmount !== undefined && defaultAmount !== '' ? String(defaultAmount) : '',
            amountDisplay: '',
            submitting: false,
            result: null,

            init() {
                this.amountDisplay = this.formatAmount(this.amountRaw);
            },

            get currentBalanceRaw() {
                return this.balances[this.asset] ?? '';
            },

            get currentBalanceDisplay() {
                return this.formatAmount(this.currentBalanceRaw) || '0';
            },

            get insufficientBalance() {
                if (!this.asset || this.amountRaw === '') return false;
                return Number(this.amountRaw) > Number(this.currentBalanceRaw);
            },

            formatAmount(raw) {
                if (raw === '' || raw === null || raw === undefined) return '';
                const [intPart, fracPart] = String(raw).split('.');
                const int = Number(intPart || '0').toLocaleString('id-ID');
                return fracPart !== undefined ? `${int},${fracPart}` : int;
            },

            onAmountInput(event) {
                const cleaned = event.target.value.replace(/[^\d,]/g, '');

                if (cleaned === '') {
                    this.amountRaw = '';
                    this.amountDisplay = '';
                    event.target.value = '';
                    return;
                }

                const [intRaw, ...fracParts] = cleaned.split(',');
                const intPart = intRaw.replace(/^0+(?=\d)/, '') || '0';
                const fracPart = fracParts.length ? fracParts.join('').slice(0, 8) : null;

                this.amountRaw = fracPart !== null ? `${intPart}.${fracPart}` : intPart;
                this.amountDisplay = fracPart !== null
                    ? `${Number(intPart).toLocaleString('id-ID')},${fracPart}`
                    : Number(intPart).toLocaleString('id-ID');

                event.target.value = this.amountDisplay;
            },

            allIn() {
                const raw = String(this.currentBalanceRaw);
                if (!raw || Number(raw) <= 0) return;
                this.amountRaw = raw.replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '');
                this.amountDisplay = this.formatAmount(this.amountRaw);
            },

            async submitForm(event) {
                if ('{{ auth()->user()->kyc_status }}' !== 'verified') {
                    this.$dispatch('open-modal', 'kyc-required');
                    return;
                }
                if (this.submitting) return;

                this.result = null;
                this.submitting = true;

                const form = event.target;

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: new FormData(form),
                    });

                    const data = await res.json().catch(() => ({}));

                    if (res.ok) {
                        const summary = `${this.formatAmount(this.amountRaw) || '0'} ${this.asset || ''}`.trim();
                        form.reset();
                        this.amountRaw = '';
                        this.amountDisplay = '';
                        this.result = {
                            type: 'success',
                            messages: [
                                `Penarikan sebesar ${summary} berhasil diajukan dan sedang menunggu persetujuan admin.`,
                                'Saldo sudah dipotong saat ini juga. Jika permintaan ditolak admin, saldo otomatis dikembalikan ke dompet Anda.',
                            ],
                        };
                    } else {
                        const errors = data.errors ? Object.values(data.errors).flat() : [];
                        this.result = {
                            type: 'error',
                            messages: errors.length ? errors : ['Terjadi kesalahan yang tidak terduga. Silakan coba lagi.'],
                        };
                    }
                } catch (error) {
                    this.result = {
                        type: 'error',
                        messages: ['Koneksi ke server gagal. Periksa koneksi internet Anda, lalu coba lagi.'],
                    };
                } finally {
                    this.submitting = false;
                }
            },

            closeResult() {
                const wasSuccess = this.result && this.result.type === 'success';
                this.result = null;
                if (wasSuccess) window.location.reload();
            },
        };
    }
</script>
@endsection
