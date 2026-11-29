/**
 * Live last candle + cosmetic "live" pulse, shared by every candlestick chart
 * that follows a real quote (Fast Trading, a market's detail page).
 *
 *   const live = window.createLiveCandle({ chart, series, candles, timeframe, host });
 *   live.push(realPrice);   // on every real quote (REST poll or WebSocket)
 *   live.dispose();         // before the chart is removed
 *
 * Rules this module keeps:
 * - Only the REAL price passed to push() is written, via series.update()
 *   (never setData() per tick): high = max(high, p), low = min(low, p),
 *   close = p. Entering a new bucket opens a bar at the previous close.
 *   No noise, no wave, no interpolation — ever.
 * - Renders are coalesced: at most one requestAnimationFrame every 250 ms,
 *   none while the tab is hidden (the latest price is applied on return).
 * - The pulse is a DOM overlay positioned from chart coordinates. It never
 *   touches price data. lightweight-charts 5.x only has lastPriceAnimation
 *   for Line/Area/Baseline series, not Candlestick, hence the overlay.
 *   Styles: .lc-live-pulse in resources/css/app.css.
 */

const MIN_RENDER_GAP_MS = 250;

/**
 * Start (unix seconds, UTC) of the bucket containing `sec`, on Binance kline
 * boundaries. Understands both vocabularies in use: Fast Trading's
 * ('1m', '1H', '1D', '1W', '1M') and the market page's ('1h', '1d', '1w',
 * '1mo'). Case matters: '1m' is a MINUTE, '1M' is a MONTH. Returns null for
 * anything unknown (then only the existing last bar is updated).
 */
export function candleBucketStart(timeframe, sec) {
    const tf = String(timeframe || "").trim();
    const m = /^(\d+)(mo|m|M|h|H|d|D|w|W)$/.exec(tf);

    if (!m) return null;

    const n = Number(m[1]);
    const unit = m[2];

    if (unit === "M" || unit === "mo") {
        if (n !== 1) return null;
        const d = new Date(sec * 1000);
        return Date.UTC(d.getUTCFullYear(), d.getUTCMonth(), 1) / 1000;
    }

    if (unit === "w" || unit === "W") {
        if (n !== 1) return null;
        // Binance weeks start Monday 00:00 UTC (1970-01-05 = epoch + 4 days).
        const monday = 4 * 86400;
        return Math.floor((sec - monday) / 604800) * 604800 + monday;
    }

    const size = n * { m: 60, h: 3600, H: 3600, d: 86400, D: 86400 }[unit];
    return Math.floor(sec / size) * size;
}

