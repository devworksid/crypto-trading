import "./bootstrap";

import Alpine from "alpinejs";
import { createChart, CandlestickSeries, LineSeries } from "lightweight-charts";

// Imported after app.css on purpose: the theme sheet remaps compiled Tailwind
// utilities with !important, so it must be concatenated *after* the utility
// layer. A CSS @import inside app.css would be hoisted above @tailwind by
// PostCSS and lose that ordering.
import "../css/theme.css";

window.Alpine = Alpine;

// Expose createChart and LineSeries globally for use in blade templates
window.createChart = createChart;
window.LineSeries = LineSeries;

/**
 * Renders an OHLC candle array (as produced by MarketDataProvider::getCandles)
 * into a lightweight-charts candlestick chart. Returns { chart, series } —
 * callers use .chart.remove() to tear down, and .series with
 * window.updateLastCandle() to push live price ticks onto the last bar.
 */
/**
 * Reads the theme tokens off the document root.
 *
 * The chart cannot use CSS variables directly — lightweight-charts paints to
 * a canvas and needs concrete colour strings — so it samples the same custom
 * properties the rest of the UI uses. That keeps one source of truth: change
 * --tt-grid in theme.css and the chart follows, instead of a second palette
 * drifting in app.js.
 */
window.chartPalette = function () {
    const styles = getComputedStyle(document.documentElement);
    const token = (name, fallback) =>
        (styles.getPropertyValue(name) || "").trim() || fallback;

    return {
        text: token("--tt-text-subtle", "#64748b"),
        grid: token("--tt-divide", "#e2e8f0"),
        up: token("--tt-up", "#16a34a"),
        down: token("--tt-down", "#dc2626"),
    };
};

window.isDarkTheme = function () {
    return document.documentElement.getAttribute("data-theme") === "dark";
};

/**
 * Theme manager.
 *
 * Persistence is intentionally dual: a cookie for the server (so the very first
 * paint is already the right theme — no white flash before Alpine boots) and
 * localStorage as the fallback for when cookies are unavailable.
 *
 * Why a custom event rather than reading the attribute on a timer: listeners
 * need to know a change happened, not poll for it, and a single event lets the
 * canvas charts repaint exactly once per toggle.
 */
window.ThemeManager = (function () {
    const STORAGE_KEY = "theme";
    const COOKIE = "theme";
    const YEAR_SECONDS = 60 * 60 * 24 * 365;
    const listeners = new Set();

    function stored() {
        try {
            return window.localStorage.getItem(STORAGE_KEY);
        } catch {
            // Private mode / blocked storage. The cookie path still works.
            return null;
        }
    }

    function persist(theme) {
        try {
            window.localStorage.setItem(STORAGE_KEY, theme);
        } catch {
            /* non-fatal */
        }

        // Max-Age so it survives the browser restart; SameSite=Lax keeps it
        // off cross-site requests; Secure only when the page itself is HTTPS,
        // otherwise the cookie would be dropped on plain-http dev setups.
        const secure = window.location.protocol === "https:" ? "; Secure" : "";
        document.cookie =
            `${COOKIE}=${encodeURIComponent(theme)}; path=/; max-age=${YEAR_SECONDS}; SameSite=Lax${secure}`;
    }

    function notify(next) {
        listeners.forEach((fn) => {
            try {
                fn(next);
            } catch (e) {
                // One broken listener must not stop the rest from repainting.
                console.error("Theme listener failed", e);
            }
        });
    }

    // True while apply() is dispatching, so the document-level listener below
    // does not run the same callbacks a second time.
    let applying = false;

    function apply(theme, { save = true } = {}) {
        const next = theme === "dark" ? "dark" : "light";

        document.documentElement.setAttribute("data-theme", next);

        if (save) persist(next);

        notify(next);

        applying = true;

        try {
            document.dispatchEvent(
                new CustomEvent("themechange", { detail: { theme: next } }),
            );
        } finally {
            applying = false;
        }

        return next;
    }

    /*
     * The pre-paint script in <head> also listens to the OS preference and
     * dispatches `themechange` when it flips the theme itself. That path never
     * goes through apply(), so without this listener the canvas charts would
     * keep their old palette after an OS-level switch — subscribers here only
     * ever hear from apply().
     */
    document.addEventListener("themechange", (event) => {
        if (applying) return;

        const next =
            event.detail && event.detail.theme === "dark" ? "dark" : "light";

        // Only react if the DOM actually moved; a stray manual dispatch should
        // not repaint charts needlessly.
        if (document.documentElement.getAttribute("data-theme") !== next) return;

        notify(next);
    });

    function current() {
        return document.documentElement.getAttribute("data-theme") || "light";
    }

    function toggle() {
        return apply(current() === "dark" ? "light" : "dark");
    }

    function onChange(fn) {
        listeners.add(fn);

        return () => listeners.delete(fn);
    }

    return { apply, toggle, current, onChange, stored, persist, STORAGE_KEY };
})();

window.watchTheme = function (fn) {
    return window.ThemeManager.onChange(fn);
};

