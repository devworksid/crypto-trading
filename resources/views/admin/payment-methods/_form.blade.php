@php
    $method = $paymentMethod ?? null;
@endphp

<div x-data="{ type: '{{ old('type', $method->type ?? 'crypto') }}' }" class="space-y-6">
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="type" value="Tipe" />
            <select id="type" name="type" x-model="type" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="crypto">Wallet Kripto</option>
                <option value="bank">Rekening Bank</option>
                <option value="e_wallet">E-Wallet</option>
            </select>
            <x-input-error :messages="$errors->get('type')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="label" value="Label" hint="Ditampilkan ke user/admin" />
            <input type="text" id="label" name="label" value="{{ old('label', $method->label ?? '') }}" placeholder="mis. Bitcoin (BTC) atau BCA - PT Contoh" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
            <x-input-error :messages="$errors->get('label')" class="mt-2" />
        </div>
    </div>

    <!-- Crypto fields -->
    <div x-show="type === 'crypto'" x-cloak class="space-y-5 rounded-xl bg-slate-50/60 p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="asset" value="Asset" hint="mis. BTC, ETH, SOL, SHIB, USDT" />
                <input type="text" id="asset" name="asset" value="{{ old('asset', $method->asset ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <x-input-error :messages="$errors->get('asset')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="chain" value="Jaringan" hint="mis. Bitcoin Network, TRC20 (Tron Network)" />
                <input type="text" id="chain" name="chain" value="{{ old('chain', $method->chain ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <x-input-error :messages="$errors->get('chain')" class="mt-2" />
            </div>
        </div>
        <div>
            <x-input-label for="address" value="Alamat Wallet" hint="Periksa ulang setiap karakter" />
            <input type="text" id="address" name="address" value="{{ old('address', $method->address ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="qr_image" value="QR Code (opsional)" hint="Gambar QR untuk alamat ini" />
            @if (($method->qr_image_url ?? null))
                <img src="{{ $method->qr_image_url }}" alt="QR saat ini" class="mt-2 h-24 w-24 rounded-lg border border-slate-200 bg-white p-1.5">
            @endif
            <input id="qr_image" name="qr_image" type="file" accept="image/*"
                class="mt-2 block w-full text-sm text-slate-500 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100">
            <x-input-error :messages="$errors->get('qr_image')" class="mt-2" />
        </div>
    </div>

    <!-- Bank / e-wallet fields -->
    <div x-show="type !== 'crypto'" x-cloak class="space-y-5 rounded-xl bg-slate-50/60 p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="bank_name" value="Nama Bank / Penyedia E-Wallet" hint="mis. BCA, GoPay, OVO" />
                <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $method->bank_name ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <x-input-error :messages="$errors->get('bank_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="account_number" value="Nomor Rekening / Nomor HP" />
                <input type="text" id="account_number" name="account_number" value="{{ old('account_number', $method->account_number ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
                <x-input-error :messages="$errors->get('account_number')" class="mt-2" />
            </div>
        </div>
        <div>
            <x-input-label for="account_holder" value="Atas Nama" />
            <input type="text" id="account_holder" name="account_holder" value="{{ old('account_holder', $method->account_holder ?? '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">
            <x-input-error :messages="$errors->get('account_holder')" class="mt-2" />
        </div>
        <p class="text-xs text-slate-500">Rekening bank/e-wallet tidak ditampilkan langsung ke user di halaman deposit &mdash; admin merelainya manual lewat chat, karena sifatnya sering berganti. Data di sini hanya untuk catatan/referensi admin.</p>
    </div>

    <div>
        <x-input-label for="notes" value="Catatan (opsional)" />
        <textarea id="notes" name="notes" rows="2" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm transition-colors focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500">{{ old('notes', $method->notes ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $method->is_active ?? true) ? 'checked' : '' }} class="h-4 w-4 rounded border-slate-300 bg-white text-blue-600 focus:ring-blue-500">
        <label for="is_active" class="text-sm text-slate-600">Aktif (tampilkan ke user)</label>
    </div>
</div>
