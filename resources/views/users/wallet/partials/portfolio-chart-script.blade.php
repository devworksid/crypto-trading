{{--
    Live "Grafik Nilai Portfolio" for the wallet page.

    History comes from GET /wallet/chart (OHLC aggregated server-side from
    portfolio_snapshots, so it survives a refresh). Live movement comes from the
    existing GET /wallet/value poll: every tick updates the last candle in place
    via series.update() — never setData() per tick — and opens a new candle
    exactly when the server clock crosses into the next bucket.

    The numbers on the page (total value, available balance, holdings) are fed
    by the same tick; there is no second poll.

    No synthetic movement: market.smooth_live_ticks is deliberately NOT applied
    here. It is a sine-wave presentation layer for the fast-trading price line;
    drawn into OHLC candles of a real account value it would fabricate highs
    and lows that never happened. A portfolio that holds only USDT is flat.
--}}
<script>
    function portfolioLive({ totalValue, availableBalance, valueUrl, chartUrl, pollIntervalMs }) {
        // Chart objects and the candle array live outside Alpine's reactive
        // proxy: lightweight-charts mutates its own objects and must not be
        // wrapped, and a 300-candle array has no business being deep-watched.
        let chart = null;
        let series = null;
        let candles = [];
        let bucketSeconds = 60;
        let resizeObserver = null;
        let unwatchTheme = null;
        let valueSub = null;
        let warned = false;
        let stopped = false;
        let chartRequestId = 0;
        let listeners = [];

        const TYPE_KEY = 'wallet.portfolioChart.type';
        const MAX_CLIENT_CANDLES = 300;
        const POLL_MIN_MS = 250;
        const interval = Math.max(POLL_MIN_MS, Number(pollIntervalMs) || 1000);

        // Range → bucket. "M" = MENIT (minute) on this chart, not month.
        // Informational only: the server's bucket_seconds is authoritative.
        const RANGE_BUCKETS = { '1M': 60, '5M': 300, '15M': 900, '1H': 3600 };

        const BUCKET_LABELS = {
            60: '1 menit', 300: '5 menit', 900: '15 menit', 3600: '1 jam',
            14400: '4 jam', 86400: '1 hari', 604800: '1 minggu',
        };

        const readStoredType = () => {
            try {
                return window.localStorage.getItem(TYPE_KEY) === 'line' ? 'line' : 'candle';
            } catch (e) {
                return 'candle';
            }
        };

        const storeType = (type) => {
            try {
                window.localStorage.setItem(TYPE_KEY, type);
            } catch (e) {
                // Private mode / blocked storage: the choice just isn't remembered.
            }
        };

        // Axis and crosshair labels in WIB; candle `time` stays UTC seconds.
        const TZ = 'Asia/Jakarta';
        const fmt = (opts) => new Intl.DateTimeFormat('id-ID', { timeZone: TZ, hour12: false, ...opts });
        const fmtTime = fmt({ hour: '2-digit', minute: '2-digit' });
        const fmtTimeSec = fmt({ hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const fmtDay = fmt({ day: '2-digit', month: 'short' });
        const fmtMonth = fmt({ month: 'short', year: 'numeric' });
        const fmtYear = fmt({ year: 'numeric' });
        const fmtFull = fmt({ day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
        const toDate = (time) => new Date((typeof time === 'number' ? time : 0) * 1000);

        // lightweight-charts TickMarkType: 0 Year, 1 Month, 2 DayOfMonth, 3 Time, 4 TimeWithSeconds.
        const tickMarkFormatter = (time, type) => {
            const d = toDate(time);
            switch (type) {
                case 0: return fmtYear.format(d);
                case 1: return fmtMonth.format(d);
                case 2: return fmtDay.format(d);
                case 4: return fmtTimeSec.format(d);
                default: return fmtTime.format(d);
            }
        };

        const palette = () => (typeof window.chartPalette === 'function'
            ? window.chartPalette()
            : { text: '#64748b', grid: '#e2e8f0', up: '#16a34a', down: '#dc2626' });

        const toPoint = (c, type) => (type === 'line'
            ? { time: c.time, value: c.close }
            : { time: c.time, open: c.open, high: c.high, low: c.low, close: c.close });

        return {
            totalValue,
            availableBalance,
            timeframe: '1M',
            chartType: readStoredType(),
            chartState: 'loading', // loading | ready | error
            liveStatus: 'live', // live | offline
            candleCount: 0,
            bucketSeconds: RANGE_BUCKETS['1M'],

            get chartSummary() {
                if (this.chartState === 'loading') return 'Memuat…';
                if (this.chartState === 'error') return 'Grafik tidak tersedia';
                const label = BUCKET_LABELS[this.bucketSeconds] || `${Math.round(this.bucketSeconds / 60)} menit`;
                const live = this.liveStatus === 'live' ? ' · Live' : ' · Terputus';
                return this.candleCount === 0
                    ? 'Belum ada riwayat' + live
                    : `${this.candleCount} candle · ${label}${live}`;
            },

            // Entry point (x-init). Not named init() so Alpine doesn't run it twice.
            startLivePolling() {
                const on = (target, event, fn) => {
                    target.addEventListener(event, fn);
                    listeners.push(() => target.removeEventListener(event, fn));
                };

                // Polling itself (pause while hidden, backoff, 401 reload) is
                // the shared page poller's job — this page used to run its own
                // loop next to the header ticker's. Back in view, the history
                // is refetched: no ticks were applied while hidden, so whole
                // buckets may be missing and must not be bridged by one
                // stretched candle.
                on(document, 'visibilitychange', () => {
                    if (!document.hidden && !stopped) this.loadChart();
                });

                this.$nextTick(() => {
                    this.loadChart();

                    valueSub = window.livePoller.subscribe(valueUrl, (data) => {
                        this.liveStatus = 'live';
                        this.onTick(data);
                    }, {
                        intervalMs: interval,
                        onError: (e, failures) => {
                            if (failures >= 2) this.liveStatus = 'offline';
                            if (!warned) {
                                warned = true;
                                console.warn('Wallet: live value poll failed; retrying with backoff.', e?.message || e);
                            }
                        },
                    });
                });
            },

            // Alpine calls destroy() when the component is torn down.
            destroy() {
                stopped = true;
                valueSub?.stop();
                valueSub = null;
                listeners.forEach((off) => off());
                listeners = [];
                resizeObserver?.disconnect();
                resizeObserver = null;
                unwatchTheme?.();
                unwatchTheme = null;
                if (chart) {
                    chart.remove();
                    chart = null;
                    series = null;
                }
            },

            setTimeframe(tf) {
                if (tf === this.timeframe && this.chartState !== 'error') return;
                this.timeframe = tf;
                this.chartState = 'loading';
                this.loadChart();
            },

            setChartType(type) {
                if (type !== 'candle' && type !== 'line') return;
                this.chartType = type;
                storeType(type);
                // Same candle array, different series — no refetch, no data loss.
                this.renderSeries();
            },

            loadChart() {
                const id = ++chartRequestId;
                if (candles.length === 0) this.chartState = 'loading';

                // Chart library chunk loads in parallel with the history.
                const library = window.loadCharts ? window.loadCharts() : Promise.resolve();

                fetch(`${chartUrl}?range=${encodeURIComponent(this.timeframe)}`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                })
                    .then((r) => {
                        if (r.status === 401 || r.status === 419) {
                            stopped = true;
                            window.location.reload();
                            return null;
                        }
                        return r.ok ? r.json() : Promise.reject(new Error(`HTTP ${r.status}`));
                    })
                    .then((data) => library.then(() => data))
                    .then((data) => {
                        if (!data || id !== chartRequestId) return;

                        bucketSeconds = Number(data.bucket_seconds) || 60;
                        candles = (Array.isArray(data.candles) ? data.candles : []).map((c) => ({
                            time: Number(c.time),
                            open: Number(c.open),
                            high: Number(c.high),
                            low: Number(c.low),
                            close: Number(c.close),
                        }));

                        this.bucketSeconds = bucketSeconds;
                        this.candleCount = candles.length;

                        if (!this.ensureChart()) {
                            this.chartState = 'error';
                            return;
                        }

                        this.renderSeries();
                        this.chartState = 'ready';
                    })
                    .catch((e) => {
                        if (id !== chartRequestId) return;
                        if (!warned) {
                            warned = true;
                            console.warn('Wallet chart: history request failed.', e?.message || e);
                        }
                        this.chartState = 'error';
                    });
            },

            ensureChart() {
                if (chart) return true;

                const container = this.$refs.chartContainer;
                if (!container || typeof window.createChart !== 'function') return false;

                const p = palette();

                chart = window.createChart(container, {
                    width: container.clientWidth,
                    height: container.clientHeight || 320,
                    layout: { background: { color: 'transparent' }, textColor: p.text },
                    grid: { vertLines: { color: p.grid }, horzLines: { color: p.grid } },
                    rightPriceScale: { borderColor: p.grid, autoScale: true },
                    timeScale: {
                        borderColor: p.grid,
                        timeVisible: true,
                        secondsVisible: false,
                        rightOffset: 4,
                        tickMarkFormatter,
                    },
                    localization: {
                        locale: 'id-ID',
                        timeFormatter: (time) => `${fmtFull.format(toDate(time))} WIB`,
                    },
                    crosshair: {
                        vertLine: { color: p.grid, labelBackgroundColor: '#06142F' },
                        horzLine: { color: p.grid, labelBackgroundColor: '#06142F' },
                    },
                });

                // Coalesced to one resize per animation frame: ResizeObserver
                // can fire repeatedly during a sidebar/viewport transition.
                let resizeFrame = 0;
                resizeObserver = new ResizeObserver(() => {
                    if (resizeFrame) return;
                    resizeFrame = requestAnimationFrame(() => {
                        resizeFrame = 0;
                        if (chart && container.clientWidth > 0 && container.clientHeight > 0) {
                            chart.applyOptions({ 
                                width: container.clientWidth,
                                height: container.clientHeight
                            });
                        }
                    });
                });
                resizeObserver.observe(container);

                if (typeof window.watchTheme === 'function') {
                    unwatchTheme = window.watchTheme(() => this.applyTheme());
                }

                return true;
            },

            seriesOptions() {
                const p = palette();
                // Portfolio values in USD - 2 decimals is standard for currency
                const priceFormat = { type: 'price', precision: 2, minMove: 0.01 };

                return this.chartType === 'line'
                    ? { color: '#3b82f6', lineWidth: 2, priceLineColor: '#3b82f6', priceLineStyle: 2, priceFormat }
                    : {
                        upColor: p.up,
                        downColor: p.down,
                        wickUpColor: p.up,
                        wickDownColor: p.down,
                        borderVisible: false,
                        priceFormat,
                    };
            },

            renderSeries() {
                if (!chart) return;

                const wantCandle = this.chartType !== 'line';
                const ctor = wantCandle ? window.CandlestickSeries : window.LineSeries;

                if (!ctor) {
                    // Stale JS bundle without CandlestickSeries: fall back to line
                    // rather than leaving an empty chart.
                    if (wantCandle && window.LineSeries) {
                        this.chartType = 'line';
                        return this.renderSeries();
                    }
                    this.chartState = 'error';
                    return;
                }

                if (series) {
                    chart.removeSeries(series);
                    series = null;
                }

                series = chart.addSeries(ctor, this.seriesOptions());
                series.setData(candles.map((c) => toPoint(c, this.chartType)));
                chart.timeScale().fitContent();
            },

            applyTheme() {
                if (!chart) return;
                const p = palette();

                chart.applyOptions({
                    layout: { background: { color: 'transparent' }, textColor: p.text },
                    grid: { vertLines: { color: p.grid }, horzLines: { color: p.grid } },
                    rightPriceScale: { borderColor: p.grid },
                    timeScale: { borderColor: p.grid },
                    crosshair: { vertLine: { color: p.grid }, horzLine: { color: p.grid } },
                });
                series?.applyOptions(this.seriesOptions());
            },

            /**
             * Folds one live value into the series. Bucket = floor(server_time
             * / bucket_seconds) * bucket_seconds, on the SERVER clock.
             */
            applyTick(value, serverTime) {
                if (!series || !Number.isFinite(value) || !Number.isFinite(serverTime)) return;

                const t = Math.floor(serverTime / bucketSeconds) * bucketSeconds;
                const last = candles[candles.length - 1];
                let candle;

                if (!last) {
                    candle = { time: t, open: value, high: value, low: value, close: value };
                    candles.push(candle);
                } else if (t < last.time) {
                    return; // late response from before the current candle
                } else if (t === last.time) {
                    candle = {
                        time: t,
                        open: last.open,
                        high: Math.max(last.high, value),
                        low: Math.min(last.low, value),
                        close: value,
                    };
                    candles[candles.length - 1] = candle;
                } else {
                    // Interval rolled over: new candle opens at the previous close.
                    candle = {
                        time: t,
                        open: last.close,
                        high: Math.max(last.close, value),
                        low: Math.min(last.close, value),
                        close: value,
                    };
                    candles.push(candle);
                    if (candles.length > MAX_CLIENT_CANDLES) candles.shift();
                }

                series.update(toPoint(candle, this.chartType));
                this.candleCount = candles.length;
            },

            onTick(data) {
                const total = Number(data.total_value);
                this.totalValue = total;
                this.availableBalance = Number(data.available_balance);

                const serverTime = Number(data.server_time ?? Math.floor(Date.now() / 1000));
                this.applyTick(total, serverTime);

                (data.holdings || []).forEach((h) => {
                    document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="price"]`)
                        .forEach((el) => { el.textContent = window.formatMarketPrice(h.price); });

                    document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="value"]`)
                        .forEach((el) => { el.textContent = window.formatMarketPrice(h.value); });

                    document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="allocation"]`)
                        .forEach((el) => { el.textContent = h.allocation + '%'; });

                    document.querySelectorAll(`[data-holding="${h.asset}"] [data-field="allocation-bar"]`)
                        .forEach((el) => { el.style.width = h.allocation + '%'; });
                });
            },
        };
    }
</script>