window.renderCandleChart = function (container, candles, theme = "light") {
    const palette = window.chartPalette();

    const chart = createChart(container, {
        autoSize: true,
        layout: {
            background: { color: "transparent" },
            // Crosshair and axis labels are canvas-drawn, so they have to be
            // repainted when the theme changes; see window.watchTheme below.
            textColor: palette.text,
        },
        grid: {
            vertLines: { color: palette.grid },
            horzLines: { color: palette.grid },
        },
        crosshair: {
            vertLine: { color: palette.grid, labelBackgroundColor: palette.text },
            horzLine: { color: palette.grid, labelBackgroundColor: palette.text },
        },
        rightPriceScale: {
            borderColor: palette.grid,
        },
        timeScale: {
            timeVisible: true,
            secondsVisible: false,
            borderColor: palette.grid,
        },
    });

    const series = chart.addSeries(CandlestickSeries, {
        upColor: palette.up,
        downColor: palette.down,
        borderVisible: false,
        wickUpColor: palette.up,
        wickDownColor: palette.down,
    });

    series.setData(
        candles.map((c) => ({
            time: c.time,
            open: c.open,
            high: c.high,
            low: c.low,
            close: c.close,
        })),
    );

    chart.timeScale().fitContent();

    // Repaint on theme change. Without this the chart keeps light-mode axis
    // labels on a dark page — grey-on-near-black, effectively unreadable.
    window.watchTheme(() => {
        if (! chart.isDisposed?.()) {
            const next = window.chartPalette();

            chart.applyOptions({
                layout: { textColor: next.text },
                grid: {
                    vertLines: { color: next.grid },
                    horzLines: { color: next.grid },
                },
                crosshair: {
                    vertLine: { color: next.grid, labelBackgroundColor: next.text },
                    horzLine: { color: next.grid, labelBackgroundColor: next.text },
                },
                rightPriceScale: { borderColor: next.grid },
                timeScale: { borderColor: next.grid },
            });

            series.applyOptions({
                upColor: next.up,
                downColor: next.down,
                wickUpColor: next.up,
                wickDownColor: next.down,
            });
        }
    });

    return { chart, series };
};

/**
 * Nudges the last bar of a lightweight-charts candlestick series to reflect
 * a fresh live price tick, extending its high/low as needed. `lastCandle`
 * is the plain candle object (time/open/high/low/close) this update is
 * based on — callers keep track of it themselves since the chart library
 * doesn't expose a "get last bar" accessor.
 */
window.updateLastCandle = function (series, lastCandle, price) {
    const updated = {
        time: lastCandle.time,
        open: lastCandle.open,
        close: price,
        high: Math.max(lastCandle.high, price),
        low: Math.min(lastCandle.low, price),
    };

    series.update(updated);

    return updated;
};

/**
 * Polls a JSON endpoint on an interval, calling onData with the parsed
 * response each time. Fires immediately, then every intervalMs. Returns the
 * interval id (rarely needed — these are full-page views, not an SPA).
 */
window.startPolling = function (url, onData, intervalMs = 1000) {
    let intervalId;
    // Guards against overlapping requests when a response is slow enough
    // that the next tick fires before the current one has landed — without
    // this, a slow network would queue up ever more concurrent requests for
    // the same resource instead of just skipping a beat and catching up next
    // tick. Not a substitute for a sane intervalMs though: these hit a
    // single-threaded dev server, where a slow poll stalls every other
    // request in the app, so callers pass the server-side cache TTL rather
    // than an arbitrary fast number.
    let inFlight = false;

    // A 401 means the session died (expired, logged out in another tab,
    // etc.) — previously this was swallowed silently forever, so prices
    // just froze with no indication why. Reloading forces the auth
    // middleware to redirect to /login, surfacing the real problem instead.
    const tick = () => {
        if (inFlight) return;
        inFlight = true;

        fetch(url, { headers: { Accept: "application/json" } })
            .then((r) => {
                if (r.status === 401) {
                    clearInterval(intervalId);
                    window.location.reload();
                    return null;
                }

                return r.ok ? r.json() : null;
            })
            .then((data) => data && onData(data))
            .catch(() => {})
            .finally(() => {
                inFlight = false;
            });
    };

    tick();

    intervalId = setInterval(tick, intervalMs);

    return intervalId;
};

/**
 * Opens a direct browser-to-Binance WebSocket (public combined trade
 * stream, no key needed) for `symbols` (e.g. ['BTC', 'ETH']), calling
 * onPrice(symbol, price) on every executed trade — Binance pushes these as
 * they happen, often several times per second for liquid pairs, which is
 * what actually delivers sub-second price movement (a 1s REST poll can't,
 * since the server-side cache backing it only refreshes once a second).
 *
 * This is a pure add-on: callers must keep their existing
 * window.startPolling(...) call running regardless, since (a) it's the
 * only source for symbols not in `symbols` here (e.g. XAU, which Binance
 * doesn't list), and (b) some users' ISPs block api/stream.binance.com
 * outright (notably Indonesian ISPs, via Kominfo's Trust+ Positif DNS
 * filter) — this function fails silently in that case (repeated onclose
 * with no successful onopen) and REST polling is what keeps the page
 * working for them. Reconnects with capped backoff on an unexpected drop;
 * gives up permanently after 5 failed attempts in a row rather than
 * retrying forever.
 *
 * Every page built on layouts.users/admin already renders the market
 * ticker, which calls this for the full `binance_pairs` list — a market/
 * fast-trading page then calls it again for its own (overlapping) symbols.
 * Two independent sockets on the same page double every connection and
 * every reconnect-storm error in the console, so subscriptions share one
 * physical connection: a call either joins the existing socket (if it
 * already covers the requested symbols) or reopens it once for the union.
 */
