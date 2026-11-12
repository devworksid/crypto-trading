@php
    // Public step-by-step walkthrough — distinct from /fitur (what the
    // platform offers) and /pasar /trading (market/trading previews): this
    // page explains the order a guest would actually use the platform in.
    // Purely presentational, same guest-page pattern as landing/pasar/
    // trading/fitur (auth redirect, shared navbar/footer/styles partials).
    if (auth()->check()) {
        $isAdmin = auth()->user()->role === 'admin';
        header('Location: ' . ($isAdmin ? route('admin.dashboard') : route('dashboard')));
        exit;
    }

    $steps = [
        ['number' => '01', 'title' => 'Buat Akun', 'desc' => 'Daftar dan buat akun untuk mulai menggunakan platform.'],
        ['number' => '02', 'title' => 'Jelajahi Market', 'desc' => 'Pantau berbagai aset dan pahami pergerakan harga melalui halaman Pasar.'],
        ['number' => '03', 'title' => 'Analisis Pergerakan', 'desc' => 'Gunakan chart dan informasi market untuk memahami kondisi aset yang ingin Anda pantau.'],
        ['number' => '04', 'title' => 'Pilih Aset', 'desc' => 'Tentukan aset yang ingin dipantau atau digunakan dalam aktivitas trading.'],
        ['number' => '05', 'title' => 'Mulai Trading', 'desc' => 'Gunakan workspace trading untuk melakukan aktivitas trading sesuai strategi Anda.'],
        ['number' => '06', 'title' => 'Pantau Portfolio', 'desc' => 'Pantau aset dan perkembangan portfolio Anda melalui informasi yang tersedia.'],
    ];

    $brand = site_brand();
    $appName = site_setting('app_name', $brand);
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php 
        $favicon = site_setting('favicon', site_setting('app_logo'));
        $faviconUrl = $favicon ? site_asset($favicon) . '?v=' . (@filemtime(storage_path('app/public/' . $favicon)) ?: '1') : null;
    @endphp
    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif
    <title>Cara Kerja — {{ $appName }}</title>
    <meta name="description"
        content="Pelajari bagaimana {{ $brand }} membantu Anda memahami market dan melakukan aktivitas trading dengan lebih terarah.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Loaded without blocking first paint; display=swap shows the fallback font until it arrives. --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('partials.guest-styles')
</head>

