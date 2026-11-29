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

        @php $favicon = site_setting('favicon', site_setting('app_logo')); @endphp
        @if ($favicon)
            <link rel="icon" href="{{ site_asset($favicon) }}?v={{ @filemtime(storage_path('app/public/' . $favicon)) ?: '1' }}">
        @endif

        <title>Admin - {{ site_setting('app_name', config('app.name', 'Nexora')) }}</title>

        {{-- Inline and before first paint: sets data-theme on <html>. --}}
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
                $sideTheme = sidebar_theme('admin');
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
                    <x-app-logo label="Admin" />
                </div>

                <nav class="scrollbar-none flex-1 space-y-6 overflow-y-auto px-3 py-4">
                    @php
                        $sb = 'admin';
                        $mainItem = sidebar_item($sb, 'main', 'dashboard', 'Dashboard');
                        $mgmtItem = sidebar_item($sb, 'management', 'users', 'Users');
                        $finItems = [
                            ['key' => 'deposits', 'route' => 'admin.deposits.index', 'icon' => 'deposits', 'label' => 'Deposits', 'match' => 'admin.deposits.*'],
                            ['key' => 'withdrawals', 'route' => 'admin.withdrawals.index', 'icon' => 'withdrawals', 'label' => 'Withdrawals', 'match' => 'admin.withdrawals.*'],
                            ['key' => 'adjustment-history', 'route' => 'admin.adjustment-history.index', 'icon' => 'transactions', 'label' => 'Adjustment History', 'match' => 'admin.adjustment-history.*'],
                            ['key' => 'payment-methods', 'route' => 'admin.payment-methods.index', 'icon' => 'wallet', 'label' => 'Payment Methods', 'match' => 'admin.payment-methods.*'],
                        ];
                        $compItem = sidebar_item($sb, 'compliance', 'kyc', 'KYC Verification');
                        $supportItem = sidebar_item($sb, 'support', 'chat', 'Customer Service');
                        $tradeItem = sidebar_item($sb, 'trading', 'fast-trades', 'Trading Control');
                        $configItem = sidebar_item($sb, 'configuration', 'settings', 'Settings');
                        $sidebarCfgItem = sidebar_item($sb, 'configuration', 'sidebar', 'Sidebar');
                    @endphp

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'main', 'Main') }}" />
                        <div class="space-y-1">
                            @if ($mainItem['enabled'])
                                <x-nav-item href="{{ route('admin.dashboard') }}" icon="dashboard" :active="request()->routeIs('admin.dashboard')">
                                    {{ $mainItem['label'] }}
                                </x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'management', 'Management') }}" />
                        <div class="space-y-1">
                            @if ($mgmtItem['enabled'])
                                <x-nav-item href="{{ route('admin.users.index') }}" icon="users" :active="request()->routeIs('admin.users.*')">{{ $mgmtItem['label'] }}</x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'finance', 'Finance') }}" />
                        <div class="space-y-1">
                            @foreach ($finItems as $fi)
                                @php $f = sidebar_item($sb, 'finance', $fi['key'], $fi['label']); @endphp
                                @if ($f['enabled'])
                                    <x-nav-item href="{{ route($fi['route']) }}" icon="{{ $fi['icon'] }}" :active="request()->routeIs($fi['match'])">{{ $f['label'] }}</x-nav-item>
                                @endif
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'compliance', 'Compliance') }}" />
                        <div class="space-y-1">
                            @if ($compItem['enabled'])
                                <x-nav-item href="{{ route('admin.kyc.index') }}" icon="compliance" :active="request()->routeIs('admin.kyc.*')">{{ $compItem['label'] }}</x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'support', 'Support') }}" />
                        <div class="space-y-1">
                            @if ($supportItem['enabled'])
                                <x-nav-item href="{{ route('admin.chat.index') }}" icon="support" :active="request()->routeIs('admin.chat.*')">
                                    <span class="min-w-0 flex-1 truncate">{{ $supportItem['label'] }}</span>
                                    <span
                                        x-show="$store.adminChat.unread > 0"
                                        x-cloak
                                        class="notif-badge-glow flex h-5 min-w-[20px] shrink-0 items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold text-white"
                                        x-text="$store.adminChat.unread"
                                    ></span>
                                </x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'trading', 'Trading') }}" />
                        <div class="space-y-1">
                            @if ($tradeItem['enabled'])
                                <x-nav-item href="{{ route('admin.fast-trades.index') }}" icon="trading" :active="request()->routeIs('admin.fast-trades.*')">{{ $tradeItem['label'] }}</x-nav-item>
                            @endif
                        </div>
                    </div>

                    <div>
                        <x-nav-section title="{{ sidebar_section_title($sb, 'configuration', 'Configuration') }}" />
                        <div class="space-y-1">
                            @if ($configItem['enabled'])
                                <x-nav-item href="{{ route('admin.settings.index') }}" icon="settings" :active="request()->routeIs('admin.settings.index') && ! request()->routeIs('admin.settings.sidebar')">{{ $configItem['label'] }}</x-nav-item>
                            @endif
                            @if ($sidebarCfgItem['enabled'])
                                <x-nav-item href="{{ route('admin.settings.sidebar') }}" icon="palette" :active="request()->routeIs('admin.settings.sidebar')">{{ $sidebarCfgItem['label'] }}</x-nav-item>
                            @endif
                        </div>
                    </div>
                </nav>

                <div class="shrink-0 border-t border-white/10 px-3 py-3">
                    <div class="profile-card mb-2 flex items-center gap-3 rounded-lg bg-white/5 px-3 py-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-sm font-semibold text-white shadow-sm shadow-blue-900/40">
                            {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="profile-name block truncate text-sm font-medium text-white">{{ Auth::user()->name }}</span>
                            <span class="profile-role block text-xs font-medium text-slate-400">Administrator</span>
                        </span>
                    </div>

                    <button
                        type="button"
                        @click="$dispatch('open-admin-logout-modal')"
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
                            {{-- Theme switch, first in the cluster: it is a page
                                 preference, not an account action. --}}
                            <x-theme-toggle />

                            <span class="hidden items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 sm:inline-flex">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-blue-500 opacity-75"></span>
                                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                                </span>
                                Admin Console
                            </span>

                            <div class="relative" x-data="adminNotificationBell()">
                                <!-- Satu lonceng multifungsi untuk admin: event
                                     sistem (deposit/penarikan/KYC baru via
                                     polling /admin/notifications) digabung
                                     dengan pesan chat user (realtime via
                                     adminChat store) dalam satu dropdown,
                                     satu badge total, dan klik per-item
                                     menandai notifikasi tersebut dibaca. -->
                                <button
                                    type="button"
                                    x-ref="trigger"
                                    @click="toggle()"
                                    :class="{ 'bell-ring-anim': $store.adminChat.ringing }"
                                    class="relative rounded-full p-2 text-slate-500 transition-colors hover:bg-slate-100 hover:text-[#06142F] focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                >
                                    <span class="sr-only">Notifikasi</span>
                                    <!-- Continuous breathing glow while anything's unread — on top of
                                         the one-shot wiggle (bell-ring-anim) that fires per new message. -->
                                    <span
                                        x-show="totalUnread > 0"
                                        x-cloak
                                        class="notif-glow-pulse pointer-events-none absolute inset-0 m-auto h-8 w-8 rounded-full bg-blue-500/30 blur-md"
                                    ></span>
                                    <x-icon name="bell" class="relative h-5 w-5" />
                                    <span
                                        x-show="totalUnread > 0"
                                        x-cloak
                                        class="notif-badge-glow absolute -right-0.5 -top-0.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-500 px-1 text-[9px] font-bold text-white ring-2 ring-white"
                                        x-text="totalUnread > 9 ? '9+' : totalUnread"
                                    ></span>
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
                                        <span class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                x-show="dbUnread > 0"
                                                x-cloak
                                                @click="markAllRead()"
                                                class="text-xs font-medium text-blue-600 hover:text-blue-700"
                                            >
                                                Tandai dibaca
                                            </button>
                                            <span x-show="totalUnread > 0" x-cloak class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-700" x-text="totalUnread + ' baru'"></span>
                                        </span>
                                    </div>

                                    <div class="max-h-80 flex-1 overflow-y-auto">
                                        <!-- Event sistem: pengajuan deposit /
                                             penarikan / KYC baru dari user. -->
                                        <template x-for="item in items" :key="item.id">
                                            <a :href="item.url" @click.prevent="openItem(item)" class="flex gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-0 hover:bg-slate-50">
                                                <span class="mt-0.5 shrink-0 text-blue-600">
                                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 8v4.5m0 3v.01"/></svg>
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
                                                </span>
                                            </a>
                                        </template>

                                        <!-- Pesan chat user (realtime). -->
                                        <template x-if="items.length === 0 && $store.adminChat.unread === 0">
                                            <div class="flex flex-col items-center gap-2 px-4 py-8 text-center">
                                                <x-icon name="support" class="h-6 w-6 text-slate-300" />
                                                <p class="text-xs text-slate-400">Tidak ada notifikasi.</p>
                                            </div>
                                        </template>

                                        <template x-if="$store.adminChat.unreadConversations.length > 0">
                                            <p class="border-b border-slate-100 px-4 pb-1 pt-3 text-[10px] font-bold uppercase tracking-wide text-slate-400">Pesan Chat</p>
                                        </template>

                                        <template x-for="c in $store.adminChat.unreadConversations" :key="'chat-'+c.id">
                                            <a :href="c.show_url" class="flex items-center gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-0 hover:bg-slate-50">
                                                <span class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-700" x-text="c.user_name.charAt(0).toUpperCase()"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="truncate text-sm font-medium text-[#06142F]" x-text="c.user_name"></p>
                                                    <p class="truncate text-xs text-slate-400" x-text="c.subject"></p>
                                                </div>
                                                <span class="shrink-0 rounded-full bg-blue-500 px-1.5 py-0.5 text-[10px] font-bold text-white" x-text="c.unread_count"></span>
                                            </a>
                                        </template>
                                     </div>
                                 </div>
                                 </div>
                                 </template>
                             </div>

                            <div class="hidden text-right sm:block">
                                <p class="text-sm font-semibold leading-tight text-[#06142F]">{{ Auth::user()->name }}</p>
                                <p class="text-xs font-medium leading-tight text-slate-400">Admin</p>
                            </div>
                            <div class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 text-sm font-semibold text-white shadow-sm shadow-blue-900/30">
                                {{ Str::of(Auth::user()->name)->substr(0, 1)->upper() }}
                            </div>
                        </div>
                    </div>
                </header>

                <main class="flex-1 bg-[#F8FAFC] px-4 pb-24 pt-5 sm:px-6 sm:pb-24 sm:pt-6 lg:px-10 lg:py-8">
                    @yield('content')
                </main>
            </div>
            <!-- Toast: pops up on every admin page the instant a new chat
                 message arrives (Echo push), regardless of which page is
                 open — the notification itself, on top of the passive
                 bell badge / sidebar count above. -->
            <div
                x-data
                x-show="$store.adminChat.toast"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-3 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="fixed bottom-5 right-5 z-[70] w-80 cursor-pointer overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl shadow-slate-900/15"
                @click="window.location.href = $store.adminChat.toast.show_url"
            >
                <div class="flex gap-3 p-4">
                    <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-500 to-blue-600 text-white shadow-sm shadow-blue-900/30">
                        <x-icon name="support" class="h-5 w-5" />
                        <span class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full bg-green-500 ring-2 ring-white"></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-semibold text-blue-600">Pesan Baru</p>
                            <button type="button" @click.stop="$store.adminChat.dismissToast()" class="shrink-0 rounded p-0.5 text-slate-400 hover:text-slate-600">
                                <x-icon name="close" class="h-3.5 w-3.5" />
                            </button>
                        </div>
                        <p class="mt-1 truncate text-sm font-semibold text-[#06142F]" x-text="$store.adminChat.toast?.sender_name"></p>
                        <p class="mt-0.5 truncate text-xs text-slate-500" x-text="$store.adminChat.toast?.body"></p>
                    </div>
                </div>
                <div class="h-0.5 w-full bg-slate-100">
                    <div class="h-full bg-blue-500" :class="$store.adminChat.toast ? 'ft-toast-countdown' : ''"></div>
                </div>
            </div>
        </div>

        <script>
            // Registered before Alpine.start() runs (app.js listens for this
            // same event) so every admin page shares one source of truth for
            // unread chat state — the sidebar badge, the topbar bell +
            // dropdown, and the toast all read from this store instead of
            // each polling independently.
            document.addEventListener('alpine:init', () => {
                Alpine.store('adminChat', {
                    unread: 0,
                    unreadConversations: [],
                    toast: null,
                    toastTimer: null,
                    ringTimer: null,
                    ringing: false,
                    pollPrimed: false,

                    init() {
                        // Echo/Reverb gives an instant push when it's
                        // running; the polling loop (same window.startPolling
                        // used for market prices) is what actually
                        // guarantees this stays correct even when Reverb
                        // isn't up — it's the source of truth, Echo is just
                        // a shortcut to get there sooner.
                        window.Echo.private('admin.chat').listen('.message.sent', (e) => {
                            if (e.sender_role !== 'user') return;

                            this.unread += 1;
                            this.showToast(e);

                            // Keep unreadConversations in sync with what Echo
                            // just delivered so the next poll tick's diff
                            // (above) doesn't see a rise it doesn't already
                            // know about and re-toast the same message.
                            const existing = this.unreadConversations.find((c) => c.id === e.chat_conversation_id);
                            if (existing) {
                                existing.unread_count += 1;
                            } else {
                                this.unreadConversations.push({
                                    id: e.chat_conversation_id,
                                    user_name: e.sender_name,
                                    subject: '',
                                    unread_count: 1,
                                    show_url: `{{ url('/admin/chat') }}/${e.chat_conversation_id}`,
                                });
                            }
                        });

                        window.startPolling('{{ route('admin.chat.list') }}', (conversations) => {
                            const unread = conversations.filter((c) => c.unread_count > 0);

                            // Toast off the poll too (not just Echo) — a
                            // conversation whose unread_count rose since the
                            // last tick got a new message no matter whether
                            // Reverb delivered it live, so it still deserves
                            // a notification, just up to 5s later. Skipped on
                            // the very first tick — that one is just
                            // establishing the baseline, not "new" messages.
                            if (this.pollPrimed) {
                                unread.forEach((c) => {
                                    const before = this.unreadConversations.find((p) => p.id === c.id);
                                    if (c.unread_count > (before?.unread_count ?? 0)) {
                                        this.showToast({
                                            sender_name: c.user_name,
                                            body: 'Ada pesan baru — ' + c.subject,
                                            chat_conversation_id: c.id,
                                        });
                                    }
                                });
                            }

                            this.unreadConversations = unread;
                            this.unread = unread.reduce((sum, c) => sum + c.unread_count, 0);
                            this.pollPrimed = true;
                        }, 5000);
                    },

                    showToast(e) {
                        this.toast = {
                            sender_name: e.sender_name,
                            body: e.preview ?? e.body,
                            show_url: `{{ url('/admin/chat') }}/${e.chat_conversation_id}`,
                        };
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
                        // Force a reflow so re-adding the class replays the
                        // CSS animation even if it's still mid-play from a
                        // message that arrived moments ago. Alpine.store()
                        // objects don't get the $nextTick magic that x-data
                        // components do, so a plain setTimeout(0) stands in.
                        setTimeout(() => {
                            this.ringing = true;
                            clearTimeout(this.ringTimer);
                            this.ringTimer = setTimeout(() => { this.ringing = false; }, 650);
                        }, 0);
                    },
                });

                Alpine.store('adminChat').init();

                window.adminNotificationBell = () => ({
                    open: false,
                    panelStyle: {},
                    items: [],
                    dbUnread: 0,

                    get totalUnread() {
                        return this.dbUnread + this.$store.adminChat.unread;
                    },

                    init() {
                        window.startPolling('{{ route('admin.notifications.index') }}', (data) => {
                            this.items = data.notifications;
                            this.dbUnread = data.unread_count;
                        }, 30000);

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
                            this.dbUnread = Math.max(0, this.dbUnread - 1);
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
                        if (this.dbUnread === 0) return;
                        const restore = this.dbUnread;
                        this.items.forEach((i) => { i.read = true; });
                        this.dbUnread = 0;
                        try {
                            const res = await fetch('{{ route('admin.notifications.readAll') }}', {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                            });
                            if (!res.ok) throw new Error('failed');
                        } catch (error) {
                            this.dbUnread = restore;
                            this.refresh();
                        }
                    },

                    async refresh() {
                        try {
                            const res = await fetch('{{ route('admin.notifications.index') }}', { headers: { Accept: 'application/json' } });
                            if (!res.ok) return;
                            const data = await res.json();
                            this.items = data.notifications;
                            this.dbUnread = data.unread_count;
                        } catch (error) {}
                    },
                });
            });
        </script>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>

        @yield('scripts')

        {{-- Scroll to Top — tampilan & behavior disamakan dengan versi
             landing page (guest-footer.blade.php): gold gradient circle,
             icon panah gelap, threshold scroll 400px, smooth scroll.
             Warna hardcoded (var --gold-*/--navy-950 tidak tersedia di
             layout admin). Dinaikkan ke bottom-20 di mobile supaya tidak
             menutupi toast chat admin (fixed bottom-5 right-5 z-[70]);
             di sm+ mengikuti posisi landing page. --}}
        <div x-data="{ showScrollTop: false }"
            x-init="window.addEventListener('scroll', () => showScrollTop = window.scrollY > 400)">
            <button type="button" x-show="showScrollTop" x-cloak
                @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                aria-label="Scroll ke atas" title="Kembali ke atas"
                class="fixed bottom-20 right-4 lg:bottom-6 lg:right-6 z-40 flex items-center justify-center w-11 h-11 rounded-full transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-[#070B14]"
                style="background: linear-gradient(180deg, #E0BE72, #D4A94C); box-shadow: 0 8px 20px rgba(0,0,0,0.35);">
                <svg class="w-5 h-5 text-[#070B14]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                </svg>
            </button>
        </div>

        @php
            // Mobile bottom navbar — 4 menu utama + 1 "Lainnya". Menu umum
            // adalah sumber menu yang sama (sidebar_item) dengan sidebar
            // desktop, sehingga permission & label tetap sinkron.
            $mb = 'admin';
            $mNav = [
                ['key' => 'main_dashboard', 'section' => 'main', 'item' => 'dashboard', 'label' => 'Dashboard',
                 'href' => route('admin.dashboard'), 'icon' => 'dashboard', 'match' => 'admin.dashboard'],
                ['key' => 'mgmt_users', 'section' => 'management', 'item' => 'users', 'label' => 'Users',
                 'href' => route('admin.users.index'), 'icon' => 'users', 'match' => 'admin.users.*'],
                ['key' => 'fin_deposits', 'section' => 'finance', 'item' => 'deposits', 'label' => 'Deposits',
                 'href' => route('admin.deposits.index'), 'icon' => 'deposits', 'match' => 'admin.deposits.*'],
                ['key' => 'fin_withdrawals', 'section' => 'finance', 'item' => 'withdrawals', 'label' => 'Withdrawals',
                 'href' => route('admin.withdrawals.index'), 'icon' => 'withdrawals', 'match' => 'admin.withdrawals.*'],
            ];
            $mNavEnabled = [];
            foreach ($mNav as $m) {
                $resolved = sidebar_item($mb, $m['section'], $m['item'], $m['label']);
                if ($resolved['enabled']) {
                    $mNavEnabled[] = [
                        'label' => $resolved['label'], 'href' => $m['href'], 'icon' => $m['icon'],
                        'active' => request()->routeIs($m['match']),
                    ];
                }
            }
            // Menu tersisa untuk bottom sheet "Lainnya" — dikelompokkan sesuai
            // grouping sidebar desktop.
            $mOther = [
                ['title' => null, 'groupId' => 'finance', 'items' => [
                    ['section' => 'finance', 'item' => 'adjustment-history', 'label' => 'Adjustment History',
                     'href' => route('admin.adjustment-history.index'), 'icon' => 'transactions', 'match' => 'admin.adjustment-history.*'],
                    ['section' => 'finance', 'item' => 'payment-methods', 'label' => 'Payment Methods',
                     'href' => route('admin.payment-methods.index'), 'icon' => 'wallet', 'match' => 'admin.payment-methods.*'],
                ]],
                ['title' => sidebar_section_title($mb, 'compliance', 'Compliance'), 'groupId' => 'compliance', 'items' => [
                    ['section' => 'compliance', 'item' => 'kyc', 'label' => 'KYC Verification',
                     'href' => route('admin.kyc.index'), 'icon' => 'compliance', 'match' => 'admin.kyc.*'],
                ]],
                ['title' => sidebar_section_title($mb, 'support', 'Support'), 'groupId' => 'support', 'items' => [
                    ['section' => 'support', 'item' => 'chat', 'label' => 'Customer Service',
                     'href' => route('admin.chat.index'), 'icon' => 'support', 'match' => 'admin.chat.*'],
                ]],
                ['title' => sidebar_section_title($mb, 'trading', 'Trading'), 'groupId' => 'trading', 'items' => [
                    ['section' => 'trading', 'item' => 'fast-trades', 'label' => 'Trading Control',
                     'href' => route('admin.fast-trades.index'), 'icon' => 'trading', 'match' => 'admin.fast-trades.*'],
                ]],
                ['title' => sidebar_section_title($mb, 'configuration', 'Configuration'), 'groupId' => 'configuration', 'items' => [
                    ['section' => 'configuration', 'item' => 'settings', 'label' => 'Settings',
                     'href' => route('admin.settings.index'), 'icon' => 'settings', 'match' => 'admin.settings.index'],
                    ['section' => 'configuration', 'item' => 'sidebar', 'label' => 'Sidebar',
                     'href' => route('admin.settings.sidebar'), 'icon' => 'palette', 'match' => 'admin.settings.sidebar'],
                ]],
            ];
            $mMainActive = false;
            foreach ($mNavEnabled as $m) { if ($m['active']) { $mMainActive = true; break; } }
            // "Lainnya" aktif ketika halaman aktif ada di salah satu menu lain.
            $mOtherActive = false;
            foreach ($mOther as $g) {
                foreach ($g['items'] as $o) {
                    $res = sidebar_item($mb, $o['section'], $o['item'], $o['label']);
                    if ($res['enabled'] && request()->routeIs($o['match'])) { $mOtherActive = true; break 2; }
                }
            }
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
            @foreach ($mNavEnabled as $m)
                <a
                    href="{{ $m['href'] }}"
                    class="{{ $m['active'] ? 'text-[#06142F]' : 'text-slate-400 hover:text-slate-600' }} flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 py-2"
                >
                    <span class="relative flex h-7 w-7 items-center justify-center rounded-lg {{ $m['active'] ? 'bg-blue-50 text-blue-600' : '' }}">
                        <x-icon :name="$m['icon']" class="h-5 w-5" />
                    </span>
                    <span class="max-w-full truncate text-[10px] font-semibold leading-tight">{{ $m['label'] }}</span>
                </a>
            @endforeach

            <!-- Lainnya -->
            <button
                type="button"
                @click="moreOpen = true"
                :class="moreOpen || {{ $mOtherActive ? 'true' : 'false' }} ? 'text-[#06142F]' : 'text-slate-400 hover:text-slate-600'"
                class="flex min-w-0 flex-1 flex-col items-center gap-0.5 px-1 py-2"
            >
                <span class="relative flex h-7 w-7 items-center justify-center rounded-lg {{ $mOtherActive ? 'bg-blue-50 text-blue-600' : '' }}">
                    <x-icon name="menu" class="h-5 w-5" />
                </span>
                <span class="max-w-full truncate text-[10px] font-semibold leading-tight">Lainnya</span>
            </button>
        </nav>

        <!-- Bottom sheet "Lainnya" — berisi semua menu admin selain 4 menu utama -->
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
                    @foreach ($mOther as $g)
                        @php
                            // Cek apakah kelompok masih punya item yang enabled.
                            $hasEnabled = false;
                            foreach ($g['items'] as $o) {
                                if (sidebar_item($mb, $o['section'], $o['item'], $o['label'])['enabled']) { $hasEnabled = true; break; }
                            }
                        @endphp
                        @if ($hasEnabled)
                            @if ($g['title'])
                                <p class="px-3 pb-1 pt-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ $g['title'] }}</p>
                            @endif
                            <div class="space-y-0.5">
                                @foreach ($g['items'] as $o)
                                    @php $r = sidebar_item($mb, $o['section'], $o['item'], $o['label']); @endphp
                                    @if ($r['enabled'])
                                        @php $act = request()->routeIs($o['match']); @endphp
                                        <a
                                            href="{{ $o['href'] }}"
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

                        <form method="POST" action="{{ route('admin.logout') }}" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row" x-data="{ submitting: false }" @submit="submitting = true">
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
        </div>
        <!-- /Mobile bottom navbar -->

        <!-- Modal Logout Admin Desktop (Outside Sidebar) -->
        <div 
            x-data="{ open: false }"
            @open-admin-logout-modal.window="open = true"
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
                aria-labelledby="logout-modal-title-admin"
            >
                <!-- Icon & Content -->
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-red-500 to-red-600">
                        <x-icon name="logout" class="h-6 w-6 text-white" />
                    </div>
                    <div class="flex-1">
                        <h3 id="logout-modal-title-admin" class="text-lg font-semibold text-[#06142F]">
                            Konfirmasi Logout Admin
                        </h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                            Apakah Anda yakin ingin keluar dari panel admin? Anda perlu login kembali untuk mengakses panel admin.
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <form 
                    method="POST" 
                    action="{{ route('admin.logout') }}" 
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
