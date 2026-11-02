{{--
    Theme bootstrap.

    This runs BEFORE first paint, in <head>, and is deliberately plain inline
    JS rather than part of the bundled app. A bundled script cannot help here:
    the bundle is deferred and loaded over the network, so the browser would
    paint the light theme first and then flip — the white flash this whole
    mechanism exists to prevent. Only ~10 lines of sync JS can run early
    enough.

    Precedence: explicit cookie/localStorage choice > OS preference > light.
    The cookie is checked first because the server also reads it and renders
    the correct background colour server-side, and the two have to agree or the
    first paint would still flash.
--}}
<script>
    (function () {
        var root = document.documentElement;
        var theme = null;

        try {
            var match = document.cookie.match(/(?:^|;\s*)theme=([^;]+)/);
            if (match) {
                theme = decodeURIComponent(match[1]);
            }

            if (theme !== 'dark' && theme !== 'light') {
                theme = null;
            }

            if (!theme) {
                var saved = window.localStorage.getItem('theme');
                if (saved === 'dark' || saved === 'light') {
                    theme = saved;
                }
            }
        } catch (e) {
            // Cookies and/or localStorage unavailable: fall back to the OS.
        }

        if (!theme) {
            theme =
                window.matchMedia &&
                window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? 'dark'
                    : 'light';
        }

        root.setAttribute('data-theme', theme);
        root.style.colorScheme = theme;

        // Keep following the OS while the user has not made an explicit
        // choice. Once they toggle, ThemeManager writes storage and this
        // listener stops mattering for them.
        if (window.matchMedia) {
            var query = window.matchMedia('(prefers-color-scheme: dark)');

            var onSystemChange = function (event) {
                var explicit = null;
                try {
                    explicit = window.localStorage.getItem('theme');
                } catch (e) {}

                if (explicit === 'dark' || explicit === 'light') return;

                var next = event.matches ? 'dark' : 'light';
                root.setAttribute('data-theme', next);
                root.style.colorScheme = next;

                document.dispatchEvent(
                    new CustomEvent('themechange', { detail: { theme: next } }),
                );
            };

            if (query.addEventListener) {
                query.addEventListener('change', onSystemChange);
            } else if (query.addListener) {
                // Safari < 14 only has the deprecated API.
                query.addListener(onSystemChange);
            }
        }
    })();
</script>