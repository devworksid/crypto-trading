@extends('layouts.admin')

@section('title', 'Sidebar')

@section('content')
    @php
        $themeLabels = [
            'background' => 'Warna Background',
            'border' => 'Warna Border',
            'active_background' => 'Background Menu Aktif',
            'active_text' => 'Teks Menu Aktif',
            'text' => 'Warna Teks',
            'icon' => 'Warna Ikon',
            'section_title' => 'Warna Judul Section',
        ];
        $roleTitles = [
            'admin' => 'Sidebar Admin',
            'user' => 'Sidebar Pengguna',
        ];
    @endphp

    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @pageshow="loading = false"
        @click="const sLink = $event.target.closest('a'); if (sLink && sLink.target !== '_blank') loading = true"
    >
        <!-- Navy hero header -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-12 pt-6 sm:px-6 sm:pb-16 sm:pt-8 lg:px-10 lg:pb-20">
                <h2 class="text-xl font-semibold tracking-tight text-white">Sidebar</h2>
                <p class="mt-1 text-sm text-slate-300">Atur warna tema, judul section, dan menu di setiap sidebar (Admin &amp; Pengguna).</p>
            </div>
        </div>

        <div class="relative z-10 -mt-8 px-4 sm:-mt-10 sm:px-6 lg:-mt-12 lg:px-10 space-y-6 pb-12">
            @if (session('status'))
                <div class="flex items-center gap-2.5 rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3.5 text-sm font-medium text-emerald-600 shadow-sm">
                    <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ session('status') === 'sidebar-updated' ? 'Pengaturan sidebar berhasil disimpan.' : 'Pengaturan berhasil diperbarui.' }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="flex items-center gap-2.5 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm font-medium text-red-600">
                    <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.settings.sidebar.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                @foreach (['admin', 'user'] as $role)
                    @php $roleCfg = $roles[$role]; @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="border-b border-slate-100 pb-4">
                            <h3 class="text-base font-semibold text-[#06142F]">{{ $roleTitles[$role] }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Kosongkan input untuk kembali ke nilai bawaan. Default pertama kali: biru navy (#06142F).</p>
                        </div>

                        <div class="mt-5 space-y-6">
                            <div>
                                <h4 class="text-sm font-semibold text-[#06142F]">Warna Tema</h4>
                                <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @foreach ($themeLabels as $field => $label)
                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-slate-600">{{ $label }}</label>
                                            <input
                                                type="text"
                                                name="roles[{{ $role }}][theme][{{ $field }}]"
                                                value="{{ old('roles.'.$role.'.theme.'.$field, $roleCfg['theme'][$field] ?? '') }}"
                                                placeholder="Contoh: #06142F atau rgba(...)"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                            />
                                            @error('roles.'.$role.'.theme.'.$field) <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            @foreach ($roleCfg['sections'] as $sectionKey => $sect)
                                <div class="border-t border-slate-100 pt-5">
                                    <div class="mb-3 flex flex-wrap items-center gap-3">
                                        <span class="text-sm font-semibold uppercase tracking-wide text-[#06142F]">Section {{ $sectionKey }}</span>
                                        <input
                                            type="text"
                                            name="roles[{{ $role }}][sections][{{ $sectionKey }}][title]"
                                            value="{{ old('roles.'.$role.'.sections.'.$sectionKey.'.title', $sect['title'] ?? '') }}"
                                            placeholder="Judul section (kosongkan untuk default)"
                                            class="w-full max-w-xs rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                        />
                                        @error('roles.'.$role.'.sections.'.$sectionKey.'.title') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="space-y-2">
                                        @foreach ($sect['items'] as $itemKey => $item)
                                            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5">
                                                <span class="w-36 shrink-0 truncate text-xs font-semibold text-slate-500">{{ $itemKey }}</span>
                                                <input
                                                    type="text"
                                                    name="roles[{{ $role }}][sections][{{ $sectionKey }}][items][{{ $itemKey }}][label]"
                                                    value="{{ old('roles.'.$role.'.sections.'.$sectionKey.'.items.'.$itemKey.'.label', $item['label'] ?? '') }}"
                                                    placeholder="Label (kosongkan untuk default)"
                                                    class="min-w-[180px] flex-1 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-[#06142F] placeholder-slate-400 outline-none transition-colors focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
                                                />
                                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-slate-600">
                                                    <input
                                                        type="checkbox"
                                                        name="roles[{{ $role }}][sections][{{ $sectionKey }}][items][{{ $itemKey }}][enabled]"
                                                        value="1"
                                                        {{ (old('roles.'.$role.'.sections.'.$sectionKey.'.items.'.$itemKey.'.enabled', ($item['enabled'] ?? true) ? '1' : '0') === '1') ? 'checked' : '' }}
                                                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                                    />
                                                    Tampil
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700">
                        Simpan Pengaturan Sidebar
                    </button>
                </div>
            </form>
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