import Echo from "laravel-echo";

import Pusher from "pusher-js";
window.Pusher = Pusher;

// /admin/* pages authenticate private channels against the 'admin-session'
// cookie, not the regular one — same reason the market-quotes poll and
// every other admin AJAX call has an /admin-prefixed mirror route (see
// SwitchAdminSessionCookie, bootstrap/app.php).
const isAdminPage =
    window.location.pathname === "/admin" ||
    window.location.pathname.startsWith("/admin/");

// The public marketing pages (resources/views/landing.blade.php, pasar.blade.php,
// trading.blade.php, fitur.blade.php, cara-kerja.blade.php) load this same
// app.js bundle for Alpine.js alone — they have no chat widget, no
// notification bell, nothing that ever calls
// Echo.channel()/.private()/.listen() (their market data/charts come from
// TradingView's own widgets, not from broadcasting). Instantiating Echo
// there just opens a Reverb WebSocket with nothing subscribing to it, which
// is both wasted and (when the Reverb server isn't running locally)
// surfaces confusing "WebSocket connection to ws://localhost:8080/..
// failed" console errors on pages that never needed realtime in the first
// place. Every other page (guest auth pages, and the authenticated
// dashboard where chat actually uses Echo) keeps Echo as before.
//
// Keep this list in sync with routes/web.php's guest marketing routes —
// /fitur and /cara-kerja were added after this list and initially missed,
// which is exactly how this class of bug reappears; any new guest-only
// marketing page belongs here too.
//
// ADDITIONALLY: authenticated user pages that don't use Echo for realtime
// features (e.g., /fast-trading, /wallet, /market/*, /trades) also skip
// Echo initialization since they rely solely on REST polling for live data.
// Only pages that actually use Echo (chat-enabled pages via layouts/users.blade.php)
// need the WebSocket connection.
const guestMarketingPaths = [
    "/",
    "/pasar",
    "/trading",
    "/fitur",
    "/cara-kerja",
];
const isGuestMarketingPage = guestMarketingPaths.includes(
    window.location.pathname,
);

// Check if page is authenticated but doesn't use Echo features
// These pages use REST polling instead of WebSocket for live data
const noEchoPaths = [
    "/fast-trading",
    "/wallet",
    "/market",
    "/trades",
    "/deposits",
    "/withdrawals",
    "/settings",
    "/kyc",
];
const isNoEchoPage = noEchoPaths.some(
    (path) =>
        window.location.pathname === path ||
        window.location.pathname.startsWith(path + "/"),
);

// Guest auth layouts (layouts/guest, components/auth-split-layout: login,
// register, password reset, verification) set this before the bundle loads.
// Nothing there subscribes to a channel, so no socket is opened at all.
const realtimeDisabled = window.__REALTIME_DISABLED__ === true;

if (!realtimeDisabled && !isGuestMarketingPage && !isNoEchoPage) {
    window.Echo = new Echo({
        broadcaster: "reverb",
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? "https") === "https",
        enabledTransports: ["ws", "wss"],
        authEndpoint: isAdminPage
            ? "/admin/broadcasting/auth"
            : "/broadcasting/auth",
        auth: {
            headers: {
                "X-CSRF-TOKEN": document.querySelector(
                    'meta[name="csrf-token"]',
                )?.content,
            },
        },
    });
}
