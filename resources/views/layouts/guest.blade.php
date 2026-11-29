@props(['heading' => null, 'subtitle' => null, 'maxWidth' => '440px'])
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

        <title>{{ site_setting('app_name', config('app.name', 'Nexora')) }}</title>

        {{-- Inline and before first paint: sets data-theme on <html>. --}}
        @include('partials.theme-head')

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Guest pages need no realtime: stops Echo from opening a Reverb socket (see resources/js/echo.js). -->
        <script>window.__REALTIME_DISABLED__ = true;</script>
        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-white antialiased">
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-x-hidden bg-slate-950 px-5 py-10 sm:px-6">
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-blue-600/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-indigo-600/20 blur-3xl"></div>

            <div class="relative mb-6 flex max-w-full justify-center">
                <x-app-logo />
            </div>

            <div class="relative w-full rounded-2xl border border-slate-800 bg-slate-900 px-6 py-8 shadow-2xl shadow-black/40 sm:px-10 sm:py-10" style="max-width: {{ $maxWidth }}">
                @if ($heading)
                    <div class="text-center mb-7">
                        <h1 class="text-xl font-semibold text-white sm:text-2xl">{{ $heading }}</h1>
                        @if ($subtitle)
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-400">{{ $subtitle }}</p>
                        @endif
                    </div>
                @endif

                {{ $slot }}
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