let liveTradesSocket = null;
let liveTradesSymbols = [];
let liveTradesListeners = new Set();
let liveTradesAttempts = 0;
let liveTradesReconnectTimer = null;
let liveTradesStopped = false;

function connectLiveTrades(symbols) {
    if (liveTradesReconnectTimer) clearTimeout(liveTradesReconnectTimer);
    if (liveTradesSocket) {
        liveTradesSocket.onopen =
            liveTradesSocket.onmessage =
            liveTradesSocket.onerror =
            liveTradesSocket.onclose =
                null;
        liveTradesSocket.close();
    }

    liveTradesSymbols = symbols;
    liveTradesStopped = false;

    const streams = symbols
        .map((s) => s.toLowerCase() + "usdt@trade")
        .join("/");
    const ws = new WebSocket(
        `wss://stream.binance.com:9443/stream?streams=${streams}`,
    );
    liveTradesSocket = ws;

    const connectTimer = setTimeout(() => {
        if (ws.readyState !== WebSocket.OPEN) ws.close();
    }, 4000);

    ws.onopen = () => {
        clearTimeout(connectTimer);
        liveTradesAttempts = 0;
    };

    ws.onmessage = (event) => {
        try {
            const payload = JSON.parse(event.data);
            const tick = payload && payload.data;

            if (tick && tick.e === "trade" && tick.s && tick.p) {
                const symbol = tick.s.replace(/USDT$/, "");
                const price = parseFloat(tick.p);
                liveTradesListeners.forEach((onPrice) =>
                    onPrice(symbol, price),
                );
            }
        } catch (e) {
            // Malformed frame — ignore, next tick will still arrive.
        }
    };

    ws.onerror = () => ws.close();

    ws.onclose = () => {
        clearTimeout(connectTimer);
        if (liveTradesSocket !== ws) return; // superseded by a newer connection already

        liveTradesSocket = null;
        liveTradesAttempts += 1;

        if (!liveTradesStopped && liveTradesAttempts <= 5) {
            liveTradesReconnectTimer = setTimeout(
                () => connectLiveTrades(liveTradesSymbols),
                Math.min(1000 * liveTradesAttempts, 10000),
            );
        }
    };
}

/**
 * Mirrors config('services.binance.enabled') (see config/services.php),
 * exposed via a <meta name="binance-enabled"> tag on layouts.users/admin.
 * That flag already tells the backend's FailoverMarketDataProvider to skip
 * Binance entirely on networks where it's confirmed blocked (e.g. Kominfo's
 * DNS filter for Indonesian ISPs) — the browser can't reach it either in
 * that case, so honor the same flag here instead of opening a connection
 * that's guaranteed to fail and spam the console on every page load.
 */
function binanceEnabled() {
    const meta = document.querySelector('meta[name="binance-enabled"]');
    return meta ? meta.content !== "0" : true;
}

window.startLiveTrades = function (symbols, onPrice) {
    if (
        !symbols ||
        symbols.length === 0 ||
        !("WebSocket" in window) ||
        !binanceEnabled()
    ) {
        return () => {};
    }

    liveTradesListeners.add(onPrice);

    const alreadyCovered = symbols.every((s) => liveTradesSymbols.includes(s));

    if (!liveTradesSocket || !alreadyCovered) {
        liveTradesAttempts = 0;
        connectLiveTrades(
            Array.from(new Set([...liveTradesSymbols, ...symbols])),
        );
    }

    return () => {
        liveTradesListeners.delete(onPrice);

        if (liveTradesListeners.size === 0) {
            liveTradesStopped = true;
            if (liveTradesReconnectTimer)
                clearTimeout(liveTradesReconnectTimer);
            if (liveTradesSocket) {
                liveTradesSocket.onopen =
                    liveTradesSocket.onmessage =
                    liveTradesSocket.onerror =
                    liveTradesSocket.onclose =
                        null;
                liveTradesSocket.close();
                liveTradesSocket = null;
            }
            liveTradesSymbols = [];
        }
    };
};

