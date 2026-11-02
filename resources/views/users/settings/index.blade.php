@extends('layouts.users')

@section('title', 'Settings')

@section('content')
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-20 pt-6 sm:px-6 sm:pb-24 sm:pt-8 lg:px-10 lg:pb-28">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Settings</h2>
                        <p class="mt-1 text-sm text-slate-300">Kelola profil dan keamanan akun Anda.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative z-10 -mt-16 space-y-6 px-4 pb-12 sm:-mt-20 sm:px-6 lg:-mt-24 lg:px-10">
            @if (session('status'))
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ match(session('status')) {
                        'profile-updated' => 'Profil berhasil diperbarui.',
                        'password-updated' => 'Password berhasil diubah.',
                        'withdrawal-password-updated' => 'Password withdrawal berhasil diubah.',
                        default => 'Berhasil.',
                    } }}
                </div>
            @endif

            <!-- Profile Settings -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Profil Saya</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Informasi pribadi dan foto profil Anda.</p>
                </div>

                <form method="POST" action="{{ route('settings.profile.update') }}" enctype="multipart/form-data" class="p-5 space-y-5">
                    @csrf
                    @method('PATCH')

                    <!-- Profile Photo -->
                    <div class="flex flex-col items-start gap-4 rounded-lg border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center">
                        <div class="relative">
                            @if ($user->profile_photo)
                                <img src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-full object-cover ring-2 ring-slate-200">
                            @else
                                <span class="flex h-20 w-20 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-2xl font-bold text-white ring-2 ring-slate-200">
                                    {{ Str::of($user->name)->substr(0, 1)->upper() }}
                                </span>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label for="profile_photo" class="block text-sm font-medium text-[#06142F]">Foto Profil</label>
                            <p class="mt-0.5 text-xs text-slate-500">JPG, JPEG atau PNG. Maksimal 2MB.</p>
                            <input
                                type="file"
                                id="profile_photo"
                                name="profile_photo"
                                accept="image/jpeg,image/png,image/jpg"
                                class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-blue-700 hover:file:bg-blue-100"
                            />
                            @error('profile_photo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="name" class="block text-xs font-medium text-slate-700">Nama</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-700">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">Perbarui Profil</button>
                    </div>
                </form>
            </div>

            <!-- Password Settings -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Ubah Password</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui password untuk keamanan akun Anda.</p>
                </div>

                <form method="POST" action="{{ route('settings.password.update') }}" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-medium text-slate-700">Password Saat Ini</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-slate-700">Password Baru</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-medium text-slate-700">Konfirmasi Password Baru</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">Ubah Password</button>
                    </div>
                </form>
            </div>

            <!-- Withdrawal Password -->
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-[#06142F]">Password Withdrawal</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Password khusus yang diperlukan saat melakukan penarikan dana.</p>
                </div>

                <form method="POST" action="{{ route('settings.withdrawal-password.update') }}" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="wd_current_password" class="block text-xs font-medium text-slate-700">Password Login Saat Ini</label>
                        <input
                            type="password"
                            id="wd_current_password"
                            name="current_password"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('current_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="withdrawal_password" class="block text-xs font-medium text-slate-700">Password Withdrawal Baru</label>
                        <input
                            type="password"
                            id="withdrawal_password"
                            name="withdrawal_password"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                        @error('withdrawal_password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="withdrawal_password_confirmation" class="block text-xs font-medium text-slate-700">Konfirmasi Password Withdrawal Baru</label>
                        <input
                            type="password"
                            id="withdrawal_password_confirmation"
                            name="withdrawal_password_confirmation"
                            class="mt-1 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                        />
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-500">Ubah Password Withdrawal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
