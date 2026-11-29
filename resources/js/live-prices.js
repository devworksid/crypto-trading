/**
 * Live prices over ONE shared Coinbase WebSocket per page.
 *
 *   const stop = window.startLivePrices(['BTC', 'ETH'], (symbol, price) => ...);
 *   const stop = window.startLivePrices(null, cb);   // every configured symbol
 *
 * Every caller (header ticker, Fast Trading, market pages) joins the same
 * socket; a new symbol is added with an extra subscribe frame, never with a
 * second socket. This is a pure add-on: callers keep their server quote poll
 * (window.startPolling) running, which is the fallback whenever the socket is
 * down, disabled, or a symbol has no Coinbase product (e.g. XAU).
 *
 * Protocol — Coinbase Advanced Trade public market data, no auth/JWT for
 * public channels (per Coinbase's official SDK, coinbase-advanced-py):
 *   URL        <meta name="coinbase-ws-url">  (config services.coinbase.ws_url)
 *   subscribe  {"type":"subscribe","product_ids":["BTC-USD"],"channel":"ticker"}
 *   message    {"channel":"ticker","events":[{"type":"snapshot"|"update",
 *               "tickers":[{"product_id":"BTC-USD","price":"…", …}]}]}
 *   The public "heartbeats" channel is subscribed too, so a quiet product
 *   does not leave the connection idle.
 * Disabled unless MARKET_WS_ENABLED=true (see wsEnabled below).
 * Symbol => product map: <meta name="coinbase-ws-products"> (config
 * market.coinbase_ws_products / MARKET_COINBASE_WS_PRODUCTS).
 *
 * Connection rules (the old Binance client violated the first two, which is
 * what produced the endless "WebSocket is closed before the connection is
 * established" console errors):
 *   - close() is never called while CONNECTING; the socket is flagged
 *     "close once open" instead.
 *   - A new socket is never created while the previous one still exists
 *     (CONNECTING/OPEN/CLOSING); a reconnect waits for its onclose.
 *   - Reconnect: exponential backoff 1s, 2s, 4s … max 30s, plus jitter. After
 *     5 consecutive failures it stops (server polling carries on) and tries
 *     again when the tab becomes visible or after a long pause (5 min).
 *   - Disconnected while the tab is hidden; closed cleanly on pagehide.
 */

const MAX_FAILURES = 5;
const BACKOFF_BASE_MS = 1000;
const BACKOFF_MAX_MS = 30000;
const LONG_PAUSE_MS = 5 * 60 * 1000;

let config = null;
let socket = null;
let wantOpen = false;
let failures = 0;
let gaveUp = false;
let retryTimer = null;
let listeners = new Set(); // { symbols: Set<string> | null, onPrice }
let subscribed = new Set(); // product ids sent on the current socket

function readConfig() {
    if (config) return config;

    const meta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || "";
    let products = {};

    try {
        products = JSON.parse(meta("coinbase-ws-products") || "{}") || {};
    } catch (e) {
        products = {};
    }

    const bySymbol = {};
    const byProduct = {};

    Object.entries(products).forEach(([symbol, product]) => {
        if (!symbol || !product) return;
        bySymbol[String(symbol).toUpperCase()] = String(product);
        byProduct[String(product)] = String(symbol).toUpperCase();
    });

    config = { url: meta("coinbase-ws-url"), bySymbol, byProduct };
    return config;
}

function wantedProducts() {
    const { bySymbol } = readConfig();
    const products = new Set();

    listeners.forEach(({ symbols }) => {
        (symbols ? [...symbols] : Object.keys(bySymbol)).forEach((s) => {
            if (bySymbol[s]) products.add(bySymbol[s]);
        });
    });

    return products;
}

function send(ws, payload) {
    try {
        ws.send(JSON.stringify(payload));
    } catch (e) {
        // Socket went away between the readyState check and send; onclose follows.
    }
}

function subscribeMissing() {
    if (!socket || socket.readyState !== WebSocket.OPEN) return;

    const missing = [...wantedProducts()].filter((p) => !subscribed.has(p));
    if (missing.length === 0) return;

    send(socket, { type: "subscribe", product_ids: missing, channel: "ticker" });
    send(socket, { type: "subscribe", product_ids: missing, channel: "heartbeats" });
    missing.forEach((p) => subscribed.add(p));
}

function clearRetry() {
    if (retryTimer) clearTimeout(retryTimer);
    retryTimer = null;
}

/** Close without ever calling close() on a CONNECTING socket. */
function closeSocket() {
    wantOpen = false;
    clearRetry();

    if (!socket) return;

    if (socket.readyState === WebSocket.CONNECTING) {
        socket._closeWhenOpen = true;
    } else if (socket.readyState === WebSocket.OPEN) {
        socket.close(1000, "done");
    }
    // CLOSING: onclose will arrive on its own.
}