/**
 * Opens a direct browser-to-Indodax WebSocket (the same public market-data
 * feed the server-side IndodaxMarketDataProvider reads over REST) and calls
 * onPrice(symbol, price) on every `chart:tick-*` frame Indodax pushes.
 *
 * Why this exists even though REST polling already works: a REST tick costs a
 * round trip plus the server's cache TTL, so a real trade can be up to a
 * second old by the time the browser sees it. The WebSocket pushes the moment
 * a trade prints, which is what makes Fast Trading's up/down call timely. Note
 * this lowers *latency*, not the *tick rate* — BTC/IDR genuinely only prints a
 * trade roughly every few seconds, so no amount of plumbing makes it move
 * 10x/second; see the interpolation note in startIndodaxLiveTicks' callers.
 *
 * Protocol gotchas, both verified against the live server:
 *   - Auth is a bare `{"params":{"token":...},"id":N}` frame. This looks like
 *     Centrifuge but is NOT — sending Centrifuge's `{"connect":{...}}`
 *     wrapper gets `{"reason":"bad request"}` and the socket dies.
 *   - Subscriptions use `{"method":1,"params":{"channel":...},"id":N}`, and
 *     pushed rows arrive at `result.data.data`. A `chart:tick-<pair>` row is
 *     `[epoch, seq, price, volume]`.
 *   - Channel names carry NO separator: the pair is concatenated, so the
 *     config key `btc_idr` must be subscribed as `chart:tick-btcidr`, not
 *     `chart:tick-btc_idr`. The wrong spelling subscribes successfully and
 *     then never delivers a single frame, which is silent and easy to miss.
 *   - The server sends RFC 6455 ping frames; browsers auto-reply pong, so no
 *     keepalive code is needed here.
 *
 * Prices arrive in IDR. The app quotes everything in USDT, so the IDR leg is
 * divided by a live usdt_idr tick from the same socket — reproducing exactly
 * what IndodaxMarketDataProvider::buildQuoteFromTicker() does server-side, so
 * both paths agree on the number.
 *
 * Purely additive: REST polling keeps running, so if ws3 is blocked the page
 * degrades to the old behaviour instead of going blank.
 */
let indodaxSocket = null;
let indodaxChannels = [];
let indodaxListeners = new Set();
let indodaxAttempts = 0;
let indodaxReconnectTimer = null;
let indodaxStopped = false;
let indodaxNextId = 100;
let indodaxAuthed = false;
let indodaxIdrPrices = {};
let indodaxUsdtIdrRate = null;

function indodaxWsEnabled() {
    const meta = document.querySelector('meta[name="indodax-ws-enabled"]');
    return meta ? meta.content !== "0" : true;
}

function indodaxChannelPair(channel) {
    return String(channel || "").replace(/^chart:tick-/, "").replace(/_/g, "");
}

function connectIndodaxSocket(channels, config) {
    if (indodaxReconnectTimer) clearTimeout(indodaxReconnectTimer);

    if (indodaxSocket) {
        indodaxSocket.onopen =
            indodaxSocket.onmessage =
            indodaxSocket.onerror =
            indodaxSocket.onclose =
                null;
        indodaxSocket.close();
    }

    indodaxChannels = channels;
    indodaxAuthed = false;
    indodaxIdrPrices = {};
    indodaxUsdtIdrRate = null;
    indodaxStopped = false;

    let ws;

    try {
        ws = new WebSocket(config.url);
    } catch (e) {
        // Malformed URL / blocked by policy — fall through to the retry path.
        indodaxAttempts += 1;
        if (!indodaxStopped && indodaxAttempts <= 5) {
            indodaxReconnectTimer = setTimeout(
                () => connectIndodaxSocket(indodaxChannels, config),
                Math.min(1000 * indodaxAttempts, 10000),
            );
        }
        return;
    }

    indodaxSocket = ws;

    const connectTimer = setTimeout(() => {
        if (ws.readyState !== WebSocket.OPEN) ws.close();
    }, 5000);

    ws.onopen = () => {
        clearTimeout(connectTimer);
        indodaxNextId = 100;
        ws.send(
            JSON.stringify({
                params: { token: config.token },
                id: indodaxNextId++,
            }),
        );
    };

    ws.onmessage = (event) => {
        let payload;

        try {
            payload = JSON.parse(event.data);
        } catch (e) {
            return;
        }

        if (!payload) return;

        // Auth acknowledgement carries no channel; everything after it does.
        if (!indodaxAuthed) {
            if (payload.id !== undefined && payload.result) {
                indodaxAuthed = true;
                indodaxAttempts = 0;
                channels.forEach((channel) =>
                    ws.send(
                        JSON.stringify({
                            method: 1,
                            params: { channel },
                            id: indodaxNextId++,
                        }),
                    ),
                );
            }
            return;
        }

        const result = payload.result;

        if (!result || !result.channel) return;

        const pair = indodaxChannelPair(result.channel);
        const rows = (result.data && result.data.data) || [];

        if (!Array.isArray(rows)) return;

        rows.forEach((row) => {
            if (!Array.isArray(row)) return;

            // chart:tick-<pair> -> [epoch, seq, price, volume]
            const price = parseFloat(row[2]);

            if (!isFinite(price) || price <= 0) return;

            if (pair === indodaxChannelPair(config.usdtChannel)) {
                indodaxUsdtIdrRate = price;
            } else {
                indodaxIdrPrices[pair] = price;
            }
        });

        // Recompute every symbol whose leg or the usdt_idr rate just moved.
        Object.keys(indodaxIdrPrices).forEach((pairKey) => {
            const symbol = indodaxSymbolsByPair[pairKey];

            if (!symbol || !indodaxUsdtIdrRate) return;

            const usdt = indodaxIdrPrices[pairKey] / indodaxUsdtIdrRate;

            if (!isFinite(usdt) || usdt <= 0) return;

            indodaxListeners.forEach((onPrice) => onPrice(symbol, usdt));
        });
    };

    ws.onerror = () => ws.close();

    ws.onclose = () => {
        clearTimeout(connectTimer);
        if (indodaxSocket !== ws) return; // superseded by a newer connection

        indodaxSocket = null;
        indodaxAuthed = false;
        indodaxAttempts += 1;

        if (!indodaxStopped && indodaxAttempts <= 5) {
            indodaxReconnectTimer = setTimeout(
                () => connectIndodaxSocket(indodaxChannels, config),
                Math.min(1000 * indodaxAttempts, 10000),
            );
        }
    };
}

