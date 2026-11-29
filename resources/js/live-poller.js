/**
 * One coordinated poller for every live JSON feed on a page.
 *
 * Before this, each widget ran its own setInterval: the header ticker
 * (/market/quotes every 5s), the Fast Trading panel (/market/quotes again,
 * every 1s), the order book, every payout card, the chat badge, notifications
 * and the wallet value. Measured on /fast-trading that was ~256 requests per
 * minute, two of them for the same URL, and none of it stopped when the tab
 * went to the background.
 *
 * Here:
 *  - subscriptions to the same URL share ONE request per cycle, run at the
 *    fastest interval any subscriber asked for;
 *  - a single setTimeout drives everything (no interval per widget);
 *  - while the tab is hidden, feeds either pause (market data: the default)
 *    or slow down to `hiddenIntervalMs` (chat / notifications, so a message
 *    still arrives in a background tab); on return every due feed fires at
 *    once so the page is current immediately;
 *  - failures back off exponentially (capped) instead of retrying tightly;
 *  - a 401/419 (session gone) reloads the page so the auth redirect shows,
 *    exactly as the old startPolling() did.
 */

const MIN_INTERVAL_MS = 250;
const MAX_BACKOFF_MS = 30000;
const REQUEST_TIMEOUT_MS = 15000;

const feeds = new Map(); // url -> feed
let timer = null;
let nextHandle = 1;
let reloading = false;

function effectiveInterval(feed) {
    let ms = Infinity;

    for (const sub of feed.subs.values()) {
        const want = document.hidden ? sub.hiddenIntervalMs : sub.intervalMs;
        if (want != null && want < ms) ms = want;
    }

    if (ms === Infinity) return null; // every subscriber pauses while hidden

    // Exponential backoff while the feed keeps failing.
    return feed.failures > 0
        ? Math.min(ms * 2 ** Math.min(feed.failures, 6), Math.max(ms, MAX_BACKOFF_MS))
        : ms;
}

function schedule() {
    clearTimeout(timer);
    timer = null;

    let soonest = Infinity;
    const now = Date.now();

    for (const feed of feeds.values()) {
        if (feed.inFlight) continue;
        const interval = effectiveInterval(feed);
        if (interval == null) continue;
        const due = feed.lastRun + interval;
        soonest = Math.min(soonest, Math.max(due, now));
    }

    if (soonest !== Infinity) {
        timer = setTimeout(run, Math.max(0, soonest - Date.now()));
    }
}

function run() {
    const now = Date.now();

    for (const feed of feeds.values()) {
        if (feed.inFlight) continue;
        const interval = effectiveInterval(feed);
        if (interval == null || now < feed.lastRun + interval) continue;
        fire(feed);
    }

    schedule();
}

function fire(feed) {
    feed.inFlight = true;
    feed.lastRun = Date.now();

    const controller = typeof AbortController === "function" ? new AbortController() : null;
    const abortTimer = controller ? setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS) : null;

    fetch(feed.url, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        cache: "no-store",
        signal: controller?.signal,
    })
        .then((r) => {
            if (r.status === 401 || r.status === 419) {
                if (!reloading) {
                    reloading = true;
                    window.location.reload();
                }
                return null;
            }
            if (!r.ok) throw new Error(`HTTP ${r.status}`);
            return r.json();
        })
        .then((data) => {
            if (data == null) return;
            feed.failures = 0;
            for (const sub of [...feed.subs.values()]) {
                try {
                    sub.onData(data);
                } catch (e) {
                    console.error("livePoller subscriber failed:", e);
                }
            }
        })
        .catch((error) => {
            feed.failures++;
            for (const sub of [...feed.subs.values()]) {
                try {
                    sub.onError?.(error, feed.failures);
                } catch (e) {
                    /* a broken error handler must not stop the loop */
                }
            }
        })
        .finally(() => {
            clearTimeout(abortTimer);
            feed.inFlight = false;
            if (feeds.get(feed.url) === feed) schedule();
        });
}

