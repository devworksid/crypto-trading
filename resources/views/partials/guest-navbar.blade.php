@php
    // "Pasar", "Trading", and "Fitur" each get their own subtle active
    // indicator on their dedicated pages. "Cara Kerja" has no dedicated
    // page yet — it only exists as a section on the landing page, so from
    // any other guest page it must point back to landing() + the anchor,
    // otherwise clicking it there would silently do nothing.
    $pasarActive = request()->routeIs('pasar');
    $tradingActive = request()->routeIs('trading');
    $fiturActive = request()->routeIs('fitur');
    $caraKerjaActive = request()->routeIs('cara-kerja');

    $navItemClass = fn ($active) => $active
        ? 'text-[var(--gold-400)] font-semibold'
        : 'text-white/75 hover:text-white';

    $brand = site_brand();
    $appLogo = site_setting('app_logo');
@endphp

{{-- =========================================================
NAVBAR
========================================================== --}}
<header x-data="{ scrolled: false, mobileOpen: false }"
    x-init="scrolled = window.scrollY > 24; window.addEventListener('scroll', () => scrolled = window.scrollY > 24)"
    :class="(scrolled || mobileOpen) ? 'navbar-solid' : 'navbar-transparent'" class="navbar-transition fixed top-0 inset-x-0 z-50">
    <nav class="max-w-7xl mx-auto px-5 sm:px-8 h-16 lg:h-[72px] flex items-center justify-between">
        {{-- Logo --}}
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5 shrink-0">
            @if ($appLogo)
                <img src="{{ site_asset($appLogo) }}" alt="{{ $brand }}" width="{{ logo_size() }}" height="{{ logo_size() }}" style="width: {{ logo_size() }}px; height: auto;" class="rounded-lg object-contain" />
            @else
                <span class="w-8 h-8 rounded-lg flex items-center justify-center font-extrabold text-sm bg-white/10 text-white border border-white/15">
                    {{ mb_strtoupper(mb_substr($brand, 0, 1)) }}
                </span>
            @endif
            <span class="font-bold text-[17px] tracking-tight text-white">
                {{ $brand }}
            </span>
        </a>

        {{-- Desktop nav --}}
        <div class="hidden lg:flex items-center gap-9">
            <a href="{{ route('pasar') }}" class="relative text-[14.5px] transition-colors {{ $navItemClass($pasarActive) }}">
                Pasar
                @if ($pasarActive)
                    <span class="absolute left-0 right-0 -bottom-2 h-0.5 rounded-full"
                        style="background: var(--gold-500);"></span>
                @endif
            </a>
            <a href="{{ route('trading') }}" class="relative text-[14.5px] transition-colors {{ $navItemClass($tradingActive) }}">
                Trading
                @if ($tradingActive)
                    <span class="absolute left-0 right-0 -bottom-2 h-0.5 rounded-full"
                        style="background: var(--gold-500);"></span>
                @endif
            </a>
            <a href="{{ route('fitur') }}" class="relative text-[14.5px] transition-colors {{ $navItemClass($fiturActive) }}">
                Fitur
                @if ($fiturActive)
                    <span class="absolute left-0 right-0 -bottom-2 h-0.5 rounded-full"
                        style="background: var(--gold-500);"></span>
                @endif
            </a>
            <a href="{{ route('cara-kerja') }}" class="relative text-[14.5px] transition-colors {{ $navItemClass($caraKerjaActive) }}">
                Cara Kerja
                @if ($caraKerjaActive)
                    <span class="absolute left-0 right-0 -bottom-2 h-0.5 rounded-full"
                        style="background: var(--gold-500);"></span>
                @endif
            </a>
        </div>

        {{-- Desktop auth --}}
        <div class="hidden lg:flex items-center gap-3">
            <a href="{{ route('login') }}"
                class="text-[14.5px] font-semibold px-4 py-2 rounded-lg text-white hover:bg-white/10 transition-colors">
                Masuk
            </a>
            <a href="{{ route('register') }}"
                class="text-[14.5px] font-bold px-5 py-2.5 rounded-lg text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                Mulai Sekarang
            </a>
        </div>

        {{-- Mobile hamburger --}}
        <button @click="mobileOpen = !mobileOpen"
            class="lg:hidden w-10 h-10 flex items-center justify-center rounded-lg text-white hover:bg-white/10 transition-colors"
            aria-label="Buka menu">
            <svg x-show="!mobileOpen" xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg x-show="mobileOpen" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    </nav>

    {{-- Mobile menu --}}
    <div x-show="mobileOpen" x-cloak x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        class="lg:hidden bg-[var(--navy-900)] border-t border-white/10 shadow-2xl">
        <div class="px-5 py-4 flex flex-col gap-1">
            <a href="{{ route('pasar') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-medium transition-colors hover:bg-white/5 {{ $pasarActive ? 'text-[var(--gold-400)] font-semibold bg-white/5' : 'text-white/80' }}">Pasar</a>
            <a href="{{ route('trading') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-medium transition-colors hover:bg-white/5 {{ $tradingActive ? 'text-[var(--gold-400)] font-semibold bg-white/5' : 'text-white/80' }}">Trading</a>
            <a href="{{ route('fitur') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-medium transition-colors hover:bg-white/5 {{ $fiturActive ? 'text-[var(--gold-400)] font-semibold bg-white/5' : 'text-white/80' }}">Fitur</a>
            <a href="{{ route('cara-kerja') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-medium transition-colors hover:bg-white/5 {{ $caraKerjaActive ? 'text-[var(--gold-400)] font-semibold bg-white/5' : 'text-white/80' }}">Cara Kerja</a>
            <div class="h-px bg-white/10 my-2"></div>
            <a href="{{ route('login') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-semibold text-white text-center border border-white/20 hover:bg-white/10 transition-colors">Masuk</a>
            <a href="{{ route('register') }}"
                class="px-3 py-3 rounded-lg text-[15px] font-bold text-[var(--navy-950)] text-center transition-transform hover:-translate-y-0.5"
                style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">Mulai Sekarang</a>
        </div>
    </div>
</header>