/**
 * pairMap maps app symbol -> Indodax pair key, e.g. { BTC: 'btc_idr' } (the
 * same mapping config('market.indodax_cross_pairs') holds). Kept module-level
 * so the message handler can invert it without re-deriving per frame.
 */
let indodaxSymbolsByPair = {};

window.startIndodaxLiveTicks = function (pairMap, usdtPair, config, onPrice) {
    if (
        !pairMap ||
        Object.keys(pairMap).length === 0 ||
        !("WebSocket" in window) ||
        !indodaxWsEnabled()
    ) {
        return () => {};
    }

    indodaxListeners.add(onPrice);
    indodaxSymbolsByPair = {};
    Object.keys(pairMap).forEach((symbol) => {
        indodaxSymbolsByPair[indodaxChannelPair(pairMap[symbol])] = symbol;
    });

    // No separator in the channel name — see the protocol note above.
    const channels = [
        ...Object.values(pairMap).map((p) => `chart:tick-${indodaxChannelPair(p)}`),
        `chart:tick-${indodaxChannelPair(usdtPair)}`,
    ];

    const alreadyCovered = channels.every((c) => indodaxChannels.includes(c));

    if (!indodaxSocket || !alreadyCovered) {
        indodaxAttempts = 0;
        connectIndodaxSocket(Array.from(new Set(channels)), config);
    }

    return () => {
        indodaxListeners.delete(onPrice);

        if (indodaxListeners.size === 0) {
            indodaxStopped = true;
            if (indodaxReconnectTimer)
                clearTimeout(indodaxReconnectTimer);
            if (indodaxSocket) {
                indodaxSocket.onopen =
                indodaxSocket.onmessage =
                indodaxSocket.onerror =
                indodaxSocket.onclose =
                    null;
                indodaxSocket.close();
                indodaxSocket = null;
            }
            indodaxChannels = [];
            indodaxSymbolsByPair = {};
        }
    };
};

/**
 * Alpine component for whole-number amount inputs (IDR, USDT top-ups, admin
 * balance adjustments, etc). Shows "1.000.000" (Indonesian thousand
 * separators) as the user types, while `raw` stays the plain digit string
 * that actually gets submitted via a hidden input bound to it.
 *
 * Usage: x-data="thousandsInput('1000000')" on a wrapper, x-model.fill on
 * the display <input>, and a hidden <input :value="raw"> for the real value.
 */
window.thousandsInput = function (initialRaw = "") {
    const digitsOf = (value) => String(value ?? "").replace(/[^\d]/g, "");
    const initialDigits = digitsOf(initialRaw);

    return {
        raw: initialDigits,
        display: initialDigits
            ? Number(initialDigits).toLocaleString("id-ID")
            : "",

        onInput(event) {
            const digits = digitsOf(event.target.value);
            this.raw = digits;
            this.display = digits ? Number(digits).toLocaleString("id-ID") : "";
            event.target.value = this.display;
        },
    };
};

/**
 * Alpine component for the "Konversi Aset" crypto→IDR converter on /pasar
 * (resources/views/pasar.blade.php). `assets` is the small BTC/ETH/SOL quote
 * snapshot the page fetched server-side from the real MarketDataProvider —
 * this component only does the amount × price arithmetic and formatting, it
 * never invents a price of its own. No client-side polling: the rate here
 * stays what /pasar rendered until the guest reloads, the same freshness
 * model /trading already uses for its guest-facing quotes.
 */
window.assetConverter = function (assets, rateIdr) {
    return {
        assets,
        rateIdr,
        symbol: assets.length ? assets[0].symbol : "",
        amount: "1",

        get selected() {
            return (
                this.assets.find((asset) => asset.symbol === this.symbol) ||
                null
            );
        },

        get amountNumber() {
            const value = parseFloat(String(this.amount).replace(",", "."));
            return Number.isFinite(value) && value >= 0 ? value : 0;
        },

        get priceIdr() {
            return this.selected ? this.selected.price * this.rateIdr : 0;
        },

        get estimatedIdr() {
            return this.amountNumber * this.priceIdr;
        },

        // Keeps the amount field to a single decimal separator (comma or
        // dot) and digits only, without fighting the caret position the way
        // a full re-render (like thousandsInput above) would for a value
        // that's meant to be typed as a plain decimal (e.g. 0.005 BTC).
        sanitizeAmount(event) {
            let value = event.target.value.replace(/[^0-9.,]/g, "");
            const firstSeparator = value.search(/[.,]/);

            if (firstSeparator !== -1) {
                value =
                    value.slice(0, firstSeparator + 1) +
                    value.slice(firstSeparator + 1).replace(/[.,]/g, "");
            }

            this.amount = value;
            event.target.value = value;
        },

        formatIdr(value) {
            if (!Number.isFinite(value)) return "Rp 0";
            return "Rp " + Math.round(value).toLocaleString("id-ID");
        },

        formatChange(change) {
            return (change >= 0 ? "+" : "") + change.toFixed(2) + "%";
        },
    };
};