/**
 * Subscribe to a JSON feed.
 *
 * @param {string} url
 * @param {(data: any) => void} onData
 * @param {{ intervalMs?: number, hiddenIntervalMs?: number|null, onError?: (e: Error, failures: number) => void, immediate?: boolean }} [options]
 *   hiddenIntervalMs: null (default) pauses while the tab is hidden.
 * @returns {{ stop(): void, refresh(): void, id: number }}
 */
function subscribe(url, onData, options = {}) {
    const id = nextHandle++;
    const sub = {
        onData,
        onError: options.onError,
        intervalMs: Math.max(MIN_INTERVAL_MS, Number(options.intervalMs) || 1000),
        hiddenIntervalMs:
            options.hiddenIntervalMs == null ? null : Math.max(MIN_INTERVAL_MS, Number(options.hiddenIntervalMs)),
    };

    let feed = feeds.get(url);
    const isNew = !feed;

    if (isNew) {
        feed = { url, subs: new Map(), lastRun: 0, inFlight: false, failures: 0 };
        feeds.set(url, feed);
    }

    feed.subs.set(id, sub);

    // A new feed fires right away (the old startPolling() did too). Joining
    // an existing feed just waits for its next cycle — the data is shared.
    if (isNew && options.immediate !== false && !(document.hidden && sub.hiddenIntervalMs == null)) {
        fire(feed);
    }

    schedule();

    return {
        id,
        stop() {
            const current = feeds.get(url);
            if (!current) return;
            current.subs.delete(id);
            if (current.subs.size === 0) feeds.delete(url);
            schedule();
        },
        refresh() {
            const current = feeds.get(url);
            if (current && !current.inFlight) {
                fire(current);
                schedule();
            }
        },
    };
}

const handles = new Map();

document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
        schedule(); // drops paused feeds from the timer
        return;
    }

    // Back in view: anything overdue fires now rather than up to one
    // interval later.
    run();
});

window.livePoller = { subscribe };

/**
 * Backwards-compatible entry point used across the Blade views.
 * Returns a numeric handle; stop it with window.stopPolling(handle).
 *
 * Optional 4th argument: { hiddenIntervalMs, onError } — see subscribe().
 */
window.startPolling = function (url, onData, intervalMs = 1000, options = {}) {
    // Legacy callers (chat, notifications, admin pages) keep receiving in a
    // background tab, just slower (>= 30s). Market-data feeds opt into a full
    // pause by passing { hiddenIntervalMs: null }.
    const hiddenIntervalMs = "hiddenIntervalMs" in options
        ? options.hiddenIntervalMs
        : Math.max(intervalMs, 30000);
    const handle = subscribe(url, onData, { ...options, intervalMs, hiddenIntervalMs });
    handles.set(handle.id, handle);
    return handle.id;
};

window.stopPolling = function (id) {
    handles.get(id)?.stop();
    handles.delete(id);
};

/**
 * One shared 1-second clock for countdown labels, instead of a setInterval
 * per open position. Pauses with the tab (the label is recomputed from the
 * wall clock, so nothing drifts).
 */
const clockSubs = new Set();
let clockTimer = null;

function clockTick() {
    clockTimer = null;
    for (const fn of [...clockSubs]) {
        try {
            fn();
        } catch (e) {
            console.error("sharedClock subscriber failed:", e);
        }
    }
    armClock();
}

function armClock() {
    if (clockTimer || clockSubs.size === 0 || document.hidden) return;
    clockTimer = setTimeout(clockTick, 1000 - (Date.now() % 1000));
}

document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
        clearTimeout(clockTimer);
        clockTimer = null;
    } else if (clockSubs.size) {
        clockTick();
    }
});

window.sharedClock = {
    subscribe(fn) {
        clockSubs.add(fn);
        armClock();
        return () => clockSubs.delete(fn);
    },
};
