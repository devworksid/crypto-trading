@extends('layouts.users')

@section('title', 'Deposits')

@section('content')
    @php
        $statusColor = fn ($status) => match (strtolower($status)) {
            'approved', 'completed' => 'text-emerald-600',
            'rejected' => 'text-red-600',
            'pending' => 'text-amber-600',
            default => 'text-slate-500',
        };

        // Stats dari data existing tanpa query tambahan
        $pendingCount = $deposits->where('status', 'pending')->count();
        $completedCount = $deposits->where('status', 'completed')->count();
        $totalAmount = $deposits->where('status', 'completed')->sum('amount');
    @endphp

    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-14 pt-6 sm:px-6 sm:pb-18 sm:pt-8 lg:px-10 lg:pb-22">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Deposit</h2>
                        <p class="mt-1 text-sm text-slate-300">Kelola deposit dan riwayat transaksi setoran Anda.</p>
                    </div>
                </div>
            </div>

            <!-- Floating Top Metrics Cards (Overlapping Hero Header) -->
            <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-medium text-slate-500">Total Deposit</p>
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l-6.75-6.75M12 19.5l6.75-6.75" /></svg>
                            </span>
                        </div>
                        <p class="mt-2 text-xl font-bold tracking-tight text-[#06142F] tabular-nums">{{ $deposits->total() }}</p>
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
            @if (session('status') === 'deposit-submitted')
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    Setoran Anda berhasil dikirim dan sedang menunggu peninjauan admin.
                </div>
            @endif

            @if ($errors->isNotEmpty())
                <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                    @foreach ($errors->all() as $message)
                        <p class="text-sm font-medium text-red-600">{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            <!-- New Deposit Form -->
            <div
                x-data="depositForm({
                    rates: @js($currencyRates),
                    defaultCurrency: @js(array_key_first($currencyRates)),
                    cryptoMethods: @js($cryptoMethods->map(fn ($m) => [
                        'id' => $m->id,
                        'label' => $m->label,
                        'asset' => $m->asset,
                        'chain' => $m->chain,
                        'address' => $m->address,
                        'qr_image_url' => $m->qr_image_url,
                    ])),
                    defaultNetwork: @js($cryptoMethods->first()?->id),
                })"
                class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
            >
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Form Setoran Baru</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih metode setoran, lalu isi jumlahnya. Jika transfer bank/e-wallet, jumlah otomatis dikonversi ke USDT.</p>
                </div>

                <form method="POST" action="{{ route('deposits.store') }}" enctype="multipart/form-data" class="p-5 space-y-4"
                    @submit.prevent="if ('{{ auth()->user()->kyc_status }}' !== 'verified') { $dispatch('open-modal', 'kyc-required'); return; } $el.submit();">
                    @csrf
                    <input type="hidden" name="amount" :value="submittedAmount">

                    <div>
                        <x-input-label for="method" value="Metode Setoran" hint="Cara transfer" />
                        <select
                            id="method"
                            name="method"
                            x-model="method"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                            <option value="crypto">Transfer Kripto (Crypto Transfer)</option>
                            <option value="bank_transfer">Transfer Bank (Bank Transfer)</option>
                            <option value="e_wallet">E-Wallet (OVO, GoPay, dll.)</option>
                        </select>
                        <x-input-error :messages="$errors->get('method')" class="mt-2" />
                    </div>

                <!-- Crypto mode: pick network + amount in that network's asset units -->
                <template x-if="!isFiat && cryptoMethods.length === 0">
                    <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                        Belum ada wallet deposit kripto yang aktif. Hubungi admin untuk info lebih lanjut.
                    </div>
                </template>
                <template x-if="!isFiat && cryptoMethods.length > 0">
                    <div class="space-y-4">
                        <div>
                            <x-input-label for="network" value="Jaringan Deposit" hint="Pilih koin & jaringan" />
                            <select
                                id="network"
                                name="network"
                                x-model="network"
                                class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                @foreach ($cryptoMethods as $m)
                                    <option value="{{ $m->id }}">{{ $m->label }} &middot; {{ $m->chain }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('network')" class="mt-2" />
                        </div>

                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                            <p class="text-xs font-medium text-amber-900">Alamat Deposit (<span x-text="selectedNetwork.chain"></span>)</p>
                            <div class="mt-1.5 flex items-center gap-2">
                                <code class="min-w-0 flex-1 truncate rounded bg-white border border-amber-200 px-2 py-1.5 text-xs text-slate-700" x-text="selectedNetwork.address"></code>
                                <button
                                    type="button"
                                    @click="copyAddress()"
                                    class="shrink-0 rounded-md border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50"
                                    x-text="copied ? 'Tersalin!' : 'Salin'"
                                ></button>
                            </div>
                            <template x-if="selectedNetwork.qr_image_url">
                                <button
                                    type="button"
                                    @click="$dispatch('open-modal', 'qr-zoom')"
                                    class="group relative mt-3 block"
                                    title="Klik untuk perbesar"
                                >
                                    <img :src="selectedNetwork.qr_image_url" alt="QR kode deposit" class="h-36 w-36 rounded-lg border border-slate-200 bg-white p-1.5 transition-opacity group-hover:opacity-80">
                                    <span class="absolute inset-0 flex items-center justify-center rounded-lg bg-slate-950/0 opacity-0 transition-all group-hover:bg-slate-950/40 group-hover:opacity-100">
                                        <span class="flex items-center gap-1 rounded-md bg-white px-2 py-1 text-[10px] font-semibold text-slate-700 shadow-lg">
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607zM10.5 7.5v6m-3-3h6" /></svg>
                                            Perbesar
                                        </span>
                                    </span>
                                </button>
                            </template>
                            <p class="mt-1.5 text-xs text-amber-800">Kirim hanya <span x-text="selectedNetwork.asset"></span> melalui <span x-text="selectedNetwork.chain"></span>. Periksa kembali setiap karakter alamat sebelum mengirim — transaksi kripto tidak dapat dibatalkan.</p>
                        </div>

                        <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                            <p class="flex items-center gap-2 text-xs font-bold text-red-900">
                                <svg class="h-4 w-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                                Waspada Penipuan
                            </p>
                            <ul class="mt-1.5 space-y-1 text-xs leading-relaxed text-red-800">
                                <li>&bull; Hanya kirim ke alamat &amp; QR yang tertera resmi di halaman ini — jangan pernah kirim ke alamat lain yang dikirimkan siapa pun lewat chat, WhatsApp, atau media sosial, meski mengaku admin/CS.</li>
                                <li>&bull; Admin resmi tidak pernah meminta kode OTP, password, atau kunci privat/seed phrase wallet Anda dalam bentuk apa pun.</li>
                                <li>&bull; Jika ragu, konfirmasi dulu lewat tombol Chat Admin di aplikasi ini sebelum mengirim dana.</li>
                            </ul>
                        </div>

                        <div>
                            <x-input-label for="crypto_amount" value="Jumlah" hint="Contoh: 10.000 atau 0,005" />
                            <input
                                type="text"
                                id="crypto_amount"
                                :value="cryptoAmountDisplay"
                                @input="onCryptoAmountInput($event)"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="0"
                                class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500"
                            >
                            <p class="mt-1 text-xs text-slate-500">Masukkan jumlah koin persis sesuai yang Anda kirim (mis. 10.000 atau 0,005), boleh pakai desimal.</p>
                        </div>
                    </div>
                </template>

                <!-- Fiat mode: pick currency + amount, auto-formatted, converted to USDT -->
                <template x-if="isFiat">
                    <div class="space-y-4">
                        <div>
                            <x-input-label for="currency" value="Mata Uang" hint="Mata uang transfer" />
                            <select
                                id="currency"
                                name="currency"
                                x-model="currency"
                                class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            >
                                @foreach ($currencyLabels as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="fiat_amount" value="Jumlah" hint="Contoh: 1.000.000, format otomatis" />
                            <input
                                type="text"
                                id="fiat_amount"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="0"
                                @input="onFiatAmountInput($event)"
                                class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500"
                            >
                            <p class="mt-2 rounded-md bg-blue-50 border border-blue-200 px-3 py-2 text-xs text-blue-700">
                                &asymp; <span x-text="estimatedUsdt" class="font-mono font-semibold"></span> USDT
                                <span class="text-blue-600">(kurs perkiraan: 1 USDT = <span x-text="formattedRate"></span> <span x-text="currency"></span>)</span>
                            </p>
                        </div>

                        <div>
                            <label for="sender_provider" class="block text-sm font-medium text-slate-700" x-text="method === 'bank_transfer' ? 'Bank Pengirim' : 'E-Wallet Pengirim'"></label>
                            <input
                                type="text"
                                id="sender_provider"
                                name="sender_provider"
                                x-model="senderProvider"
                                autocomplete="off"
                                :placeholder="method === 'bank_transfer' ? 'Contoh: BCA, Mandiri, BNI' : 'Contoh: OVO, GoPay, DANA'"
                                class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-blue-500"
                            >
                            <p class="mt-1 text-xs text-slate-500" x-text="method === 'bank_transfer' ? 'Nama bank yang Anda gunakan untuk mengirim (wajib diisi, untuk verifikasi admin).' : 'Nama e-wallet yang Anda gunakan untuk mengirim (wajib diisi, untuk verifikasi admin).'"></p>
                            <x-input-error :messages="$errors->get('sender_provider')" class="mt-2" />
                        </div>

                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-3.5">
                            <p class="flex items-center gap-1.5 text-xs font-semibold text-blue-900">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
                                Rekening berubah-ubah &mdash; konfirmasi ke admin dulu
                            </p>
                            <p class="mt-1 text-xs leading-relaxed text-blue-800">
                                Nomor rekening/e-wallet tujuan tidak ditampilkan di sini karena bisa berganti sewaktu-waktu. Chat admin untuk dapatkan info rekening terbaru sebelum transfer, lalu unggah bukti transfernya di bawah.
                            </p>
                            <button
                                type="button"
                                @click="$dispatch('open-chat')"
                                class="mt-2.5 inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
                                Chat Admin Sekarang
                            </button>
                        </div>

                        <div class="rounded-lg border border-red-200 bg-red-50 p-3">
                            <p class="flex items-center gap-2 text-xs font-bold text-red-900">
                                <svg class="h-4 w-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                                Waspada Penipuan
                            </p>
                            <ul class="mt-1.5 space-y-1 text-xs leading-relaxed text-red-800">
                                <li>&bull; Jangan pernah transfer sebelum mengonfirmasi rekening/e-wallet tujuan lewat tombol Chat Admin resmi di aplikasi ini.</li>
                                <li>&bull; Admin resmi tidak pernah minta transfer ke rekening/e-wallet pribadi karyawan atau pihak ketiga di luar yang dikonfirmasi lewat chat.</li>
                                <li>&bull; Kalau ada yang menghubungi lewat WhatsApp/Telegram/media sosial mengaku admin dan minta transfer, kemungkinan besar itu penipuan — abaikan dan laporkan.</li>
                            </ul>
                        </div>
                    </div>
                </template>

                <div>
                    <x-input-label for="proof_image" value="Bukti Transfer (wajib)" hint="Screenshot bukti transfer" />
                    <input id="proof_image" name="proof_image" type="file" accept="image/*" required
                        class="mt-1 block w-full text-sm text-slate-500 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100">
                    <x-input-error :messages="$errors->get('proof_image')" class="mt-2" />
                </div>

                <div class="flex justify-end">
                    <x-primary-button>Kirim Setoran</x-primary-button>
                </div>
            </form>

            <!-- QR zoom modal -->
            <x-modal name="qr-zoom" maxWidth="sm" focusable>
                <div class="bg-white p-6 text-center">
                    <h2 class="text-base font-bold text-[#06142F]">QR Kode Deposit &mdash; <span x-text="selectedNetwork.asset"></span></h2>
                    <p class="mt-0.5 text-xs text-slate-500" x-text="selectedNetwork.chain"></p>

                    <template x-if="selectedNetwork.qr_image_url">
                        <img :src="selectedNetwork.qr_image_url" alt="QR kode deposit diperbesar" class="mx-auto mt-4 h-64 w-64 rounded-xl border border-slate-200 bg-white p-3">
                    </template>

                    <div class="mt-4 flex items-center gap-2 rounded-lg bg-slate-50 border border-slate-200 px-3 py-2.5">
                        <code class="min-w-0 flex-1 truncate text-left text-xs text-slate-700" x-text="selectedNetwork.address"></code>
                        <button
                            type="button"
                            @click="copyAddress()"
                            class="shrink-0 rounded-md border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-50"
                            x-text="copied ? 'Tersalin!' : 'Salin'"
                        ></button>
                    </div>

                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-left">
                        <p class="flex items-center gap-2 text-xs font-bold text-red-900">
                            <svg class="h-4 w-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
                            Waspada Penipuan
                        </p>
                        <p class="mt-1 text-xs leading-relaxed text-red-800">
                            Pastikan QR/alamat ini persis sama dengan yang Anda scan. Jangan pernah kirim ke QR atau alamat kiriman orang lain yang mengaku admin di luar aplikasi ini.
                        </p>
                    </div>

                    <button type="button" x-on:click="$dispatch('close')" class="mt-5 w-full rounded-lg border border-slate-200 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Tutup
                    </button>
                </div>
            </x-modal>
        </div>

        <!-- History -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4">
                <h3 class="text-sm font-semibold text-[#06142F]">Riwayat Setoran</h3>
            </div>

            @if ($deposits->isEmpty())
                <div class="flex flex-col items-center gap-2 px-5 py-10 text-center">
                    <svg class="h-8 w-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m0 0l-6.75-6.75M12 19.5l6.75-6.75" /></svg>
                    <p class="text-sm text-slate-400">Belum ada setoran.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($deposits as $deposit)
                        <div class="px-5 py-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-3">
                                    <x-coin-logo :symbol="$deposit->asset" size="h-8 w-8" class="text-[11px]" />
                                    <div>
                                        <p class="text-sm font-medium text-[#06142F]">
                                            @if ($deposit->fiat_currency)
                                                {{ $deposit->fiat_currency }} {{ number_format($deposit->fiat_amount, 0, ',', '.') }}
                                            @else
                                                {{ $deposit->asset }}{{ $deposit->network ? ' · '.$deposit->network : '' }}
                                            @endif
                                            &middot; {{ ucwords(str_replace('_', ' ', $deposit->method)) }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-slate-400">{{ $deposit->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-mono text-sm font-medium text-[#06142F]">
                                        {{ rtrim(rtrim(number_format($deposit->amount, 8), '0'), '.') }} {{ $deposit->asset }}
                                    </p>
                                    <p class="mt-1 text-xs font-semibold {{ $statusColor($deposit->status) }}">{{ $deposit->status }}</p>
                                </div>
                            </div>

                            @if ($deposit->status === 'rejected' && $deposit->rejection_reason)
                                <p class="mt-2 text-sm text-red-600">Alasan ditolak: {{ $deposit->rejection_reason }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $deposits->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function depositForm({ rates, defaultCurrency, cryptoMethods, defaultNetwork }) {
        return {
            method: 'crypto',
            currency: defaultCurrency,
            network: defaultNetwork,
            cryptoMethods,
            rates,
            fiatRaw: '',
            fiatDisplay: '',
            cryptoAmount: '',
            cryptoAmountDisplay: '',
            senderProvider: '',
            copied: false,

            get isFiat() {
                return this.method !== 'crypto';
            },

            get selectedNetwork() {
                return this.cryptoMethods.find((m) => m.id == this.network)
                    || { label: '', asset: '', chain: '', address: '', qr_image_url: null };
            },

            copyAddress() {
                navigator.clipboard.writeText(this.selectedNetwork.address).then(() => {
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 1500);
                });
            },

            get formattedRate() {
                return Number(this.rates[this.currency] || 1).toLocaleString('id-ID');
            },

            get estimatedUsdt() {
                if (!this.fiatRaw) return '0.00';
                const rate = this.rates[this.currency] || 1;
                return (Number(this.fiatRaw) / rate).toFixed(2);
            },

            get submittedAmount() {
                return this.isFiat ? this.fiatRaw : this.cryptoAmount;
            },

            onFiatAmountInput(event) {
                const digits = event.target.value.replace(/[^\d]/g, '');
                this.fiatRaw = digits;
                this.fiatDisplay = digits ? Number(digits).toLocaleString('id-ID') : '';
                event.target.value = this.fiatDisplay;
            },

            // Same Indonesian thousands-separator formatting as fast trading's
            // modal input, but decimal-aware since crypto amounts are often
            // fractional (e.g. 0,005 BTC).
            onCryptoAmountInput(event) {
                const cleaned = event.target.value.replace(/[^\d,]/g, '');

                if (cleaned === '') {
                    this.cryptoAmount = '';
                    this.cryptoAmountDisplay = '';
                    event.target.value = '';
                    return;
                }

                const [intRaw, ...fracParts] = cleaned.split(',');
                const intPart = intRaw.replace(/^0+(?=\d)/, '') || '0';
                const fracPart = fracParts.length ? fracParts.join('').slice(0, 8) : null;

                this.cryptoAmount = fracPart !== null ? `${intPart}.${fracPart}` : intPart;
                this.cryptoAmountDisplay = fracPart !== null
                    ? `${Number(intPart).toLocaleString('id-ID')},${fracPart}`
                    : Number(intPart).toLocaleString('id-ID');

                event.target.value = this.cryptoAmountDisplay;
            },
        };
    }
</script>
@endsection