/**
 * Shared helpers for the customer-service chat's attachment features
 * (images/video/documents, voice notes, camera capture, location) — used
 * by both the user-side widget (chat-widget.blade.php) and the admin
 * thread view (admin/chat/show.blade.php) so the mic-recording and
 * geolocation logic exists in exactly one place.
 */
/**
 * WAV (16-bit PCM) encoder from a Float32AudioChannelData. PCM WAV is the one
 * format every browser/OS can play natively, so converting voice notes to WAV
 * in the browser before upload removes the whole class of
 * "recorder produced a codec the receiver's player refused to play" problems.
 */
function encodePcmWav(samples, sampleRate) {
    const bytesPerSample = 2;
    const channelCount = 1;
    const blockAlign = channelCount * bytesPerSample;
    const dataBytes = samples.length * blockAlign;
    const buffer = new ArrayBuffer(44 + dataBytes);
    const view = new DataView(buffer);

    const writeString = (offset, text) => {
        for (let i = 0; i < text.length; i++) {
            view.setUint8(offset + i, text.charCodeAt(i));
        }
    };

    writeString(0, "RIFF");
    view.setUint32(4, 36 + dataBytes, true);
    writeString(8, "WAVE");
    writeString(12, "fmt ");
    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true);
    view.setUint16(22, channelCount, true);
    view.setUint32(24, sampleRate, true);
    view.setUint32(28, sampleRate * blockAlign, true);
    view.setUint16(32, blockAlign, true);
    view.setUint16(34, 16, true);
    writeString(36, "data");
    view.setUint32(40, dataBytes, true);

    for (let i = 0; i < samples.length; i++) {
        const v = Math.max(-1, Math.min(1, samples[i]));
        view.setInt16(44 + i * blockAlign, v < 0 ? v * 0x8000 : v * 0x7fff, true);
    }

    return new Blob([buffer], { type: "audio/wav" });
}

/**
 * Decodes a recorded blob (WebM/Opus on Chrome/Firefox, M4A/AAC on Safari)
 * via WebAudio and re-encodes it as mono / 22050 Hz / 16-bit WAV.
 */
async function transcodeToWav(blob) {
    const arrayBuffer = await blob.arrayBuffer();
    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
    const context = new AudioContextClass();

    try {
        const source = await context.decodeAudioData(arrayBuffer);

        const targetRate = 22050;
        const length = Math.max(1, Math.round(source.duration * targetRate));
        const mono = context.createBuffer(1, length, targetRate);
        const out = mono.getChannelData(0);

        const channels = [];
        for (let c = 0; c < source.numberOfChannels; c++) {
            channels.push(source.getChannelData(c));
        }

        for (let i = 0; i < length; i++) {
            const pos = (i / targetRate) * source.sampleRate;
            const i0 = Math.floor(pos);
            const i1 = Math.min(i0 + 1, source.length - 1);
            const frac = pos - i0;
            let sample = 0;
            for (let c = 0; c < channels.length; c++) {
                sample += channels[c][i0] * (1 - frac) + channels[c][i1] * frac;
            }
            out[i] = sample / channels.length;
        }

        return encodePcmWav(out, targetRate);
    } finally {
        context.close();
    }
}

