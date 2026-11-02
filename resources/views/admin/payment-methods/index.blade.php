@extends('layouts.admin')

@section('title', 'Payment Methods')

@section('content')
    @php
        $typeLabel = fn ($type) => match ($type) {
            'crypto' => 'Kripto',
            'bank' => 'Bank',
            'e_wallet' => 'E-Wallet',
            default => $type,
        };
    @endphp

    <!--
        -mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8 exactly cancels the
        admin layout's own <main> padding (see layouts/admin.blade.php px-4
        py-5 sm:px-6 sm:py-6 lg:px-10 lg:py-8), so the navy header starts
        flush against the topbar (no gap) and bleeds edge-to-edge across the
        full content area next to the sidebar — same technique used on
        admin/users/index.blade.php, admin/deposits/index.blade.php and
        admin/withdrawals/index.blade.php. Everything below the header
        reintroduces that horizontal padding on itself (px-4 sm:px-6
        lg:px-10) so cards/text land where they did before.
    -->
    <div
        class="-mx-4 -mt-5 sm:-mx-6 sm:-mt-6 lg:-mx-10 lg:-mt-8"
        x-data="{ loading: false }"
        @submit="loading = true"
        @click="if ($event.target.closest('a')) loading = true"
    >
        <!-- Navy hero header + floating toolbar card, same composition as admin/adjustment-history/index.blade.php -->
        <div class="relative">
            <div class="rounded-none bg-[#06142F] px-4 pb-10 pt-6 sm:px-6 sm:pb-14 sm:pt-8 lg:px-10 lg:pb-16">
                <h2 class="text-xl font-semibold tracking-tight text-white">Payment Methods</h2>
                <p class="mt-1 text-sm text-slate-300">Kelola wallet kripto, QR code, dan rekening bank/e-wallet yang ditampilkan/direlai ke user saat deposit.</p>
            </div>

            <!-- Floating toolbar card: pulled up into the header's reserved bottom padding via negative margin, so it overlaps the navy header. -->
            <div class="relative z-10 -mt-6 px-4 sm:-mt-8 sm:px-6 lg:-mt-10 lg:px-10">
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div>
                        <h3 class="text-sm font-semibold text-[#06142F]">Daftar Payment Methods</h3>
                        <p class="mt-0.5 text-xs text-slate-500">{{ number_format($paymentMethods->count()) }} {{ Str::plural('metode', $paymentMethods->count()) }} terdaftar</p>
                    </div>
                    <a href="{{ route('admin.payment-methods.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-blue-700">
                        + Tambah Payment Method
                    </a>
                </div>
            </div>
        </div>

        <div class="mt-6 px-4 sm:px-6 lg:px-10">

            @if (session('status'))
                <div class="mb-4 flex items-center gap-2 rounded-lg border border-green-500/20 bg-green-500/10 px-4 py-3 text-sm font-medium text-green-600">
                    <x-icon name="shield-check" class="h-4 w-4 shrink-0" />
                    @switch(session('status'))
                        @case('payment-method-created') Payment method berhasil ditambahkan. @break
                        @case('payment-method-updated') Payment method berhasil diperbarui. @break
                        @case('payment-method-deleted') Payment method berhasil dihapus. @break
                    @endswitch
                </div>
            @endif

            @if ($paymentMethods->isEmpty())
                <div class="flex flex-col items-center gap-2 rounded-2xl bg-white px-6 py-14 text-center shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Belum ada payment method.</p>
                    <p class="text-xs text-slate-400">Tambahkan wallet kripto atau rekening bank/e-wallet.</p>
                </div>
            @else
                <!-- Payment method grid: one clean white card per method, no visible border -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($paymentMethods as $method)
                        <div class="flex flex-col justify-between rounded-2xl bg-white p-5 shadow-sm">
                            <div>
                                <div class="flex min-w-0 items-center gap-3.5">
                                    @if ($method->type === 'crypto' && $method->qr_image_url)
                                        <img src="{{ $method->qr_image_url }}" alt="QR" class="h-11 w-11 shrink-0 rounded-lg border border-slate-200 bg-white object-contain">
                                    @else
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">
                                            {{ strtoupper(substr($method->asset ?? $method->label, 0, 2)) }}
                                        </span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate text-[15px] font-semibold text-[#06142F]">
                                            {{ $method->label }}
                                            @unless ($method->is_active)
                                                <span class="ml-1 text-xs font-medium text-red-600">&middot; Nonaktif</span>
                                            @endunless
                                        </p>
                                        <p class="mt-0.5 truncate text-xs text-slate-500">{{ $typeLabel($method->type) }}</p>
                                    </div>
                                </div>

                                <div class="mt-4 border-t border-slate-100 pt-4">
                                    @if ($method->type === 'crypto')
                                        <p class="text-xs text-slate-400">Chain</p>
                                        <p class="text-sm text-slate-600">{{ $method->chain }}</p>
                                        <p class="mt-2 text-xs text-slate-400">Address</p>
                                        <p class="truncate text-sm text-slate-600"><code class="text-slate-500">{{ $method->address }}</code></p>
                                    @else
                                        <p class="text-xs text-slate-400">Bank</p>
                                        <p class="text-sm text-slate-600">{{ $method->bank_name }}</p>
                                        <p class="mt-2 text-xs text-slate-400">Rekening</p>
                                        <p class="text-sm text-slate-600">{{ $method->account_number }} a.n. {{ $method->account_holder }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex items-center gap-4 border-t border-slate-100 pt-3">
                                <a href="{{ route('admin.payment-methods.edit', $method) }}" class="text-sm font-medium text-blue-600 transition-colors hover:text-blue-700 hover:underline">Edit</a>
                                <form method="POST" action="{{ route('admin.payment-methods.destroy', $method) }}" @submit="if (! confirm('Hapus payment method ini?')) { $event.preventDefault(); $event.stopPropagation(); }">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm font-medium text-red-600 transition-colors hover:text-red-700 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

        </div>

        <!--
            Global full-page loading overlay: same mechanism as admin/users/index.blade.php
            and admin/users/show.blade.php.
        -->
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
