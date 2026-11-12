{{-- =========================================================
FOOTER — mobile: single-column stack (no grid-cols until `sm`).
Tablet (`sm`): brand banner full width, 4 nav columns as a 2x2 grid.
Desktop (`lg`): brand + 4 nav columns in one row, brand given extra
width (col-span-2) to carry more visual weight per the brand area.
Every link below points to a real named route — no Privacy Policy /
Terms / FAQ / Pusat Bantuan entries, since none of those pages exist
in this project yet ("Customer Service" stays plain text for the same
reason). Portfolio/Pengaturan/Market/Order point at real auth-gated
routes (wallet.index/settings.index/market.index/trades.index) — a
guest clicking them is redirected to login by the auth middleware,
which is a valid destination, not a dead link.
========================================================== --}}
<footer class="border-t border-white/5 pt-14 pb-8" style="background: var(--navy-950);">
    @php
        $brand = site_brand();
        $appLogo = site_setting('app_logo');
        $footerDescription = site_setting('footer_description', 'Platform trading crypto dengan visualisasi market real-time — pantau pasar, analisis pergerakan harga, dan kelola aktivitas trading dalam satu tempat.');
    @endphp
    <div class="max-w-7xl mx-auto px-5 sm:px-8">
        <div class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-6 mb-10">
            <div class="sm:col-span-2 lg:col-span-2">
                <div class="flex items-center gap-2.5 mb-3">
                    @if ($appLogo)
                        <img src="{{ site_asset($appLogo) }}" alt="{{ $brand }}" width="{{ logo_size() }}" height="{{ logo_size() }}" style="width: {{ logo_size() }}px; height: auto;" class="rounded-lg object-contain" />
                    @else
                        <span
                            class="w-8 h-8 rounded-lg bg-[var(--navy-800)] text-white flex items-center justify-center font-extrabold text-sm">{{ mb_strtoupper(mb_substr($brand, 0, 1)) }}</span>
                    @endif
                    <span class="font-bold text-[17px] tracking-tight text-white">{{ $brand }}</span>
                </div>
                <p class="text-[14px] text-white/50 leading-relaxed max-w-[280px]">{{ $footerDescription }}</p>
            </div>
            <div>
                <h5 class="text-[13px] font-bold text-[var(--gold-500)] tracking-wide mb-4">PLATFORM</h5>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('landing') }}"
                            class="text-[14px] text-white/50 hover:text-white">Beranda</a></li>
                    <li><a href="{{ route('pasar') }}"
                            class="text-[14px] text-white/50 hover:text-white">Pasar</a></li>
                    <li><a href="{{ route('trading') }}"
                            class="text-[14px] text-white/50 hover:text-white">Trading</a></li>
                    <li><a href="{{ route('fitur') }}"
                            class="text-[14px] text-white/50 hover:text-white">Fitur</a></li>
                    <li><a href="{{ route('cara-kerja') }}"
                            class="text-[14px] text-white/50 hover:text-white">Cara Kerja</a></li>
                </ul>
            </div>
            <div>
                <h5 class="text-[13px] font-bold text-[var(--gold-500)] tracking-wide mb-4">TRADING</h5>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('trading') }}"
                            class="text-[14px] text-white/50 hover:text-white">Spot Trading</a></li>
                    <li><a href="{{ route('market.index') }}"
                            class="text-[14px] text-white/50 hover:text-white">Market</a></li>
                    <li><a href="{{ route('trades.index') }}"
                            class="text-[14px] text-white/50 hover:text-white">Order</a></li>
                </ul>
            </div>
            <div>
                <h5 class="text-[13px] font-bold text-[var(--gold-500)] tracking-wide mb-4">AKUN</h5>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('login') }}"
                            class="text-[14px] text-white/50 hover:text-white">Masuk</a></li>
                    <li><a href="{{ route('register') }}"
                            class="text-[14px] text-white/50 hover:text-white">Daftar</a></li>
                    <li><a href="{{ route('wallet.index') }}"
                            class="text-[14px] text-white/50 hover:text-white">Portfolio</a></li>
                    <li><a href="{{ route('settings.index') }}"
                            class="text-[14px] text-white/50 hover:text-white">Pengaturan</a></li>
                </ul>
            </div>
            <div>
                <h5 class="text-[13px] font-bold text-[var(--gold-500)] tracking-wide mb-4">BANTUAN</h5>
                <ul class="space-y-2.5">
                    <li><span class="text-[14px] text-white/40">Customer Service</span></li>
                </ul>
            </div>
        </div>
        <div class="pt-6 border-t border-white/5 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-[13px] text-white/40">&copy; {{ date('Y') }} {{ $brand }}. Seluruh hak cipta dilindungi.</p>
        </div>
    </div>
</footer>

{{-- =========================================================
SCROLL TO TOP — shared across every guest page through this partial
(included by /, /pasar, /trading, /fitur, /cara-kerja right before
</body>), so there's exactly one implementation instead of one per
page. Same x-init + window.addEventListener('scroll', ...) pattern
already used by the navbar's `scrolled` state (guest-navbar.blade.php)
— one listener per page load; there's no SPA router here (every guest
link is a full page navigation), so the listener is torn down with the
rest of the DOM on navigation instead of needing manual cleanup.
Placed as a sibling of <footer>, not nested inside it, so its `fixed`
positioning stays relative to the viewport.
========================================================== --}}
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
        class="fixed bottom-5 right-4 sm:bottom-6 sm:right-6 z-40 flex items-center justify-center w-11 h-11 rounded-full transition-transform hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white/70 focus:ring-offset-2 focus:ring-offset-[var(--navy-950)]"
        style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500)); box-shadow: 0 8px 20px rgba(0,0,0,0.35);">
        <svg class="w-5 h-5 text-[var(--navy-950)]" fill="none" viewBox="0 0 24 24" stroke="currentColor"
            stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
        </svg>
    </button>
</div>
