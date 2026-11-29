<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            // Display-only USDT price/value formatting with dynamic decimals
            // (twin of format_market_price() in app/Support/helpers.php).
            window.formatMarketPrice = function (value) {
                var n = Number(value) || 0, a = Math.abs(n);
                var d = a > 0 && a < 1 ? Math.min(10, Math.ceil(-Math.log10(a)) + 3) : 2;
                return n.toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
            };
        </script>
        <meta name="market-ws-enabled" content="{{ config('market.ws_enabled') ? '1' : '0' }}">
        <meta name="coinbase-ws-url" content="{{ config('market.ws_enabled') && config('services.coinbase.ws_enabled') ? config('services.coinbase.ws_url') : '' }}">
        <meta name="coinbase-ws-products" content="{{ json_encode((object) config('market.coinbase_ws_products', [])) }}">
        <meta name="indodax-ws-enabled" content="{{ config('market.ws_enabled') && config('services.indodax.ws_enabled') ? '1' : '0' }}">
        <meta name="indodax-ws-url" content="{{ config('services.indodax.ws_url') }}">
        <meta name="indodax-ws-token" content="{{ config('services.indodax.static_token') }}">
        <meta name="indodax-usdt-pair" content="{{ config('market.indodax_usdt_idr_pair') }}">
        <meta name="indodax-pair-map" content="{{ json_encode(config('market.indodax_cross_pairs')) }}">

        @php $favicon = site_setting('favicon', site_setting('app_logo')); @endphp
        @if ($favicon)
            <link rel="icon" href="{{ site_asset($favicon) }}?v={{ @filemtime(storage_path('app/public/' . $favicon)) ?: '1' }}">
        @endif

        <title>{{ site_setting('app_name', config('app.name', 'Nexora')) }}</title>

        {{-- Must be inline and before any paint: sets data-theme on <html> so
             the dark background is the first thing rendered. --}}
        @include('partials.theme-head')

        <script>
            // Blocking (non-deferred) script: runs before <body> is parsed, so
            // the collapsed-sidebar state from localStorage is applied to
            // <html> before the sidebar's first paint. Without this, the
            // sidebar always renders expanded first, then snaps to collapsed
            // once Alpine hydrates — a visible width/label flash on every
            // hard refresh. Kept in sync with the same class in
            // toggleSidebarCollapsed() below.
            (function () {
                try {
                    if (localStorage.getItem('sidebarCollapsed') === '1') {
                        document.documentElement.classList.add('sidebar-collapsed');
                    }
                } catch (e) {}
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @include('partials.sidebar-styles')
    </head>
    <body class="font-sans antialiased">
        <x-market-ticker />

        <div
            x-data="{
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === '1',
                toggleSidebarCollapsed() {
                    this.sidebarCollapsed = !this.sidebarCollapsed;
                    localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
                    document.documentElement.classList.toggle('sidebar-collapsed', this.sidebarCollapsed);
                },
            }"
            class="min-h-screen bg-[#F8FAFC] lg:flex"
        >

            <!-- Sidebar (desktop only; on mobile navigation is via the bottom
                 navbar defined near the end of the layout) -->
            @php
                $sideTheme = sidebar_theme('user');
            @endphp
            <aside
                :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed && 'sidebar-minimized']"
                style="
                    --sidebar-bg: {{ $sideTheme['background'] ?? '#06142F' }};
                    --sidebar-border: {{ $sideTheme['border'] ?? 'rgba(255,255,255,0.1)' }};
                    --sidebar-active-bg: {{ $sideTheme['active_background'] ?? 'rgba(255,255,255,0.10)' }};
                    --sidebar-active-text: {{ $sideTheme['active_text'] ?? '#FFFFFF' }};
                    --sidebar-text: {{ $sideTheme['text'] ?? '#94a3b8' }};
                    --sidebar-icon: {{ $sideTheme['icon'] ?? '#64748b' }};
                    --sidebar-section-title: {{ $sideTheme['section_title'] ?? '#94a3b8' }};
                "
                class="sidebar-root fixed inset-y-0 left-0 z-40 hidden w-64 -translate-x-full transform flex-col border-r border-black/10 bg-[#06142F] transition-all duration-200 ease-in-out lg:sticky lg:inset-auto lg:top-0 lg:flex lg:h-screen lg:translate-x-0 lg:shrink-0"
            >
                <button
                    type="button"
                    @click="toggleSidebarCollapsed()"
                    :aria-expanded="! sidebarCollapsed"
                    aria-label="Minimize sidebar"
                    class="absolute -right-3 top-20 z-50 hidden h-6 w-6 items-center justify-center rounded-full border border-white/10 bg-[#0B1F41] text-slate-300 shadow-md focus:outline-none lg:flex"
                >
                    <x-icon name="chevrons-left" class="h-3.5 w-3.5" x-show="! sidebarCollapsed" x-cloak />
                    <x-icon name="chevrons-right" class="h-3.5 w-3.5" x-show="sidebarCollapsed" x-cloak />
                </button>

                <div class="sidebar-header flex h-16 shrink-0 items-center justify-between gap-2 border-b border-white/10 px-5">
                    <x-app-logo />
                </div>

                <nav class="scrollbar-none flex-1 space-y-6 overflow-y-auto px-3 py-4">
                    @php
                        $sb = 'user';
                        $mainItem = sidebar_item($sb, 'main', 'dashboard', 'Dashboard');
                        $tradingItems = [
                            ['key' => 'markets', 'route' => 'market.index', 'icon' => 'markets', 'label' => 'Markets', 'match' => 'market.index'],
                            ['key' => 'trade', 'route' => ['market.show', 'BTC'], 'icon' => 'trade', 'label' => 'Trading Spot', 'match' => 'market.show,trade.*'],
                            ['key' => 'fast-trading', 'route' => 'fast-trading.index', 'icon' => 'trading', 'label' => 'Fast Trading', 'match' => 'fast-trading.*'],
                        ];
                        $portfolioItems = [
                            ['key' => 'wallet', 'route' => 'wallet.index', 'icon' => 'wallet', 'label' => 'Wallet', 'match' => 'wallet.*'],
                            ['key' => 'deposits', 'route' => 'deposits.index', 'icon' => 'deposits', 'label' => 'Deposits', 'match' => 'deposits.*'],
                            ['key' => 'withdrawals', 'route' => 'withdrawals.index', 'icon' => 'withdrawals', 'label' => 'Withdrawals', 'match' => 'withdrawals.*'],
                            ['key' => 'trade-history', 'route' => 'trades.index', 'icon' => 'transactions', 'label' => 'Trade History', 'match' => 'trades.*'],
                        ];
                        $accountItems = [
                            ['key' => 'settings', 'route' => 'settings.index', 'icon' => 'settings', 'label' => 'Settings', 'match' => 'settings.*'],
                            ['key' => 'kyc', 'route' => 'kyc.show', 'icon' => 'compliance', 'label' => 'KYC Verification', 'match' => 'kyc.*'],
                        ];
                    @endphp

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'main', 'Main') }}" />
                        <div class="space-y-1">
                            @if ($mainItem['enabled'])
                                <x-nav-item href="{{ route('dashboard') }}" icon="dashboard" :active="request()->routeIs('dashboard')">
                                    {{ $mainItem['label'] }}
                                </x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'trading', 'Trading') }}" />
                        <div class="space-y-1">
                            @foreach ($tradingItems as $ti)
                                @php
                                    $t = sidebar_item($sb, 'trading', $ti['key'], $ti['label']);
                                    $toHref = is_array($ti['route']) ? route($ti['route'][0], $ti['route'][1]) : route($ti['route']);
                                    $toActive = request()->routeIs($ti['match']);
                                @endphp
                                @if ($t['enabled'])
                                    <x-nav-item href="{{ $toHref }}" icon="{{ $ti['icon'] }}" :active="$toActive">{{ $t['label'] }}</x-nav-item>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'portfolio', 'Portfolio') }}" />
                        <div class="space-y-1">
                            @foreach ($portfolioItems as $pi)
                                @php
                                    $p = sidebar_item($sb, 'portfolio', $pi['key'], $pi['label']);
                                    $toHref = is_array($pi['route']) ? route($pi['route'][0], $pi['route'][1]) : route($pi['route']);
                                    $toActive = request()->routeIs($pi['match']);
                                @endphp
                                @if ($p['enabled'])
                                    <x-nav-item href="{{ $toHref }}" icon="{{ $pi['icon'] }}" :active="$toActive">{{ $p['label'] }}</x-nav-item>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'account', 'Account') }}" />
                        <div class="space-y-1">
                            @foreach ($accountItems as $ai)
                                @php
                                    $a = sidebar_item($sb, 'account', $ai['key'], $ai['label']);
                                    $toHref = is_array($ai['route']) ? route($ai['route'][0], $ai['route'][1]) : route($ai['route']);
                                    $toActive = request()->routeIs($ai['match']);
                                @endphp
                                @if ($a['enabled'])
                                    <x-nav-item href="{{ $toHref }}" icon="{{ $ai['icon'] }}" :active="$toActive">{{ $a['label'] }}</x-nav-item>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </nav>

                <div class="shrink-0 border-t border-white/10 px-3 py-3">
                    <div class="profile-card mb-2 flex items-center gap-3 rounded-lg bg-white/5 px-3 py-2.5">
                        @if (Auth::user()->profile_photo)
                            <img src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-white/10">
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-sm font-semibold text-white shadow-sm shadow-blue-900/40">
                                {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                            </span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="profile-name block truncate text-sm font-medium text-white">{{ Auth::user()->name }}</span>
                            <span class="profile-role block text-xs font-medium text-slate-400">Member</span>
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('open-logout-modal')"
                        class="logout-btn flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400 transition-colors hover:bg-white/5 hover:text-red-400 focus:outline-none"
                    >
                        <x-icon name="logout" class="h-5 w-5 shrink-0 text-slate-500" />
                        <span class="logout-label">Logout</span>
                    </button>
                </div>
            </aside>

            <!-- Main column -->
            <div class="flex min-h-screen flex-col lg:min-w-0 lg:flex-1">
                <!-- Topbar -->
                <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/80">
                    <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                        <div class="flex min-w-0 items-center gap-3">
                            <h1 class="truncate text-base font-bold text-[#06142F]">
                                @yield('title', 'Dashboard')
                            </h1>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                            {{-- Theme switch. Before the notification bell so it
                                 reads as a page-level control rather than part of
                                 the account cluster. --}}
                            <x-theme-toggle />
                            <div class="relative" x-data="notificationBell()">
                                <!-- Satu lonceng multifungsi: balasan chat admin
                                     (realtime via userChat store) + update status
                                     penarikan (polling /notifications) digabung di
                                     satu dropdown dan satu badge total. -->
                                <button
                                    type="button"
                                    x-ref="trigger"
                                    @click="toggle()"
                                    :class="{ 'bell-ring-anim': $store.userChat.ringing }"
                                    class="relative rounded-full p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#06142F] focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                >
                                    <span class="sr-only">Notifikasi</span>
                                    <span
                                        x-show="$store.userChat.unread > 0"
                                        x-cloak
                                        class="notif-glow-pulse pointer-events-none absolute inset-0 m-auto h-8 w-8 rounded-full bg-blue-500/30 blur-md"
                                    ></span>
                                    <span
                                        x-show="totalUnread > 0"
                                        x-cloak
                                        class="notif-badge-glow absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white ring-2 ring-white"
                                        x-text="totalUnread > 9 ? '9+' : totalUnread"
                                    ></span>
                                    <x-icon name="bell" class="relative h-5 w-5" />
                                </button>

                                <!-- Panel notifikasi: bottom sheet penuh lebar di mobile, dropdown
                                     mengikuti lonceng di desktop. Diteleport ke <body> supaya
                                     position:fixed tidak terpengaruh backdrop-filter pada <header>
                                     (yang membentuk containing block baru untuk fixed descendants). -->
                                <template x-teleport="body">
                                    <!-- x-teleport hanya mengkloning satu elemen root;
                                         bungkus backdrop & panel dalam satu wrapper. -->
                                    <div>
                                    <!-- Backdrop/dimmer (non-interaktif; tutup via clickGuard di komponen) -->
                                    <div
                                        x-show="open"
                                        x-cloak
                                        x-transition:enter="transition-opacity ease-out duration-150"
                                        x-transition:enter-start="opacity-0"
                                        x-transition:enter-end="opacity-100"
                                        x-transition:leave="transition-opacity ease-in duration-100"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="pointer-events-none fixed inset-0 z-40 bg-slate-900/50 lg:bg-slate-900/10"
                                    ></div>

                                    <!-- Panel -->
                                    <div
                                        x-ref="panel"
                                        data-notif-panel
                                        x-show="open"
                                        x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 translate-y-6 lg:translate-y-0 lg:-translate-y-1 lg:scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0"
                                        x-transition:leave-end="opacity-0 translate-y-6 lg:translate-y-0 lg:scale-95"
                                        :style="panelStyle"
                                        class="fixed inset-x-0 bottom-0 z-[80] flex max-h-[85vh] flex-col overflow-hidden rounded-t-2xl border-t border-slate-200 bg-white shadow-2xl shadow-slate-900/20 sm:inset-x-4 sm:bottom-4 sm:rounded-2xl lg:inset-x-auto lg:bottom-auto lg:max-h-80 lg:w-[21rem] lg:rounded-xl lg:border lg:shadow-xl lg:shadow-slate-900/10"
                                    >
                                    <div class="flex items-center justify-between border-b border-slate-200 bg-gradient-to-r from-blue-50 to-transparent px-4 py-3">
                                        <p class="flex items-center gap-1.5 text-sm font-semibold text-[#06142F]">
                                            <x-icon name="bell" class="h-4 w-4 text-blue-600" />
                                            Notifikasi
                                        </p>
                                        <button
                                            type="button"
                                            x-show="unread > 0 && items.length > 0"
                                            @click="markAllRead()"
                                            class="text-xs font-medium text-blue-600 hover:text-blue-700"
                                        >
                                            Tandai dibaca
                                        </button>
                                    </div>

                                    <div class="max-h-80 flex-1 overflow-y-auto">
                                        <!-- Chat admin: selalu paling atas saat ada
                                             pesan belum dibaca; klik membuka widget chat. -->
                                        <button
                                            type="button"
                                            x-show="$store.userChat.unread > 0"
                                            x-cloak
                                            @click="$dispatch('open-chat'); open = false"
                                            class="flex w-full gap-3 border-b border-slate-100 px-4 py-3 text-left transition-colors hover:bg-slate-50"
                                        >
                                            <span class="mt-0.5 shrink-0 text-blue-600">
                                                <x-icon name="support" class="h-5 w-5" />
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center justify-between gap-2">
                                                    <span class="truncate text-sm font-semibold text-[#06142F]">Chat Admin</span>
                                                    <span class="flex shrink-0 items-center gap-1">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                                        <span class="rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-4 text-white" x-text="$store.userChat.unread > 9 ? '9+' : $store.userChat.unread"></span>
                                                    </span>
                                                </span>
                                                <span class="mt-0.5 block truncate text-xs leading-relaxed text-slate-500" x-text="$store.userChat.lastPreview ?? 'Pesan baru dari admin'"></span>
                                                <span class="mt-1 inline-block text-[10px] font-medium text-blue-600">Buka percakapan &rarr;</span>
                                            </span>
                                        </button>

                                        <template x-if="items.length === 0 && $store.userChat.unread === 0">
                                            <div class="flex flex-col items-center gap-2 px-4 py-8 text-center">
                                                <x-icon name="support" class="h-6 w-6 text-slate-300" />
                                                <p class="text-xs text-slate-400">Belum ada notifikasi.</p>
                                            </div>
                                        </template>

                                        <template x-for="item in items" :key="item.id">
                                            <a :href="item.url" @click.prevent="openItem(item)" class="flex gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-0 hover:bg-slate-50">
                                                <span class="mt-0.5 shrink-0" :class="item.event === 'completed' ? 'text-green-600' : (item.event === 'rejected' ? 'text-red-500' : 'text-blue-600')">
                                                    <!-- completed -->
                                                    <svg x-show="item.event === 'completed'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.5 2.5 4.5-5.5"/></svg>
                                                    <!-- rejected -->
                                                    <svg x-show="item.event === 'rejected'" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9 9l6 6M15 9l-6 6"/></svg>
                                                    <!-- generic -->
                                                    <svg x-show="item.event !== 'completed' && item.event !== 'rejected'" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4.5m0 3v.01"/></svg>
                                                </span>

                                                <span class="min-w-0 flex-1">
                                                    <span class="flex items-center justify-between gap-2">
                                                        <span class="truncate text-sm font-semibold text-[#06142F]" x-text="item.title"></span>
                                                        <span class="flex shrink-0 items-center gap-1">
                                                            <span x-show="!item.read" class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                                            <span class="text-[10px] text-slate-400" x-text="item.time"></span>
                                                        </span>
                                                    </span>
                                                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-500" x-text="item.message"></span>
                                                    <span x-show="item.has_proof_image" class="mt-1 inline-flex items-center gap-1 rounded bg-green-500/10 px-1.5 py-0.5 text-[10px] font-medium text-green-700">
                                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M18 6h.008v.008H18V6z"/><circle cx="12" cy="12" r="9"/></svg>
                                                        Ada bukti transfer
                                                    </span>
                                                 </span>
                                             </a>
</template>
                                     </div>
                                 </div>
                                 </div>
                                 </template>
                             </div>

                            @php $kycStatus = auth()->user()->kyc_status; @endphp
                            <a
                                href="{{ route('kyc.show') }}"
                                @class([
                                    'inline-flex items-center gap-1.5 rounded-md px-2 py-1 text-xs font-medium transition-colors duration-150',
                                    'bg-green-500/10 text-green-700 hover:bg-green-500/20' => $kycStatus === 'verified',
                                    'bg-amber-500/10 text-amber-700 hover:bg-amber-500/20' => $kycStatus === 'pending',
                                    'bg-red-500/10 text-red-600 hover:bg-red-500/20' => $kycStatus === 'rejected',
                                    'bg-slate-100 text-slate-500 hover:bg-slate-200 hover:text-slate-600' => $kycStatus === 'unverified',
                                ])
                            >
                                @if ($kycStatus === 'verified')
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Verified
                                @elseif ($kycStatus === 'pending')
                                    <svg class="h-3 w-3 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                                    Pending
                                @elseif ($kycStatus === 'rejected')
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 18L18 6M6 6l12 12"/></svg>
                                    Ditolak
                                @else
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z"/><path d="M12 15.75h.007v.008H12v-.008z"/></svg>
                                    Unverified
                                @endif
                            </a>

                            <div class="hidden text-right sm:block">
                                <p class="text-sm font-semibold leading-tight text-[#06142F]">{{ Auth::user()->name }}</p>
                                <p class="text-xs font-medium leading-tight text-slate-400">User</p>
                            </div>
                            @if (Auth::user()->profile_photo)
                                <img src="{{ Auth::user()->profile_photo_url }}" alt="{{ Auth::user()->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-slate-200">
                            @else
                                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-sm font-semibold text-white shadow-sm shadow-blue-900/30">
                                    {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                                </div>
                            @endif
                        </div>
                    </div>
                </header>

                <main class="flex-1 bg-[#F8FAFC] px-4 pb-24 pt-5 sm:px-6 sm:pb-24 sm:pt-6 lg:px-10 lg:py-8">
                    @yield('content')
                </main>
            </div>

            <!-- Toast: pops up on every user page the instant admin replies
                 (Echo push), regardless of which page is open — same
                 pattern as the admin side's notification toast. -->
            <div
                x-data
                x-show="$store.userChat.toast"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="fixed bottom-5 right-5 z-[70] w-80 cursor-pointer overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/15"
                @click="$store.userChat.toast = null; $dispatch('open-chat')"
            >
                <div class="flex gap-3 p-4">
                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-600 text-white shadow-sm shadow-blue-900/30">
                        <x-icon name="support" class="h-5 w-5" />
                        <span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-green-500 ring-2 ring-white"></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-blue-600">Balasan Admin</p>
                            <button type="button" @click.stop="$store.userChat.dismissToast()" class="shrink-0 rounded p-0.5 text-slate-400 hover:text-slate-600">
                                <x-icon name="close" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <p class="mt-1 truncate text-sm font-semibold text-[#06142F]">Chat Admin</p>
                        <p class="mt-0.5 truncate text-xs text-slate-500" x-text="$store.userChat.toast?.body"></p>
                    </div>
                </div>
                <div class="h-0.5 w-full bg-slate-100">
                    <div class="h-full bg-blue-500" :class="$store.userChat.toast ? 'ft-toast-countdown' : ''"></div>
                </div>
            </div>
        </div>

        <x-chat-widget />

        <x-kyc-required-modal kycStatus="{{ auth()->user()->kyc_status }}" />

        <script>
            // Registered before Alpine.start() runs so the bell badge, the
            // toast, and the floating chat button's own badge all read from
            // one shared source of truth instead of drifting independently.
            document.addEventListener('alpine:init', () => {
                Alpine.store('userChat', {
                    unread: 0,
                    lastPreview: null,
                    toast: null,
                    toastTimer: null,
                    ringTimer: null,
                    ringing: false,
                    conversationId: null,
                    subscribed: false,
                    pollPrimed: false,

                    init() {
                        // Read-only poll (never marks anything read — that
                        // only happens when the widget itself is open, see
                        // chat-widget.blade.php) — same fallback role as
                        // market price polling: guarantees this stays
                        // correct even when Reverb isn't running. Echo below
                        // is just a shortcut to get there sooner.
                        window.startPolling('{{ route('chat.unread') }}', (data) => {
                            const rising = this.pollPrimed && data.unread_count > this.unread;

                            this.conversationId = data.conversation_id;
                            this.unread = data.unread_count;
                            if (data.last_message?.body) this.lastPreview = data.last_message.body;
                            this.pollPrimed = true;
                            this.subscribe();

                            if (rising && data.last_message) this.showToast(data.last_message);
                        }, 5000, { hiddenIntervalMs: 30000 }); // background tab: slower, not stopped
                    },

                    subscribe() {
                        if (this.subscribed || !this.conversationId || !window.Echo) return;
                        this.subscribed = true;

                        window.Echo.private(`chat.${this.conversationId}`).listen('.message.sent', (e) => {
                            if (e.sender_role !== 'admin') return;
                            this.unread += 1;
                            this.lastPreview = e.preview ?? e.body;
                            this.showToast(e);
                        });
                    },

                    // Called by the widget (chat-widget.blade.php) right
                    // after it opens — opening triggers GET /chat, which
                    // marks everything read server-side, so this just
                    // reflects that instantly instead of waiting up to 5s
                    // for the next poll to catch up.
                    markRead() {
                        this.unread = 0;
                        this.dismissToast();
                    },

                    showToast(e) {
                        this.toast = { body: e.preview ?? e.body };
                        clearTimeout(this.toastTimer);
                        this.toastTimer = setTimeout(() => { this.toast = null; }, 6000);
                        this.ring();
                    },

                    dismissToast() {
                        clearTimeout(this.toastTimer);
                        this.toast = null;
                    },

                    ring() {
                        this.ringing = false;
                        setTimeout(() => {
                            this.ringing = true;
                            clearTimeout(this.ringTimer);
                            this.ringTimer = setTimeout(() => { this.ringing = false; }, 650);
                        }, 0);
                    },
                });

                // No explicit .init() here: Alpine already runs a store's init()
                // when it is registered, and calling it again started a second
                // /chat/unread poller on every user page (measured 24/min, not 12).

                window.notificationBell = () => ({
                    open: false,
                    panelStyle: {},
                    items: [],
                    unread: 0,

                    get totalUnread() {
                        return this.unread + this.$store.userChat.unread;
                    },

                    init() {
                        window.startPolling('{{ route('notifications.index') }}', (data) => {
                            this.items = data.notifications;
                            this.unread = data.unread_count;
                        }, 30000, { hiddenIntervalMs: 60000 });

                        // Tutup panel saat klik di luar panel/lonceng (works di
                        // semua breakpoint karena panel diteleport ke <body>).
                        document.addEventListener('click', (e) => this.clickGuard(e), true);
                        window.addEventListener('resize', () => {
                            if (this.open) this.positionPanel();
                        });
                    },

                    toggle() {
                        this.open = !this.open;
                        if (this.open) this.$nextTick(() => this.positionPanel());
                    },

                    // Di desktop panel diposisikan fixed mengikuti posisi lonceng
                    // di layar (jadi tidak perlu panggil ulang saat scroll karena
                    // header sticky); di mobile dibiarkan mengisi lebar layar.
                    positionPanel() {
                        if (!this.open || !this.$refs.trigger) return;
                        if (window.matchMedia('(min-width: 1024px)').matches) {
                            const rect = this.$refs.trigger.getBoundingClientRect();
                            this.panelStyle = {
                                top: `${rect.bottom + 10}px`,
                                right: `${document.documentElement.clientWidth - rect.right}px`,
                                width: '21rem',
                                maxWidth: 'calc(100vw - 2rem)',
                            };
                        } else {
                            this.panelStyle = {};
                        }
                    },

                    clickGuard(e) {
                        if (!this.open) return;
                        if (
                            (this.$refs.panel && this.$refs.panel.contains(e.target)) ||
                            (this.$refs.trigger && this.$refs.trigger.contains(e.target))
                        ) {
                            return;
                        }
                        this.open = false;
                    },

                    // Klik satu notifikasi: tandai dibaca (alert-nya hilang,
                    // notifikasi lain tetap), lalu buka halaman terkait.
                    async openItem(item) {
                        if (!item.read) {
                            item.read = true;
                            this.unread = Math.max(0, this.unread - 1);
                            try {
                                await fetch(item.read_url, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                                });
                            } catch (error) {}
                        }
                        window.location.href = item.url;
                    },

                    async markAllRead() {
                        if (this.unread === 0) return;
                        const previous = this.items;
                        this.unread = 0;
                        try {
                            const res = await fetch('{{ route('notifications.readAll') }}', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                            });
                            if (!res.ok) throw new Error('failed');
                            this.refresh();
                        } catch (error) {
                            this.unread = previous.length;
                        }
                    },

                    async refresh() {
                        try {
                            const res = await fetch('{{ route('notifications.index') }}', { headers: { 'Accept': 'application/json' } });
                            if (!res.ok) return;
                            const data = await res.json();
                            this.items = data.notifications;
                            this.unread = data.unread_count;
                        } catch (error) {}
                    },
                });
            });
        </script>

        @yield('scripts')

        <style></style>

        @php
            // Mobile bottom navbar — 4 menu utama + 1 "Lainnya". Memakai
            // sumber menu yang sama (sidebar_item) dengan sidebar desktop
            // sehingga label & permission tetap sinkron.
            $ub = 'user';
            $uNav = [
                ['section' => 'main', 'item' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'dashboard',
                 'name' => 'dashboard', 'match' => 'dashboard'],
                ['section' => 'trading', 'item' => 'markets', 'label' => 'Markets', 'icon' => 'markets',
                 'name' => 'market.index', 'match' => 'market.index'],
                ['section' => 'portfolio', 'item' => 'wallet', 'label' => 'Wallet', 'icon' => 'wallet',
                 'name' => 'wallet.index', 'match' => 'wallet.*'],
                ['section' => 'portfolio', 'item' => 'deposits', 'label' => 'Deposits', 'icon' => 'deposits',
                 'name' => 'deposits.index', 'match' => 'deposits.*'],
            ];
            $uNavEnabled = [];
            foreach ($uNav as $u) {
                $resolved = sidebar_item($ub, $u['section'], $u['item'], $u['label']);
                if ($resolved['enabled']) {
                    $uNavEnabled[] = [
                        'label' => $resolved['label'], 'href' => route($u['name']), 'icon' => $u['icon'],
                        'active' => request()->routeIs($u['match']),
                    ];
                }
            }
            // Menu tersisa untuk bottom sheet "Lainnya" — dikelompokkan sesuai
            // grouping sidebar desktop.
            $uOther = [
                ['title' => sidebar_section_title($ub, 'trading', 'Trading'), 'items' => [
                    ['section' => 'trading', 'item' => 'trade', 'label' => 'Trading Spot', 'icon' => 'trade',
                     'name' => 'market.show', 'params' => 'BTC', 'match' => 'market.show,trade.*'],
                    ['section' => 'trading', 'item' => 'fast-trading', 'label' => 'Fast Trading', 'icon' => 'trading',
                     'name' => 'fast-trading.index', 'params' => null, 'match' => 'fast-trading.*'],
                ]],
                ['title' => sidebar_section_title($ub, 'portfolio', 'Portfolio'), 'items' => [
                    ['section' => 'portfolio', 'item' => 'withdrawals', 'label' => 'Withdrawals', 'icon' => 'withdrawals',
                     'name' => 'withdrawals.index', 'params' => null, 'match' => 'withdrawals.*'],
                    ['section' => 'portfolio', 'item' => 'trade-history', 'label' => 'Trade History', 'icon' => 'transactions',
                     'name' => 'trades.index', 'params' => null, 'match' => 'trades.*'],
                ]],
                ['title' => sidebar_section_title($ub, 'account', 'Account'), 'items' => [
                    ['section' => 'account', 'item' => 'settings', 'label' => 'Settings', 'icon' => 'settings',
                     'name' => 'settings.index', 'params' => null, 'match' => 'settings.*'],
                    ['section' => 'account', 'item' => 'kyc', 'label' => 'KYC Verification', 'icon' => 'compliance',
                     'name' => 'kyc.show', 'params' => null, 'match' => 'kyc.*'],
                ]],
            ];
            // "Lainnya" aktif ketika halaman aktif ada di salah satu menu lain.
            $uOtherActive = false;
            foreach ($uOther as $g) {
                foreach ($g['items'] as $o) {
                    $res = sidebar_item($ub, $o['section'], $o['item'], $o['label']);
                    if ($res['enabled'] && request()->routeIs($o['match'])) { $uOtherActive = true; break 2; }
                }
            }
            $uHref = function ($item) {
                return $item['params'] ? route($item['name'], $item['params']) : route($item['name']);
            };
        @endphp

        <!-- Mobile bottom navbar (hanya di layar < lg; sidebar desktop tetap di desktop) -->
        <div
            x-data="{ moreOpen: false, logoutOpen: false }"
            @keydown.escape.window="logoutOpen ? logoutOpen = false : moreOpen = false"
            class="lg:hidden"
        >
        <nav
            class="fixed inset-x-0 bottom-0 z-40 flex items-stretch border-t border-slate-200 bg-white shadow-[0_-1px_0_0_rgba(15,23,42,0.04),0_-8px_24px_rgba(15,23,42,0.06)]"
            aria-label="Navigasi utama"
        >
            @foreach ($uNavEnabled as $u)
                <a
                    href="{{ $u['href'] }}"
                    class="{{ $u['active'] ? 'text-[#06142F]' : 'text-slate-400 hover:text-slate-600' }} flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 py-2"
                >
                    <span class="relative flex h-7 w-7 items-center justify-center rounded-lg {{ $u['active'] ? 'bg-blue-50 text-blue-600' : '' }}">
                        <x-icon :name="$u['icon']" class="h-5 w-5" />
                    </span>
                    <span class="max-w-full truncate text-[10px] font-semibold leading-tight">{{ $u['label'] }}</span>
                </a>
            @endforeach

            <!-- Lainnya -->
            <button
                type="button"
                @click="moreOpen = true"
                :class="moreOpen || {{ $uOtherActive ? 'true' : 'false' }} ? 'text-[#06142F]' : 'text-slate-400 hover:text-slate-600'"
                class="flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 py-2"
            >
                <span class="relative flex h-7 w-7 items-center justify-center rounded-lg {{ $uOtherActive ? 'bg-blue-50 text-blue-600' : '' }}">
                    <x-icon name="menu" class="h-5 w-5" />
                </span>
                <span class="max-w-full truncate text-[10px] font-semibold leading-tight">Lainnya</span>
            </button>
        </nav>

        <!-- Bottom sheet "Lainnya" — semua menu users selain 4 menu utama -->
        <div>
            <!-- Overlay -->
            <div
                x-show="moreOpen"
                x-cloak
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="moreOpen = false"
                class="fixed inset-0 z-[60] bg-slate-900/40"
            ></div>

            <!-- Panel -->
            <div
                x-show="moreOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-full"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-full"
                class="fixed inset-x-0 bottom-0 z-[70] flex max-h-[75vh] flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl shadow-slate-900/20"
                role="dialog"
                aria-modal="true"
                aria-label="Menu lainnya"
            >
                <div class="flex shrink-0 items-center justify-between border-b border-slate-200 px-4 py-3">
                    <p class="text-sm font-semibold text-[#06142F]">Menu Lainnya</p>
                    <button
                        type="button"
                        @click="moreOpen = false"
                        aria-label="Tutup menu"
                        class="rounded-md p-1.5 -mr-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    >
                        <x-icon name="close" class="h-5 w-5" />
                    </button>
                </div>

                <div class="scrollbar-none flex-1 overflow-y-auto overscroll-contain px-3 py-3">
                    @foreach ($uOther as $g)
                        @php
                            $hasEnabled = false;
                            foreach ($g['items'] as $o) {
                                if (sidebar_item($ub, $o['section'], $o['item'], $o['label'])['enabled']) { $hasEnabled = true; break; }
                            }
                        @endphp
                        @if ($hasEnabled)
                            @if ($g['title'])
                                <p class="px-3 pb-1 pt-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $g['title'] }}</p>
                            @endif
                            <div class="space-y-0.5">
                                @foreach ($g['items'] as $o)
                                    @php $r = sidebar_item($ub, $o['section'], $o['item'], $o['label']); @endphp
                                    @if ($r['enabled'])
                                        @php $act = request()->routeIs($o['match']); @endphp
                                        <a
                                            href="{{ $uHref($o) }}"
                                            @click="moreOpen = false"
                                            class="{{ $act ? 'bg-slate-100 text-[#06142F]' : 'text-slate-600 hover:bg-slate-50 hover:text-[#06142F]' }} flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                        >
                                            <x-icon :name="$o['icon']" class="h-5 w-5 shrink-0 {{ $act ? 'text-blue-600' : 'text-slate-400' }}" />
                                            <span class="min-w-0 flex-1 truncate">{{ $r['label'] }}</span>
                                            @if ($act)
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>
                                            @endif
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    @endforeach

                    <div class="mt-3 border-t border-slate-200 pt-2">
                        <button
                            type="button"
                            @click="logoutOpen = true"
                            class="flex w-full items-center justify-start gap-3 rounded-lg px-3 py-2.5 text-left text-sm font-medium text-red-600 hover:bg-red-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                        >
                            <x-icon name="logout" class="h-5 w-5 shrink-0 text-red-600" />
                            <span class="min-w-0 flex-1 truncate">Logout</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

            <!-- Modal Konfirmasi Logout -->
            <div>
                <div
                    x-show="logoutOpen"
                    x-cloak
                    x-transition:enter="transition-opacity ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    @click="logoutOpen = false"
                    class="fixed inset-0 z-[80] bg-slate-900/40"
                ></div>

                <div
                    x-show="logoutOpen"
                    x-cloak
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Konfirmasi logout"
                    class="fixed inset-0 z-[90] flex items-center justify-center p-4"
                >
                    <div class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl shadow-slate-900/10 sm:p-6">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                                <x-icon name="logout" class="h-5 w-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-base font-semibold text-[#06142F]">Konfirmasi Logout</h3>
                                <p class="mt-0.5 text-sm text-slate-500">Apakah Anda yakin ingin keluar dari akun?</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button
                                type="button"
                                @click="logoutOpen = false"
                                :disabled="submitting"
                                class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="submitting"
                                class="flex-1 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60 focus:outline-none focus-visible:ring-2 focus-visible:ring-red-500"
                            >
                                <span x-show="submitting" x-cloak class="mr-1.5 inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white align-[-2px]"></span>
                                <span x-text="submitting ? 'Logout...' : 'Logout'"></span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Logout Desktop (Outside Sidebar) -->
        <div 
            x-data="{ open: false }"
            @open-logout-modal.window="open = true"
            @keydown.escape.window="open = false"
            x-show="open" 
            x-cloak 
            class="fixed inset-0 z-[100] flex items-center justify-center p-4"
        >
            <!-- Backdrop -->
            <div
                x-show="open"
                x-transition:enter="transition-opacity ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="open = false"
                class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
            ></div>

            <!-- Modal Content -->
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative z-10 w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
                role="dialog"
                aria-modal="true"
                aria-labelledby="logout-modal-title"
            >
                <!-- Icon & Content -->
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-red-600">
                        <x-icon name="logout" class="h-6 w-6 text-white" />
                    </div>
                    <div class="flex-1">
                        <h3 id="logout-modal-title" class="text-lg font-semibold text-[#06142F]">
                            Konfirmasi Logout
                        </h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                            Apakah Anda yakin ingin keluar dari akun? Anda perlu login kembali untuk mengakses akun Anda.
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <form 
                    method="POST" 
                    action="{{ route('logout') }}" 
                    class="mt-6 flex gap-3" 
                    x-data="{ submitting: false }" 
                    @submit="submitting = true"
                >
                    @csrf
                    <button
                        type="button"
                        @click="open = false"
                        :disabled="submitting"
                        class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-all hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="flex flex-1 items-center justify-center gap-2 rounded-lg bg-gradient-to-br from-red-500 to-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-500/30 transition-all hover:shadow-xl hover:shadow-red-500/40 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <span x-show="submitting" x-cloak class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                        <span x-text="submitting ? 'Memproses...' : 'Ya, Logout'"></span>
                    </button>
                </form>
            </div>
        </div>
    </body>
</html>