window.ChatMedia = {
    /**
     * Human-readable file size ("1.2 MB") for attachment bubbles/previews.
     */
    formatBytes(bytes) {
        if (!bytes && bytes !== 0) return "";
        if (bytes < 1024) return `${bytes} B`;
        const units = ["KB", "MB", "GB"];
        let value = bytes / 1024;
        let unitIndex = 0;
        while (value >= 1024 && unitIndex < units.length - 1) {
            value /= 1024;
            unitIndex += 1;
        }
        return `${value.toFixed(value < 10 ? 1 : 0)} ${units[unitIndex]}`;
    },

    /**
     * Opens the device's real camera (webcam on desktop, front/back camera
     * on phones) via getUserMedia so the chat can capture a photo in-app —
     * unlike `<input capture>`, which has inconsistent behavior (opens a
     * file picker on desktop and only a native camera on some mobile
     * browsers). Returns a controller `{ stream, stop }`; the caller plays
     * the stream into a <video> and stops it when done so the camera LED
     * doesn't stay on. `audio: true` also grabs the mic (used by the
     * in-app video recorder, which saves sound with the picture).
     */
    async startCameraCapture({
        facingMode = "environment",
        width = 1280,
        height = 720,
        audio = false,
    } = {}) {
        const stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: facingMode },
                width: { ideal: width },
                height: { ideal: height },
            },
            audio,
        });
        return {
            stream,
            stop() {
                stream.getTracks().forEach((track) => track.stop());
            },
        };
    },

    /**
     * Wraps navigator.geolocation in a Promise resolving to
     * { latitude, longitude }, or rejecting with a human-readable reason —
     * callers show that reason directly rather than a raw GeolocationPositionError.
     */
    getLocation() {
        return new Promise((resolve, reject) => {
            if (!("geolocation" in navigator)) {
                reject(
                    new Error("Perangkat ini tidak mendukung fitur lokasi."),
                );
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) =>
                    resolve({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                    }),
                (error) => {
                    const messages = {
                        1: "Izin lokasi ditolak. Aktifkan izin lokasi di browser Anda.",
                        2: "Lokasi tidak dapat dideteksi saat ini.",
                        3: "Waktu pencarian lokasi habis, coba lagi.",
                    };
                    reject(
                        new Error(
                            messages[error.code] || "Gagal mengambil lokasi.",
                        ),
                    );
                },
                { enableHighAccuracy: true, timeout: 10000 },
            );
        });
    },

    /**
     * Converts a recorded voice-note blob to WAV so the receiver's player
     * can always decode it (see transcodeToWav). Falls back to the original
     * blob on any decode hiccup so a recording is never lost.
     */
    async blobToWav(blob) {
        try {
            return await transcodeToWav(blob);
        } catch (error) {
            console.warn("Voice note WAV conversion failed, sending original:", error);
            return blob;
        }
    },

    /**
     * Thin wrapper around MediaRecorder for WhatsApp-style voice notes.
     * Returns a controller object: call .stop() to finish and get back a
     * Blob, or .cancel() to discard. Rejects the initial promise if mic
     * access is denied/unavailable so callers can show a clear error
     * instead of a silently-broken record button.
     */
    async startVoiceRecording() {
        const stream = await navigator.mediaDevices.getUserMedia({
            audio: true,
        });
        const mimeType = MediaRecorder.isTypeSupported("audio/webm")
            ? "audio/webm"
            : "";
        const recorder = mimeType
            ? new MediaRecorder(stream, { mimeType })
            : new MediaRecorder(stream);
        const chunks = [];

        recorder.addEventListener("dataavailable", (e) => {
            if (e.data.size > 0) chunks.push(e.data);
        });

        const stopTracks = () =>
            stream.getTracks().forEach((track) => track.stop());

        recorder.start();

        return {
            stop() {
                return new Promise((resolve) => {
                    recorder.addEventListener(
                        "stop",
                        async () => {
                            stopTracks();
                            const blob = new Blob(chunks, {
                                type: recorder.mimeType || "audio/webm",
                            });
                            resolve(await ChatMedia.blobToWav(blob));
                        },
                        { once: true },
                    );
                    recorder.stop();
                });
            },
            cancel() {
                recorder.addEventListener("stop", stopTracks, { once: true });
                recorder.stop();
            },
        };
    },
};

/**
 * Watches `container` for a TradingView-embedded <iframe> to appear and
 * load — TradingView's embed snippets (both the auto-init ones used on
 * page load and a freshly `document.createElement('script')`'d one, e.g.
 * marketChartsPanel()'s main-chart switch below) give no public "ready"
 * callback, so the iframe's own `load` event is the closest real
 * readiness signal available.
 *
 * Settles at most once via `onReady` or `onError`:
 *   - onReady: an iframe appears (or already exists) and fires `load`.
 *   - onError: nothing appears within `timeoutMs` (default 15s) — covers
 *     silent failures a script `error` event can't catch (e.g. an
 *     ad/tracker blocker that no-ops the script instead of erroring it),
 *     so a caller's loading state never gets stuck forever.
 *   - a caller can also force onError itself (e.g. on the widget's own
 *     <script> tag firing a real network `error`) via the returned
 *     `triggerError()`.
 *
 * Returns `{ stop, triggerError }` — `stop()` cancels watching without
 * firing either callback (used when a fresh widget replaces this
 * container before the old watch has settled, so the outgoing watch
 * can't fire a stale callback against the new content).
 */
window.watchTradingViewWidget = function (
    container,
    { onReady, onError, timeoutMs = 15000 } = {},
) {
    let settled = false;
    let observer = null;

    const timeoutId = setTimeout(() => settle(onError), timeoutMs);

    function settle(callback) {
        if (settled) return;
        settled = true;
        clearTimeout(timeoutId);
        if (observer) observer.disconnect();
        if (callback) callback();
    }

    // An iframe already present the moment we attach (fast/cached script
    // beat our caller) means TradingView has already done its main work —
    // its own `load` event may well have already fired before we could
    // listen for it, so treat presence itself as the readiness signal
    // rather than risk waiting forever.
    const existingIframe = container.querySelector("iframe");
    if (existingIframe) {
        settle(onReady);
    } else {
        observer = new MutationObserver(() => {
            const iframe = container.querySelector("iframe");
            if (iframe)
                iframe.addEventListener("load", () => settle(onReady), {
                    once: true,
                });
        });
        observer.observe(container, { childList: true, subtree: true });
    }

    return {
        stop: () => settle(null),
        triggerError: () => settle(onError),
    };
};

/**
 * Skeleton loading overlay for TradingView chart widgets on the guest pages
 * (landing, /pasar, /trading, /fitur). Opt-in via the `js-chart-skeleton`
 * class already added to each chart-shaped widget's
 * `.tradingview-widget-container` wrapper (advanced chart, market overview,
 * symbol overview, mini symbol overview) — the widget's own TradingView
 * JSON config/script is never touched, this only observes the container
 * from the outside via watchTradingViewWidget() above.
 */