<body class="antialiased">

    @include('partials.guest-navbar')

    {{-- =========================================================
    PAGE HEADER — centered heading + breadcrumb, identical pattern to
    /pasar, /trading, and /fitur's page header (same hero-bg, container
    width, spacing, and typography) so /cara-kerja reads as the same
    site instead of a separate marketing hero.
    ========================================================== --}}
    <section class="hero-bg relative pt-32 pb-14 lg:pt-40 lg:pb-16">
        <div class="max-w-3xl mx-auto px-5 sm:px-8 text-center relative z-10">
            <nav aria-label="Breadcrumb"
                class="fade-up fade-up-1 mb-5 flex items-center justify-center gap-2 text-[13.5px] text-white/50">
                <a href="{{ route('landing') }}" class="hover:text-white transition-colors">Beranda</a>
                <svg class="w-3.5 h-3.5 text-white/30 shrink-0" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                </svg>
                <span class="text-white/80 font-medium" aria-current="page">Cara Kerja</span>
            </nav>

            <h1 class="fade-up fade-up-2 text-[34px] sm:text-[42px] lg:text-[48px] font-extrabold text-white tracking-tight mb-4">
                Cara Kerja
            </h1>
            <p class="fade-up fade-up-3 text-[16px] sm:text-[17px] text-white/60 leading-relaxed">
                Pelajari bagaimana {{ $brand }} membantu Anda memahami market dan melakukan aktivitas trading dengan lebih
                terarah.
            </p>
        </div>
    </section>

    {{-- =========================================================
    WORKFLOW — vertical step timeline (numbered circle + connecting
    line), not a grid of filled cards, so the flow reads as one
    continuous process rather than six disconnected tiles.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="max-w-3xl mx-auto px-5 sm:px-8">
            <div class="relative">
                <div class="absolute left-[27px] sm:left-[31px] top-3 bottom-3 w-px bg-white/10" aria-hidden="true">
                </div>

                <div class="space-y-10 lg:space-y-12">
                    @foreach ($steps as $step)
                        <div class="relative flex items-start gap-5 sm:gap-6">
                            <span
                                class="relative z-10 shrink-0 w-14 h-14 sm:w-16 sm:h-16 rounded-full flex items-center justify-center font-extrabold text-[18px] sm:text-[20px] text-[var(--gold-500)]"
                                style="background: var(--navy-900); border: 1px solid rgba(255,255,255,0.1);">
                                {{ $step['number'] }}
                            </span>
                            <div class="pt-3 sm:pt-4 min-w-0">
                                <h3 class="text-[18px] sm:text-[20px] font-bold text-white mb-1.5">{{ $step['title'] }}</h3>
                                <p class="text-[15px] text-white/55 leading-relaxed max-w-md">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    DIRANCANG AGAR LEBIH MUDAH DIPAHAMI
    ========================================================== --}}
    <section class="py-16 lg:py-20 border-t border-white/5" style="background: var(--navy-950);">
        <div class="max-w-2xl mx-auto px-5 sm:px-8 text-center">
            <h2 class="text-[24px] sm:text-[28px] font-extrabold text-white tracking-tight leading-tight mb-4">
                Dirancang Agar Lebih Mudah Dipahami
            </h2>
            <p class="text-[16px] text-white/60 leading-relaxed">
                {{ $brand }} menyusun informasi market, chart, dan aktivitas trading dalam alur yang terstruktur agar Anda
                dapat menemukan informasi penting dengan lebih mudah.
            </p>
        </div>
    </section>

    {{-- =========================================================
    MARKET → ANALISIS → TRADING → MONITORING — lighter secondary
    summary, reusing the same numbered grid pattern as the landing
    page's own "Cara Kerja" section for visual consistency.
    ========================================================== --}}
    <section class="py-16 lg:py-24 border-t border-white/5" style="background: var(--navy-800);">
        <div class="w-full px-5 sm:px-8 lg:px-12 xl:px-16">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-6">
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">Market</div>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Temukan dan pantau aset yang menarik
                        perhatian Anda.</p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">Analisis</div>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Pelajari pergerakan harga melalui
                        visualisasi chart dan data market.</p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">Trading</div>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Lanjutkan ke workspace trading untuk
                        melakukan aktivitas trading.</p>
                </div>
                <div class="text-center lg:text-left">
                    <div class="text-[15px] font-extrabold text-[var(--gold-500)] mb-3">Monitoring</div>
                    <p class="text-[14.5px] text-white/50 leading-relaxed">Pantau perkembangan aset dan portfolio
                        Anda.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- =========================================================
    CTA
    ========================================================== --}}
    <section class="relative py-20 lg:py-24 overflow-hidden"
        style="background: linear-gradient(135deg, var(--navy-950), var(--navy-800));">
        <div class="absolute inset-0 hero-grid opacity-40"></div>
        <div class="relative max-w-3xl mx-auto px-5 sm:px-8 text-center">
            <h2 class="text-[28px] sm:text-[38px] font-extrabold text-white tracking-tight leading-tight mb-4">
                Mulai Jelajahi <span class="gold-text">{{ $brand }}</span>
            </h2>
            <p class="text-[16px] text-white/60 mb-9 max-w-lg mx-auto">
                Jelajahi market dan temukan pengalaman trading yang lebih terstruktur.
            </p>
            <div class="flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <a href="{{ route('pasar') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-bold text-[15px] text-[var(--navy-950)] transition-transform hover:-translate-y-0.5"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    Jelajahi Pasar
                </a>
                <a href="{{ route('register') }}"
                    class="inline-flex items-center justify-center px-8 py-3.5 rounded-xl font-semibold text-[15px] text-white border border-white/18 hover:bg-white/5 transition-colors">
                    Mulai Trading
                </a>
            </div>
        </div>
    </section>

    @include('partials.guest-footer')

</body>

</html>
