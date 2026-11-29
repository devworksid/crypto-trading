@props(['heading' => null, 'subtitle' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php $favicon = site_setting('favicon', site_setting('app_logo')); @endphp
        @if ($favicon)
            <link rel="icon" href="{{ site_asset($favicon) }}?v={{ @filemtime(storage_path('app/public/' . $favicon)) ?: '1' }}">
        @endif

        <title>{{ site_brand() }}</title>

        {{-- Inline and before first paint: sets data-theme on <html>. --}}
        @include('partials.theme-head')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Guest pages need no realtime: stops Echo from opening a Reverb socket (see resources/js/echo.js). -->
        <script>window.__REALTIME_DISABLED__ = true;</script>
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-slate-900 antialiased">
        <div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-3 min-[390px]:px-5 min-[430px]:px-6 sm:px-6 sm:py-6 md:px-6 md:py-6 lg:px-8 lg:py-8 xl:px-10 2xl:px-12">
            <div class="relative w-full max-w-[1800px] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/10 md:grid md:grid-cols-2 md:items-stretch lg:grid-cols-[44%_56%]">

                {{-- Login / register are the first authenticated surface, so the
                     theme choice is offered here rather than only inside the
                     app — otherwise a dark-mode user has to get through a
                     bright login page first. Absolutely positioned so it does
                     not disturb the two-column grid, and pinned to the visible
                     left column on desktop (the right one is a dark promo
                     panel where a light chip would disappear). --}}
                <div class="absolute right-3 top-3 z-10 md:right-auto md:left-3 lg:left-4">
                    <x-theme-toggle />
                </div>

                {{-- Left: Authentication --}}
                <div class="bg-white px-5 py-6 sm:px-10 sm:py-10 md:px-8 md:py-7 lg:px-10 lg:py-8 xl:px-14 xl:py-10">
                    <div class="mx-auto w-full max-w-sm md:max-w-none lg:max-w-sm">
                        <div class="mb-4 sm:mb-5 md:mb-5 lg:mb-4 flex justify-center md:justify-start">
                            <x-app-logo :dark="false" />
                        </div>

                        @if ($heading)
                            <h1 class="text-2xl font-semibold text-[#06142F] sm:text-3xl">{{ $heading }}</h1>
                        @endif
                        @if ($subtitle)
                            <p class="mt-2 text-sm text-slate-500">{{ $subtitle }}</p>
                        @endif

                        <div class="mt-4 sm:mt-5 md:mt-5 lg:mt-4">
                            {{ $slot }}
                        </div>
                    </div>
                </div>

                {{-- Right: Trading / Promotional panel. Stretches to the full
                     card height (grid items-stretch) so a longer form on the
                     left never leaves a white strip below it; content is
                     centred vertically. Hidden below md, where the form
                     stacks alone. --}}
                <div class="relative hidden overflow-hidden bg-[#020817] px-10 py-8 md:flex md:flex-col md:justify-center lg:px-14 lg:py-10 xl:py-12">
                    {{-- Decorative grid pattern --}}
                    <div
                        class="pointer-events-none absolute inset-0 opacity-[0.06]"
                        style="background-image: linear-gradient(#94a3b8 1px, transparent 1px), linear-gradient(90deg, #94a3b8 1px, transparent 1px); background-size: 32px 32px;"
                    ></div>

                    {{-- Decorative glow --}}
                    <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-amber-400/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 -left-16 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl"></div>

                    <div class="relative">
                        <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-400/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-amber-400">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                            Smart Trading
                        </span>

                        <h2 class="mt-6 text-4xl font-bold leading-tight text-white lg:text-[2.75rem]">
                            Trade Today<br>
                            For A Better<br>
                            <span class="text-amber-400">Tomorrow</span>
                        </h2>

                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-400">
                            Join thousands of traders worldwide who trust our platform for fast, secure, and reliable trading.
                        </p>

                        <ul class="mt-8 space-y-3">
                            <li class="flex items-center gap-3 text-sm text-slate-300">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-amber-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 15l4-4 3 3 5-6" />
                                    </svg>
                                </span>
                                Real-time Market Data
                            </li>
                            <li class="flex items-center gap-3 text-sm text-slate-300">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-amber-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M6 21V9m6 12V3m6 18v-7" />
                                    </svg>
                                </span>
                                Advanced Chart Tools
                            </li>
                            <li class="flex items-center gap-3 text-sm text-slate-300">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/5 text-amber-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3.11v5.16c0 4.6-2.98 8.9-7 9.98-4.02-1.08-7-5.38-7-9.98V6.11L12 3z" />
                                    </svg>
                                </span>
                                Secure &amp; Reliable
                            </li>
                        </ul>

                        {{-- Floating stat badge --}}
                        <div class="absolute -right-2 top-4 hidden rounded-lg border border-white/10 bg-[#0B1F41] px-3 py-2 shadow-lg lg:block" aria-hidden="true">
                            <p class="text-[10px] uppercase tracking-wide text-slate-500">Portfolio</p>
                            <p class="text-sm font-semibold text-emerald-400">+24.8%</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
        <style>
            /* Pastikan SweetAlert container berada di posisi fixed viewport center */
            .swal2-container {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                z-index: 9999 !important;
            }
            
            /* Pastikan popup berada di tengah */
            .swal2-popup {
                position: relative !important;
                transform: none !important;
            }
        </style>
        <script>
            (function () {
                if (window.__guestLoader) return;
                window.__guestLoader = true;

                var loading = false;

                function showLoader() {
                    if (loading) return;
                    if (typeof Swal === 'undefined') return;
                    loading = true;
                    Swal.fire({
                        title: 'Memuat...',
                        html: '<p style="margin-top:.25rem;color:#94a3b8;font-size:.8rem;">Mohon tunggu sebentar</p>',
                        width: 320,
                        backdrop: 'rgba(2, 6, 23, 0.75)',
                        showConfirmButton: false,
                        showCancelButton: false,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        heightAuto: false,
                        customClass: {
                            container: 'swal2-container',
                            popup: 'swal2-popup'
                        },
                        didOpen: function () {
                            Swal.showLoading();
                        }
                    });
                }

                document.addEventListener('submit', function (e) {
                    var form = e.target;
                    if (!form || form.tagName !== 'FORM') return;
                    if (form.hasAttribute('data-no-loader')) return;
                    if (form.hasAttribute('x-data')) return;
                    showLoader();
                }, true);

                document.addEventListener('click', function (e) {
                    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    if (e.defaultPrevented) return;

                    var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                    if (!link) return;

                    var href = link.getAttribute('href') || '';
                    if (!href || href.charAt(0) === '#' || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;
                    if (link.hasAttribute('download') || link.target === '_blank') return;
                    if (link.hasAttribute('data-no-loader')) return;
                    if (link.hasAttribute('@click') || link.hasAttribute('x-data') || link.hasAttribute('x-on:')) return;

                    try {
                        var url = new URL(link.href, window.location.origin);
                        if (url.origin !== window.location.origin) return;
                    } catch (err) {
                        return;
                    }

                    showLoader();
                }, true);
            })();
        </script>
    </body>
</html>
