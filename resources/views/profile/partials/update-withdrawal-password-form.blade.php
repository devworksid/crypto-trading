<section>
    <header>
        <h2 class="text-lg font-medium text-white">
            Password Penarikan (Withdrawal Password)
        </h2>

        <p class="mt-1 text-sm text-slate-400">
            PIN 6 digit yang wajib diisi setiap kali menarik dana, terpisah dari password login Anda.
        </p>
    </header>

    <form method="post" action="{{ route('withdrawal-password.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('put')

        @if (Auth::user()->withdrawal_password)
            <div>
                <x-input-label dark for="current_withdrawal_password" value="Password Penarikan Saat Ini" hint="PIN lama" />
                <x-password-input dark id="current_withdrawal_password" name="current_withdrawal_password" class="mt-1 block w-full" autocomplete="off" inputmode="numeric" maxlength="6" placeholder="••••••" />
                <x-input-error dark :messages="$errors->updateWithdrawalPassword->get('current_withdrawal_password')" class="mt-2" />
            </div>
        @else
            <p class="text-sm text-amber-400">Anda belum mengatur password penarikan. Atur di bawah ini sebelum bisa menarik dana.</p>
        @endif

        <div>
            <x-input-label dark for="withdrawal_password" value="Password Penarikan Baru" hint="6 digit angka" />
            <x-password-input dark id="withdrawal_password" name="withdrawal_password" class="mt-1 block w-full" autocomplete="off" inputmode="numeric" maxlength="6" placeholder="••••••" />
            <x-input-error dark :messages="$errors->updateWithdrawalPassword->get('withdrawal_password')" class="mt-2" />
        </div>

        <div>
            <x-input-label dark for="withdrawal_password_confirmation" value="Konfirmasi Password Penarikan" hint="Ulangi PIN" />
            <x-password-input dark id="withdrawal_password_confirmation" name="withdrawal_password_confirmation" class="mt-1 block w-full" autocomplete="off" inputmode="numeric" maxlength="6" placeholder="••••••" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Simpan</x-primary-button>

            @if (session('status') === 'withdrawal-password-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-slate-400"
                >Tersimpan.</p>
            @endif
        </div>
    </form>
</section>