function scheduleReconnect() {
    clearRetry();

    if (failures >= MAX_FAILURES) {
        // Give up for now; the server quote poll keeps prices moving.
        gaveUp = true;
        window.dispatchEvent(new CustomEvent("live-prices:fallback"));
        retryTimer = setTimeout(() => {
            retryTimer = null;
            failures = 0;
            gaveUp = false;
            connect();
        }, LONG_PAUSE_MS);
        return;
    }

    const base = Math.min(BACKOFF_MAX_MS, BACKOFF_BASE_MS * 2 ** Math.max(0, failures - 1));
    const delay = Math.min(BACKOFF_MAX_MS, base + Math.random() * base * 0.3);

    retryTimer = setTimeout(() => {
        retryTimer = null;
        connect();
    }, delay);
}

function connect() {
    const { url } = readConfig();

    if (!url || !("WebSocket" in window) || listeners.size === 0 || wantedProducts().size === 0) return;
    if (document.hidden || gaveUp) return;

    wantOpen = true;

    if (socket) {
        // Never a second socket: an open one just gains subscriptions, a
        // connecting one subscribes everything in onopen, and a closing one
        // reconnects from its onclose (wantOpen is set).
        if (socket.readyState === WebSocket.CONNECTING) socket._closeWhenOpen = false;
        subscribeMissing();
        return;
    }

    clearRetry();

    let ws;
    try {
        ws = new WebSocket(url);
    } catch (e) {
        failures += 1;
        scheduleReconnect();
        return;
    }

    socket = ws;
    subscribed = new Set();
    let gotData = false;

    ws.onopen = () => {
        if (ws._closeWhenOpen || !wantOpen) {
            ws.close(1000, "done");
            return;
        }
        subscribeMissing();
    };

    ws.onmessage = (event) => {
        let msg;
        try {
            msg = JSON.parse(event.data);
        } catch (e) {
            return; // malformed frame; the next one will still arrive
        }

        if (msg?.type === "error") {
            console.warn("Coinbase live prices:", msg.message || msg);
            return;
        }

        if (!gotData && (msg?.channel === "ticker" || msg?.channel === "heartbeats")) {
            gotData = true;
            failures = 0;
        }

        if (msg?.channel !== "ticker" || !Array.isArray(msg.events)) return;

        const { byProduct } = readConfig();

        msg.events.forEach((ev) => {
            (ev?.tickers || []).forEach((t) => {
                const symbol = byProduct[t?.product_id];
                const price = parseFloat(t?.price);
                if (!symbol || !(price > 0)) return;

                listeners.forEach(({ symbols, onPrice }) => {
                    if (symbols && !symbols.has(symbol)) return;
                    try {
                        onPrice(symbol, price);
                    } catch (e) {
                        console.error("Live price listener failed:", e);
                    }
                });
            });
        });
    };

    // An error is always followed by close; handle everything there.
    ws.onerror = () => {};

    ws.onclose = () => {
        if (socket === ws) socket = null;
        subscribed = new Set();

        if (!wantOpen || listeners.size === 0 || document.hidden) return;

        if (!gotData) failures += 1;
        scheduleReconnect();
    };
}

document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
        closeSocket();
    } else if (listeners.size > 0) {
        // Visible again: a fresh chance even after giving up.
        failures = 0;
        gaveUp = false;
        clearRetry();
        connect();
    }
});

window.addEventListener("pagehide", () => closeSocket());

/**
 * Master switch: <meta name="market-ws-enabled" content="1"> (config
 * market.ws_enabled / MARKET_WS_ENABLED, default off). Off or missing => no
 * WebSocket is ever constructed; callers' server quote polls carry prices.
 */
function wsEnabled() {
    return document.querySelector('meta[name="market-ws-enabled"]')?.content === "1";
}

window.startLivePrices = function (symbols, onPrice) {
    if (typeof onPrice !== "function" || !wsEnabled()) return () => {};

    const entry = {
        symbols: Array.isArray(symbols) ? new Set(symbols.map((s) => String(s).toUpperCase())) : null,
        onPrice,
    };
    listeners.add(entry);
    connect();

    return () => {
        listeners.delete(entry);
        if (listeners.size === 0) closeSocket();
    };
};

/** "live" | "connecting" | "fallback" | "off" — for diagnostics. */
window.livePricesStatus = function () {
    if (gaveUp) return "fallback";
    if (!socket) return "off";
    return socket.readyState === WebSocket.OPEN ? "live" : "connecting";
};