export function createLiveCandle({
    chart,
    series,
    candles,
    timeframe,
    host,
    serverClockOffsetMs = 0,
}) {
    let last =
        candles && candles.length ? { ...candles[candles.length - 1] } : null;
    let pending = null;
    let frame = 0;
    let timer = null;
    let lastRenderAt = 0;
    let disposed = false;
    let pulse = null;
    let priceChangeIndicator = null;

    if (host) {
        if (getComputedStyle(host).position === "static")
            host.style.position = "relative";

        pulse = document.createElement("span");
        pulse.className = "lc-live-pulse";
        pulse.hidden = true;
        pulse.setAttribute("aria-hidden", "true");
        pulse.classList.toggle("is-paused", document.hidden);
        host.appendChild(pulse);

        // Add price change indicator (flash effect on candle body area)
        priceChangeIndicator = document.createElement("div");
        priceChangeIndicator.className = "lc-price-flash";
        priceChangeIndicator.hidden = true;
        priceChangeIndicator.setAttribute("aria-hidden", "true");
        host.appendChild(priceChangeIndicator);
    }

    function positionPulse() {
        if (!pulse || !last || disposed) return;

        const x = chart.timeScale().timeToCoordinate(last.time);
        const y = series.priceToCoordinate(last.close);
        const pane = chart.paneSize?.();

        if (
            x === null ||
            y === null ||
            x < 0 ||
            y < 0 ||
            (pane && (x > pane.width || y > pane.height))
        ) {
            pulse.hidden = true;
            if (priceChangeIndicator) priceChangeIndicator.hidden = true;
            return;
        }

        const chartEl = chart.chartElement();
        const palette = window.chartPalette?.();

        pulse.hidden = false;
        const isUp = last.close >= last.open;
        pulse.style.color = palette ? (isUp ? palette.up : palette.down) : "";
        pulse.style.transform = `translate(${chartEl.offsetLeft + x}px, ${chartEl.offsetTop + y}px)`;

        // Position price change flash indicator
        if (priceChangeIndicator) {
            priceChangeIndicator.hidden = false;
            const high_y = series.priceToCoordinate(last.high);
            const low_y = series.priceToCoordinate(last.low);
            const height = Math.abs((low_y || y) - (high_y || y));
            priceChangeIndicator.style.left = `${chartEl.offsetLeft + x - 15}px`;
            priceChangeIndicator.style.top = `${chartEl.offsetTop + Math.min(high_y || y, low_y || y)}px`;
            priceChangeIndicator.style.width = `30px`;
            priceChangeIndicator.style.height = `${Math.max(height, 10)}px`;
            priceChangeIndicator.style.borderColor = palette
                ? isUp
                    ? palette.up
                    : palette.down
                : "";
        }
    }

    function apply() {
        const price = pending;
        pending = null;

        if (!last || !(price > 0)) {
            positionPulse();
            return;
        }

        const prevClose = last.close;
        const nowSec = Math.floor((Date.now() - serverClockOffsetMs) / 1000);
        const bucket =
            typeof last.time === "number"
                ? candleBucketStart(timeframe, nowSec)
                : null;

        const next =
            bucket !== null && bucket > last.time
                ? {
                      time: bucket,
                      open: last.close,
                      high: Math.max(last.close, price),
                      low: Math.min(last.close, price),
                      close: price,
                  }
                : {
                      time: last.time,
                      open: last.open,
                      high: Math.max(last.high, price),
                      low: Math.min(last.low, price),
                      close: price,
                  };

        try {
            series.update(next);
            last = next;

            // Enhanced visual feedback: heartbeat flash effect on significant price changes
            if (pulse && price !== prevClose) {
                const priceChangePercent = Math.abs(
                    ((price - prevClose) / prevClose) * 100,
                );

                // Stronger pulse effect for larger price movements
                if (priceChangePercent > 0.001) {
                    pulse.classList.add("lc-pulse-flash");
                    setTimeout(
                        () => pulse.classList.remove("lc-pulse-flash"),
                        300,
                    );

                    // Flash the candle body area for significant changes
                    if (priceChangeIndicator && priceChangePercent > 0.01) {
                        priceChangeIndicator.classList.add("lc-candle-flash");
                        setTimeout(
                            () =>
                                priceChangeIndicator.classList.remove(
                                    "lc-candle-flash",
                                ),
                            400,
                        );
                    }
                }
            }
        } catch (e) {
            console.warn("Live candle update skipped:", e);
        }

        positionPulse();
    }

    function cancel() {
        if (frame) cancelAnimationFrame(frame);
        if (timer) clearTimeout(timer);
        frame = 0;
        timer = null;
    }

    function schedule() {
        if (disposed || document.hidden || frame || timer) return;

        const run = () => {
            frame = requestAnimationFrame(() => {
                frame = 0;
                lastRenderAt = performance.now();
                apply();
            });
        };
        const wait = MIN_RENDER_GAP_MS - (performance.now() - lastRenderAt);

        if (wait > 0) {
            timer = setTimeout(() => {
                timer = null;
                run();
            }, wait);
        } else {
            run();
        }
    }

    function onVisibility() {
        pulse?.classList.toggle("is-paused", document.hidden);

        if (document.hidden) {
            cancel();
        } else if (pending !== null) {
            schedule();
        }
    }

    document.addEventListener("visibilitychange", onVisibility);
    chart.timeScale().subscribeVisibleLogicalRangeChange(positionPulse);
    chart.timeScale().subscribeSizeChange?.(positionPulse);
    requestAnimationFrame(positionPulse);

    return {
        push(price) {
            const p = Number(price);
            if (disposed || !(p > 0)) return;
            pending = p;
            schedule();
        },
        dispose() {
            if (disposed) return;
            disposed = true;
            cancel();
            document.removeEventListener("visibilitychange", onVisibility);
            try {
                chart
                    .timeScale()
                    .unsubscribeVisibleLogicalRangeChange(positionPulse);
                chart.timeScale().unsubscribeSizeChange?.(positionPulse);
            } catch (e) {
                // Chart already removed; nothing left to unsubscribe from.
            }
            pulse?.remove();
            pulse = null;
            priceChangeIndicator?.remove();
            priceChangeIndicator = null;
        },
    };
}

window.createLiveCandle = createLiveCandle;
