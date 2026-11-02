@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @pageshow="loading = false"
        @click="const sLink = $event.target.closest('a'); if (sLink && sLink.target !== '_blank') loading = true"
    >
        <!-- Navy hero header section for INDEX page -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Settings</h2>
                <p class="mt-1 text-sm text-slate-300">Kelola pengaturan platform, profil admin, dan keamanan akun Anda.</p>
            </div>
        </div>

        <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10 space-y-6 pb-12">
            @if (session('status'))
                <div class="flex items-center gap-2.5 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3.5 text-sm font-medium text-emerald-600 shadow-sm">
                    <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>
                        {{ match(session('status')) {
                            'settings-updated' => 'Pengaturan platform berhasil disimpan.',
                            'profile-updated' => 'Profil admin berhasil diperbarui.',
                            'password-updated' => 'Password berhasil diubah.',
                            default => 'Pengaturan berhasil diperbarui.',
                        } }}
                    </span>
                </div>
            @endif

            <!-- Pengaturan Umum (General Platform Settings) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-semibold text-[#06142F]">Pengaturan Umum</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Atur nama platform, logo aplikasi, dan favicon yang ditampilkan ke pengguna.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5" x-data="logoEditor()">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="app_name" class="mb-1.5 block text-xs font-medium text-slate-600">Nama Platform</label>
                        <input
                            type="text"
                            id="app_name"
                            name="app_name"
                            value="{{ old('app_name', $settings['app_name'] ?? config('app.name', 'Nexora')) }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                        @error('app_name') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div x-data="{ logoSize: {{ (int) old('logo_size', $settings['logo_size'] ?? 32) }}, savedLogo: {{ !empty($settings['app_logo']) ? 'true' : 'false' }} }">
                        <div>
                            <label class="mb-1.5 block text-xs font-medium text-slate-600">Logo Platform</label>
                            <div class="flex items-center gap-4">
                                <div class="shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1">
                                    <template x-if="staged && staged['app_logo']">
                                        <img :src="staged['app_logo']" alt="Logo baru" x-bind:style="'width: ' + logoSize + 'px; height: auto;'" class="object-contain" />
                                    </template>
                                    <template x-if="(!staged || !staged['app_logo']) && savedLogo">
                                        <img
                                            src="{{ asset('files/' . ($settings['app_logo'] ?? '')) }}"
                                            alt="Logo saat ini"
                                            x-bind:style="'width: ' + logoSize + 'px; height: auto;'"
                                            class="object-contain"
                                        />
                                    </template>
                                    <template x-if="(!staged || !staged['app_logo']) && !savedLogo">
                                        <div
                                            x-bind:style="'width: ' + logoSize + 'px; height: ' + logoSize + 'px;'"
                                            class="flex items-center justify-center rounded-md bg-gradient-to-br from-blue-400 to-blue-600"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" class="h-1/2 w-1/2 text-white">
                                                <path d="M12 2L3 7v10l9 5 9-5V7l-9-5z" fill="currentColor" fill-opacity="0.25" />
                                                <path d="M12 2v20M3 7l9 5 9-5M3 17l9-5 9 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </template>
                                </div>
                                <div class="flex-1">
                                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        Pilih Gambar & Atur
                                        <input
                                            type="file"
                                            id="app_logo"
                                            name="app_logo"
                                            accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp,image/gif,image/bmp"
                                            class="hidden"
                                            @change="openEditor('app_logo', 'Logo Platform', $event)"
                                        />
                                    </label>
                                    <p x-show="staged && staged['app_logo']" x-cloak class="mt-1 flex items-center gap-1 text-xs font-medium text-emerald-600">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                        Logo baru dipilih — klik "Simpan" untuk menerapkan.
                                    </p>
                                    @error('app_logo') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <p class="mt-1.5 text-xs text-slate-400">Format yang didukung: PNG, JPEG, JPG, SVG, WEBP, GIF, BMP. Ukuran maksimal: 4MB.</p>
                        </div>

                        <div class="mt-5">
                            <label for="logo_size" class="mb-1.5 block text-xs font-medium text-slate-600">Ukuran Logo (px)</label>
                            <div class="flex items-center gap-4">
                                <input
                                    type="number"
                                    id="logo_size"
                                    name="logo_size"
                                    x-model="logoSize"
                                    min="16"
                                    max="160"
                                    class="w-32 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                />
                                <span class="text-xs text-slate-400">Lebar logo yang ditampilkan di navbar &amp; sidebar (16–160 px, tinggi menyesuaikan).</span>
                            </div>
                            @error('logo_size') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-600">Favicon</label>
                        <div class="flex items-center gap-4">
                            <template x-if="staged && staged['favicon']">
                                <div class="h-10 w-10 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1">
                                    <img :src="staged['favicon']" alt="Favicon baru" class="h-full w-full object-contain" />
                                </div>
                            </template>
                            @if (!empty($settings['favicon']))
                                <div x-cloak x-show="!(staged && staged['favicon'])" class="h-10 w-10 shrink-0 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-1">
                                    <img src="{{ asset('files/' . $settings['favicon']) }}" alt="Favicon" class="h-full w-full object-contain" />
                                </div>
                            @endif
                            <div class="flex-1">
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                    </svg>
                                    Pilih Gambar & Atur
                                    <input
                                        type="file"
                                        id="favicon"
                                        name="favicon"
                                        accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp,image/gif,image/bmp,image/x-icon"
                                        class="hidden"
                                        @change="openEditor('favicon', 'Favicon', $event)"
                                    />
                                </label>
                                <p x-show="staged && staged['favicon']" x-cloak class="mt-1 flex items-center gap-1 text-xs font-medium text-emerald-600">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                    Favicon baru dipilih — klik "Simpan" untuk menerapkan.
                                </p>
                                @error('favicon') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-400">Ikon kecil pada tab browser. Format: PNG, JPG, SVG, WEBP, GIF, ICO. Jika tidak diisi, logo platform akan digunakan.</p>
                    </div>

                    <!-- Aset Market (Asset Logos) -->
                    <div class="border-t border-slate-100 pt-5">
                        <h4 class="text-sm font-semibold text-[#06142F]">Logo Aset Market</h4>
                        <p class="mt-0.5 text-xs text-slate-500">Pilih gambar untuk setiap aset, lalu atur posisinya (perbesar/perkecil, miringkan, ukuran) sebelum menyimpan. Jika tidak diisi, logo bawaan akan digunakan. Format: PNG, JPG, SVG, WEBP, GIF. Maksimal 4MB per aset.</p>

                        <div class="mt-4 space-y-4">
                            <p x-show="errorMsg" x-cloak x-text="errorMsg" class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-600"></p>

                            @foreach ($assets as $asset)
                                @php
                                    $symbol = $asset['symbol'];
                                    $logoUrl = ! empty($asset['logo']) ? asset('files/' . $asset['logo']) : null;
                                @endphp
                                <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                                    <div class="flex w-64 shrink-0 items-center gap-3">
                                        <div class="relative shrink-0">
                                            <span
                                                x-show="staged['{{ $symbol }}'] || {{ $logoUrl ? "'{$logoUrl}'" : 'null' }}"
                                                x-cloak
                                                class="inline-flex h-11 w-11 items-center justify-center overflow-hidden rounded-full bg-white shadow-sm ring-1 ring-black/10"
                                            >
                                                <img src="{{ $logoUrl ?? '' }}" x-bind:src="staged['{{ $symbol }}'] || {{ $logoUrl ? "'{$logoUrl}'" : 'null' }}" alt="{{ $symbol }}" class="h-full w-full object-contain" />
                                            </span>
                                            <span x-show="!staged['{{ $symbol }}'] && {{ $logoUrl ? 'false' : 'true' }}" x-cloak>
                                                <x-coin-logo :symbol="$symbol" size="h-11 w-11" />
                                            </span>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-[#06142F]">{{ $symbol }}</p>
                                            <p class="truncate text-xs text-slate-500">{{ $asset['name'] }}</p>
                                        </div>
                                    </div>
                                    <div class="min-w-[240px] flex-1">
                                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                            </svg>
                                            Pilih Gambar &amp; Atur
                                            <input
                                                type="file"
                                                name="assets[{{ $symbol }}]"
                                                accept="image/png,image/jpeg,image/jpg,image/svg+xml,image/webp,image/gif,image/bmp"
                                                class="hidden"
                                                @change="openEditor('{{ $symbol }}', 'Aset: {{ $symbol }}', $event)"
                                            />
                                        </label>
                                        <p x-show="staged['{{ $symbol }}']" x-cloak class="mt-1 flex items-center gap-1 text-xs font-medium text-emerald-600">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                            Logo baru dipilih — klik "Simpan" untuk menerapkan.
                                        </p>
                                        @error('assets.' . $symbol) <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @endforeach

                            <!-- Editor modal -->
                            <div x-show="editorOpen" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center p-4" style="background-color: rgba(15, 23, 42, 0.6);">
                                <div class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl sm:p-6" @keydown.escape.window="cancel()">
                                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4">
                                        <div>
                                            <h4 class="text-base font-semibold text-[#06142F]">Atur Logo</h4>
                                            <p class="mt-0.5 text-xs text-slate-500" x-text="title + (fileName ? ' — ' + fileName : '')"></p>
                                        </div>
                                        <button type="button" @click="cancel()" class="rounded-lg p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>

                                    <div class="flex justify-center py-5">
                                        <div
                                            class="relative overflow-hidden rounded-full bg-white shadow-sm ring-1 ring-black/10"
                                            :style="'width:' + previewShow + 'px; height:' + previewShow + 'px;'"
                                        >
                                            <img x-show="src" :src="src" :style="imgStyle" class="absolute left-0 top-0 max-w-none" />
                                        </div>
                                    </div>

                                    <div class="space-y-4">
                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <label class="text-xs font-medium text-slate-600">Zoom</label>
                                                <span class="text-xs font-semibold tabular-nums text-slate-400" x-text="(zoom * 100).toFixed(0) + '%'"></span>
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <button type="button" @click="zoom = Math.max(0.5, Math.round((zoom - 0.1) * 100) / 100)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">−</button>
                                                <input type="range" x-model.number="zoom" min="0.5" max="3" step="0.05" class="w-full" />
                                                <button type="button" @click="zoom = Math.min(3, Math.round((zoom + 0.1) * 100) / 100)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">+</button>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <label class="text-xs font-medium text-slate-600">Miring</label>
                                                <span class="text-xs font-semibold tabular-nums text-slate-400" x-text="angle + '°'"></span>
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <button type="button" @click="rotateBy(-15)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">⟲</button>
                                                <input type="range" x-model.number="angle" min="-180" max="180" step="1" class="w-full" />
                                                <button type="button" @click="rotateBy(15)" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">⟳</button>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-slate-600">Ukuran Hasil</label>
                                            <div class="flex items-center gap-3">
                                                <select x-model.number="outputSize" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-[#06142F] outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                                                    <option :value="64">64 px</option>
                                                    <option :value="96">96 px</option>
                                                    <option :value="128">128 px</option>
                                                    <option :value="192">192 px</option>
                                                    <option :value="256">256 px</option>
                                                </select>
                                                <button type="button" @click="reset()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:border-blue-500 hover:text-blue-600">Reset</button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4">
                                        <button type="button" @click="cancel()" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50">Batal</button>
                                        <button
                                            type="button"
                                            @click="finish()"
                                            :disabled="busy"
                                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                        >
                                            <span x-show="busy" x-cloak class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                            Terapkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700">
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>
            </div>

            <!-- Profil Admin (Admin Profile) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-semibold text-[#06142F]">Profil Admin</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Kelola informasi identitas dan alamat email admin Anda.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.profile.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-medium text-slate-600">Nama Lengkap</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                            @error('name') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-medium text-slate-600">Alamat Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                            @error('email') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700">
                            Perbarui Profil
                        </button>
                    </div>
                </form>
            </div>

            <!-- Ubah Password (Password Security) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h3 class="text-base font-semibold text-[#06142F]">Keamanan Password</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Perbarui kata sandi akun admin untuk menjaga keamanan sistem.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.password.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="mb-1.5 block text-xs font-medium text-slate-600">Password Saat Ini</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                        />
                        @error('current_password') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-medium text-slate-600">Password Baru</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                            @error('password') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-600">Konfirmasi Password Baru</label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700">
                            Ubah Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Global loading overlay -->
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

@section('scripts')
    <script>
        /**
         * Alpine component for the logo editor on the admin Settings page.
         * One shared instance drives every upload target in "Pengaturan Umum":
         * the market asset logos ("BTC", "ETH", …), the platform logo
         * ("app_logo") and the favicon ("favicon"). Flow: the admin picks a
         * file → the modal editor opens → they zoom, tilt (miring), and choose
         * the output size → "Terapkan" re-renders the image on a canvas, drops
         * the resulting PNG into the target's file input (so the normal form
         * submit uploads exactly what they framed), and stages a live preview.
         * Nothing is sent to the server until the settings form is submitted.
         */
        window.logoEditor = function () {
            return {
                // staged[key] holds the baked data-url preview for each target
                // once the admin has framed it.
                staged: {},
                editorOpen: false,
                key: null,
                title: '',
                fileName: '',
                src: '',
                width: 0,
                height: 0,
                zoom: 1,
                angle: 0,
                outputSize: 128,
                busy: false,
                errorMsg: '',
                previewShow: 200,
                _img: null,
                _input: null,

                get imgStyle() {
                    const rad = (this.angle * Math.PI) / 180;
                    const pad = Math.abs(Math.cos(rad)) + Math.abs(Math.sin(rad));
                    const base = this.width
                        ? this.outputSize / Math.min(this.width, this.height)
                        : 1;
                    const scale = base * this.zoom * pad;
                    const w = this.width * scale;
                    const h = this.height * scale;

                    return {
                        width: w + 'px',
                        height: h + 'px',
                        marginLeft: (this.previewShow - w) / 2 + 'px',
                        marginTop: (this.previewShow - h) / 2 + 'px',
                        transform: 'rotate(' + this.angle + 'deg)',
                    };
                },

                openEditor(key, title, event) {
                    const file = event.target.files && event.target.files[0];
                    // Clear immediately so an unfinished edit can never
                    // upload the raw, unframed image with the form.
                    event.target.value = '';

                    if (!file) return;
                    this.errorMsg = '';

                    const allowed = ['image/png', 'image/jpeg', 'image/jpg', 'image/svg+xml', 'image/webp', 'image/gif', 'image/bmp'];
                    if (!allowed.includes(file.type)) {
                        this.errorMsg = 'Format file tidak didukung. Gunakan PNG, JPG, SVG, WEBP, GIF, atau BMP.';
                        return;
                    }
                    if (file.size > 4 * 1024 * 1024) {
                        this.errorMsg = 'Ukuran file melebihi 4MB.';
                        return;
                    }

                    this.key = key;
                    this.title = title;
                    this._input = event.target;
                    this.fileName = file.name;
                    this.zoom = 1;
                    this.angle = 0;
                    this.outputSize = 128;
                    this.busy = false;

                    const url = URL.createObjectURL(file);
                    const img = new Image();

                    this._img = img;
                    img.onload = () => {
                        this.width = img.naturalWidth;
                        this.height = img.naturalHeight;
                        this.src = url;
                        this.editorOpen = true;
                    };
                    img.onerror = () => {
                        URL.revokeObjectURL(url);
                        this.errorMsg = 'File yang dipilih bukan gambar yang valid.';
                    };
                    img.src = url;
                },

                rotateBy(delta) {
                    this.angle = Math.max(-180, Math.min(180, Math.round(this.angle + delta)));
                },

                reset() {
                    this.zoom = 1;
                    this.angle = 0;
                },

                finish() {
                    if (this.busy || !this.src || !this.width) return;
                    this.busy = true;

                    const S = this.outputSize;
                    const rad = (this.angle * Math.PI) / 180;
                    const pad = Math.abs(Math.cos(rad)) + Math.abs(Math.sin(rad));
                    const scale =
                        (S / Math.min(this.width, this.height)) * this.zoom * pad;
                    const w = Math.max(1, Math.round(this.width * scale));
                    const h = Math.max(1, Math.round(this.height * scale));

                    const canvas = document.createElement('canvas');
                    canvas.width = S;
                    canvas.height = S;
                    const ctx = canvas.getContext('2d');

                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, S, S);
                    ctx.translate(S / 2, S / 2);
                    ctx.rotate(rad);
                    ctx.drawImage(this._img, -w / 2, -h / 2, w, h);

                    const dataUrl = canvas.toDataURL('image/png');

                    canvas.toBlob((blob) => {
                        if (blob && this._input) {
                            const file = new File([blob], (this.key || 'logo') + '.png', { type: 'image/png' });
                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(file);
                            this._input.files = dataTransfer.files;
                        }
                        this.staged[this.key] = dataUrl;
                        this.busy = false;
                        this.closeEditor();
                    }, 'image/png');
                },

                cancel() {
                    this.closeEditor();
                },

                closeEditor() {
                    this.editorOpen = false;
                    if (this.src) URL.revokeObjectURL(this.src);
                    this.src = '';
                    this.key = null;
                    this.title = '';
                    this._input = null;
                    this._img = null;
                    this.width = 0;
                    this.height = 0;
                },
            };
        };
    </script>
@endsection