(function () {
    const SKELETON_HTML = `
        <div class="chart-skeleton" data-chart-skeleton>
            <div class="flex items-center justify-between">
                <div class="chart-skeleton__bar" style="width:35%;max-width:110px;height:13px;"></div>
                <div class="chart-skeleton__bar" style="width:18%;max-width:60px;height:13px;"></div>
            </div>
            <div class="chart-skeleton__bar" style="width:45%;max-width:150px;height:22px;"></div>
            <div class="chart-skeleton__chart-area">
                <svg viewBox="0 0 300 100" preserveAspectRatio="none" class="chart-skeleton__line">
                    <polyline points="0,70 30,55 60,62 90,35 120,46 150,20 180,40 210,26 240,44 270,16 300,30" />
                </svg>
            </div>
            <div class="flex items-center gap-3">
                <div class="chart-skeleton__bar" style="width:15%;max-width:44px;height:9px;"></div>
                <div class="chart-skeleton__bar" style="width:15%;max-width:44px;height:9px;"></div>
                <div class="chart-skeleton__bar" style="width:15%;max-width:44px;height:9px;"></div>
            </div>
        </div>
        <div class="chart-skeleton__error" data-chart-skeleton-error>
            <p class="chart-skeleton__error-text">Data chart gagal dimuat.</p>
            <button type="button" class="chart-skeleton__retry" data-chart-skeleton-retry>Coba Lagi</button>
        </div>
    `;

    function attachChartSkeleton(container) {
        if (container.dataset.chartSkeletonInit) return;
        container.dataset.chartSkeletonInit = "1";

        container.insertAdjacentHTML("beforeend", SKELETON_HTML);

        const skeleton = container.querySelector("[data-chart-skeleton]");
        const errorBox = container.querySelector("[data-chart-skeleton-error]");
        const retryBtn = container.querySelector("[data-chart-skeleton-retry]");

        retryBtn.addEventListener("click", () => window.location.reload());

        const watcher = window.watchTradingViewWidget(container, {
            onReady: () => skeleton.classList.add("is-hidden"),
            onError: () => {
                skeleton.classList.add("is-hidden");
                errorBox.classList.add("is-visible");
            },
        });

        const scriptEl = container.querySelector(
            'script[src*="tradingview.com"]',
        );
        if (scriptEl) {
            scriptEl.addEventListener("error", () => watcher.triggerError(), {
                once: true,
            });
        }
    }

    function initChartSkeletons() {
        document
            .querySelectorAll(".js-chart-skeleton")
            .forEach(attachChartSkeleton);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initChartSkeletons);
    } else {
        initChartSkeletons();
    }
})();

/**
 * Alpine component for /trading's "Market Charts" panel
 * (resources/views/trading.blade.php) — one large main chart (default the
 * first asset, BTC/USDT) with the other assets as compact mini cards
 * clickable to swap into the main slot.
 *
 * `assets` is the same $marketAssets quote data the page already fetches
 * server-side (App\Contracts\MarketDataProvider) — no new API calls here,
 * this only re-renders the existing TradingView Advanced Chart embed for
 * whichever symbol is now active.
 *
 * Switching the main chart recreates its <script> tag (TradingView's
 * embed widgets have no public JS API to change symbol in place) via
 * `document.createElement('script')` + appendChild — the standard way to
 * make a browser actually execute a dynamically-inserted script, unlike
 * assigning innerHTML. The mini cards themselves are never touched by
 * this — they're plain server-rendered widgets, always mounted, just
 * shown/hidden by the page's `x-show="activeIndex !== $i"` bindings.
 */
window.marketChartsPanel = function (assets) {
    return {
        assets,
        activeIndex: 0,
        mainLoading: true,
        mainError: false,
        watcher: null,

        get active() {
            return this.assets[this.activeIndex];
        },

        init() {
            this.watchMain();
        },

        selectAsset(index) {
            if (index === this.activeIndex) return;
            this.activeIndex = index;
            this.reloadMain();
        },

        retryMain() {
            this.reloadMain();
        },

        reloadMain() {
            if (this.watcher) this.watcher.stop();
            this.mainLoading = true;
            this.mainError = false;

            const container = this.$refs.mainWidget;
            container.innerHTML = "";

            const script = document.createElement("script");
            script.type = "text/javascript";
            script.src =
                "https://s3.tradingview.com/external-embedding/embed-widget-advanced-chart.js";
            script.async = true;
            script.text = JSON.stringify({
                autosize: true,
                symbol: this.active.tv,
                interval: "60",
                timezone: "Etc/UTC",
                theme: "dark",
                style: "1",
                locale: "id_ID",
                backgroundColor: "rgba(11, 17, 32, 1)",
                gridColor: "rgba(255, 255, 255, 0.06)",
                hide_side_toolbar: true,
                hide_legend: false,
                allow_symbol_change: false,
                studies: ["Volume@tv-basicstudies"],
                save_image: false,
                support_host: "https://www.tradingview.com",
            });
            script.addEventListener("error", () => {
                if (this.watcher) this.watcher.triggerError();
            });
            container.appendChild(script);

            this.watchMain();
        },

        watchMain() {
            this.watcher = window.watchTradingViewWidget(
                this.$refs.mainWidget,
                {
                    onReady: () => {
                        this.mainLoading = false;
                        this.mainError = false;
                    },
                    onError: () => {
                        this.mainLoading = false;
                        this.mainError = true;
                    },
                },
            );
        },
    };
};

Alpine.start();
