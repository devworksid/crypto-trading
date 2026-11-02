@extends('layouts.users')

@section('title', 'KYC Verification')

@section('content')
    <div class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8">
        <!-- Navy hero header section -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-20 pt-6 sm:px-6 sm:pb-24 sm:pt-8 lg:px-10 lg:pb-28">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-semibold tracking-tight text-white">Verifikasi KYC</h2>
                        <p class="mt-1 text-sm text-slate-300">Verifikasi identitas Anda untuk mengakses semua fitur trading.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="relative z-10 -mt-16 space-y-6 px-4 pb-12 sm:-mt-20 sm:px-6 lg:-mt-24 lg:px-10">

            {{-- Alert: submitted --}}
            @if (session('status') === 'kyc-submitted')
                <div class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                    <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <p class="text-sm font-medium text-emerald-700">Data berhasil dikirim. Tim kami akan meninjau dalam 1-2 hari kerja.</p>
                </div>
            @endif

            {{-- Alert: redirect from blocked feature --}}
            @if (session('error') === 'kyc-required')
                <div class="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3">
                    <svg class="h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z"/><path d="M12 15.75h.007v.008H12v-.008z"/></svg>
                    <p class="text-sm font-medium text-amber-700">Anda perlu verifikasi KYC terlebih dahulu untuk mengakses fitur ini.</p>
                </div>
            @endif

            {{-- State: Pending review --}}
            @if ($latestSubmission && $latestSubmission->status === 'pending')
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50">
                                <span class="absolute inset-0 rounded-full border-2 border-slate-100 border-t-amber-500 animate-spin"></span>
                                <svg class="relative h-5 w-5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-[#06142F]">Sedang Ditinjau</h3>
                                <p class="text-xs text-slate-500">Data Anda sedang diverifikasi oleh tim kami.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-slate-500">Nama Lengkap</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->name }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Kewarganegaraan</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">
                                    {{ strtoupper($latestSubmission->citizenship_type) }}
                                    @if ($latestSubmission->citizenship_type === 'wna' && $latestSubmission->country)
                                        — {{ $latestSubmission->country }}
                                    @endif
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Nomor Telepon</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->phone ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Tanggal Lahir</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->date_of_birth?->format('d M Y') ?? '-' }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs text-slate-500">Alamat</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->address ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Pekerjaan</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->occupation ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Nomor Identitas</p>
                                <p class="mt-0.5 text-sm font-medium text-[#06142F]">{{ $latestSubmission->id_number }}</p>
                            </div>
                        </div>
                    </div>
                </div>

            {{-- State: Verified --}}
            @elseif ($user->kyc_status === 'verified')
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="px-5 py-6">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50">
                                <svg class="h-5 w-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4.5 12.75l6 6 9-13.5" /></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-semibold text-[#06142F]">Akun Sudah Terverifikasi</h3>
                                <p class="text-xs text-slate-500">Anda memiliki akses penuh ke semua fitur.</p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="text-sm text-slate-600">Anda dapat melakukan deposit, penarikan, dan trading tanpa batasan.</p>
                            @if ($latestSubmission?->reviewed_at)
                                <p class="mt-1 text-xs text-slate-500">Terverifikasi pada {{ $latestSubmission->reviewed_at->format('d M Y H:i') }}</p>
                            @endif
                        </div>
                    </div>
                </div>

            {{-- State: Form (unverified / rejected) --}}
            @else
                {{-- Rejection notice --}}
                @if ($latestSubmission && $latestSubmission->status === 'rejected')
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                        <div class="flex items-start gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100">
                                <svg class="h-4 w-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-red-700">Pengajuan Ditolak</p>
                                @if ($latestSubmission->rejection_reason)
                                    <p class="mt-1.5 text-sm leading-relaxed text-red-600">{{ $latestSubmission->rejection_reason }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 flex items-center gap-2 rounded-md bg-red-100 px-3 py-2">
                            <svg class="h-4 w-4 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                            <p class="text-xs text-red-700">Silakan perbaiki data dan kirim ulang melalui form di bawah ini.</p>
                        </div>
                    </div>
                @endif

                {{-- Form card --}}
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" x-data="{ citizenshipType: '{{ old('citizenship_type', 'wni') }}' }">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-semibold text-[#06142F]">Data Diri</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Isi data sesuai KTP atau Paspor Anda.</p>
                    </div>

                    <form method="POST" action="{{ route('kyc.store') }}" enctype="multipart/form-data" class="p-5">
                        @csrf

                        @if ($errors->any())
                            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4">
                                <p class="text-sm font-semibold text-red-700">Terdapat kesalahan pada form:</p>
                                <ul class="mt-2 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li class="flex items-start gap-2 text-xs text-red-600">
                                            <span class="mt-0.5 h-1 w-1 shrink-0 rounded-full bg-red-600"></span>
                                            {{ $error }}
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="space-y-4">
                            {{-- Row 1: Name + Citizenship Type --}}
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="name" value="Nama Lengkap" />
                                    <x-text-input id="name" name="name" type="text" class="mt-1.5 block w-full" :value="old('name')" placeholder="Sesuai KTP / Paspor" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="citizenship_type" value="Status Kewarganegaraan" />
                                    <select
                                        id="citizenship_type"
                                        name="citizenship_type"
                                        x-model="citizenshipType"
                                        class="mt-1.5 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                        required
                                    >
                                        <option value="wni">WNI (Warga Negara Indonesia)</option>
                                        <option value="wna">WNA (Warga Negara Asing)</option>
                                    </select>
                                    <x-input-error :messages="$errors->get('citizenship_type')" class="mt-2" />
                                </div>
                            </div>

                            {{-- Row 2: Country (WNA only) --}}
                            <div x-show="citizenshipType === 'wna'" x-transition x-cloak>
                                <x-input-label for="country" value="Negara Asal" />
                                <x-text-input id="country" name="country" type="text" class="mt-1.5 block w-full" :value="old('country')" placeholder="Contoh: Malaysia, Singapura, dll" x-bind:required="citizenshipType === 'wna'" />
                                <x-input-error :messages="$errors->get('country')" class="mt-2" />
                            </div>

                            {{-- Row 3: Nationality + Phone --}}
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="nationality" value="Kewarganegaraan" />
                                    <x-text-input id="nationality" name="nationality" type="text" class="mt-1.5 block w-full" :value="old('nationality')" placeholder="Contoh: Indonesia" required />
                                    <x-input-error :messages="$errors->get('nationality')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="phone" value="Nomor Telepon" />
                                    <x-text-input id="phone" name="phone" type="tel" class="mt-1.5 block w-full" :value="old('phone')" placeholder="Contoh: 08123456789" required />
                                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                                </div>
                            </div>

                            {{-- Row 4: DOB + Occupation --}}
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="date_of_birth" value="Tanggal Lahir" />
                                    <x-text-input id="date_of_birth" name="date_of_birth" type="date" class="mt-1.5 block w-full" :value="old('date_of_birth')" required />
                                    <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="occupation" value="Pekerjaan" />
                                    <x-text-input id="occupation" name="occupation" type="text" class="mt-1.5 block w-full" :value="old('occupation')" placeholder="Contoh: Karyawan, Wiraswasta, dll" required />
                                    <x-input-error :messages="$errors->get('occupation')" class="mt-2" />
                                </div>
                            </div>

                            {{-- Row 5: ID Number --}}
                            <div>
                                <x-input-label for="id_number" value="Nomor Identitas" />
                                <x-text-input id="id_number" name="id_number" type="text" class="mt-1.5 block w-full" :value="old('id_number')" placeholder="Nomor KTP / Paspor" required />
                                <x-input-error :messages="$errors->get('id_number')" class="mt-2" />
                            </div>

                            {{-- Row 6: Address --}}
                            <div>
                                <x-input-label for="address" value="Alamat Lengkap" />
                                <textarea
                                    id="address"
                                    name="address"
                                    rows="2"
                                    class="mt-1.5 block w-full rounded-lg border-slate-200 bg-white px-3.5 py-2.5 text-sm text-[#06142F] shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                    placeholder="Alamat sesuai KTP / domisili"
                                    required
                                >{{ old('address') }}</textarea>
                                <x-input-error :messages="$errors->get('address')" class="mt-2" />
                            </div>

                            <div class="h-px bg-slate-200"></div>

                            {{-- File uploads --}}
                            <div>
                                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Dokumen Identitas</p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div x-data="{ fileName: '' }">
                                        <label for="id_front" class="flex flex-col items-center gap-1.5 rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 px-3 py-5 text-center transition-colors hover:border-blue-300 hover:bg-blue-50 cursor-pointer">
                                            <div x-show="!fileName">
                                                <svg class="mx-auto h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                                                <p class="mt-1 text-xs font-medium text-slate-600">KTP Depan</p>
                                                <p class="text-[10px] text-slate-500">Klik untuk upload</p>
                                            </div>
                                            <div x-show="fileName" x-cloak>
                                                <svg class="mx-auto h-6 w-6 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <p class="mt-1 text-xs font-medium text-emerald-700 truncate max-w-[120px] mx-auto" x-text="fileName"></p>
                                                <p class="text-[10px] text-slate-500">Klik untuk ganti</p>
                                            </div>
                                        </label>
                                        <input id="id_front" name="id_front" type="file" accept="image/jpeg,image/png" required class="hidden" x-on:change="fileName = $event.target.files[0]?.name ?? ''">
                                        <x-input-error :messages="$errors->get('id_front')" class="mt-2" />
                                    </div>
                                    <div x-data="{ fileName: '' }">
                                        <label for="id_back" class="flex flex-col items-center gap-1.5 rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 px-3 py-5 text-center transition-colors hover:border-blue-300 hover:bg-blue-50 cursor-pointer">
                                            <div x-show="!fileName">
                                                <svg class="mx-auto h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                                                <p class="mt-1 text-xs font-medium text-slate-600">KTP Belakang</p>
                                                <p class="text-[10px] text-slate-500">Klik untuk upload</p>
                                            </div>
                                            <div x-show="fileName" x-cloak>
                                                <svg class="mx-auto h-6 w-6 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <p class="mt-1 text-xs font-medium text-emerald-700 truncate max-w-[120px] mx-auto" x-text="fileName"></p>
                                                <p class="text-[10px] text-slate-500">Klik untuk ganti</p>
                                            </div>
                                        </label>
                                        <input id="id_back" name="id_back" type="file" accept="image/jpeg,image/png" required class="hidden" x-on:change="fileName = $event.target.files[0]?.name ?? ''">
                                        <x-input-error :messages="$errors->get('id_back')" class="mt-2" />
                                    </div>
                                    <div x-data="{ fileName: '' }">
                                        <label for="selfie" class="flex flex-col items-center gap-1.5 rounded-lg border-2 border-dashed border-slate-200 bg-slate-50 px-3 py-5 text-center transition-colors hover:border-blue-300 hover:bg-blue-50 cursor-pointer">
                                            <div x-show="!fileName">
                                                <svg class="mx-auto h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                                                <p class="mt-1 text-xs font-medium text-slate-600">Selfie + KTP</p>
                                                <p class="text-[10px] text-slate-500">Pegang KTP</p>
                                            </div>
                                            <div x-show="fileName" x-cloak>
                                                <svg class="mx-auto h-6 w-6 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <p class="mt-1 text-xs font-medium text-emerald-700 truncate max-w-[120px] mx-auto" x-text="fileName"></p>
                                                <p class="text-[10px] text-slate-500">Klik untuk ganti</p>
                                            </div>
                                        </label>
                                        <input id="selfie" name="selfie" type="file" accept="image/jpeg,image/png" required class="hidden" x-on:change="fileName = $event.target.files[0]?.name ?? ''">
                                        <x-input-error :messages="$errors->get('selfie')" class="mt-2" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-200 pt-4">
                            <p class="text-xs text-slate-500">Proses 1-2 hari kerja</p>
                            <x-primary-button>Kirim Data KYC</x-primary-button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
