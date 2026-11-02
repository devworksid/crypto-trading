@php
    $marketData = app(\App\Contracts\MarketDataProvider::class);
    $tickerQuotes = collect($marketData->listSymbols())
        ->reject(fn ($s) => $s === 'USDT')
        ->map(fn ($s) => $marketData->getQuote($s))
        ->filter()
        ->values();
    $binanceSymbols = array_keys(config('market.binance_pairs'));

    // Admin pages authenticate under a separate 'admin-session' cookie (see
    // SwitchAdminSessionCookie) — polling the plain /market/quotes route
    // from there would use the regular 'laravel-session' cookie instead
    // (which has no admin auth in it) and 401 on every request.
    $quotesUrl = request()->is('admin') || request()->is('admin/*')
        ? route('admin.market.quotes')
        : route('market.quotes');
@endphp

<div class="border-b border-slate-800 bg-slate-900">
    <div
        id="market-ticker"
        class="mx-auto flex max-w-[1920px] items-center gap-1 overflow-x-auto px-4 py-1.5 sm:px-6 lg:px-8"
        style="scrollbar-width: none;"
    >
        @foreach ($tickerQuotes as $q)
            <a
                href="{{ route('market.show', $q['symbol']) }}"
                data-ticker-symbol="{{ $q['symbol'] }}"
                class="flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-1 text-xs transition-colors hover:bg-slate-800"
            >
                <span class="font-bold text-white">{{ $q['symbol'] }}<span class="font-normal text-slate-500">/USDT</span></span>
                <span
                    data-field="price"
                    data-raw-price="{{ $q['price'] }}"
                    class="rounded px-1 font-semibold tabular-nums text-slate-200 transition-colors duration-700"
                >{{ number_format($q['price'], 2) }}</span>
                <span data-field="change_24h" class="flex items-center gap-0.5 font-medium tabular-nums {{ $q['change_24h'] >= 0 ? 'text-green-400' : 'text-red-400' }}"><span data-field="arrow">{{ $q['change_24h'] >= 0 ? '▲' : '▼' }}</span><span data-field="change-value">{{ $q['change_24h'] >= 0 ? '+' : '' }}{{ number_format($q['change_24h'], 2) }}%</span></span>
            </a>
        @endforeach
    </div>
</div>

<script>
    function updateTickerPrice(symbol, newPrice) {
        var row = document.querySelector('[data-ticker-symbol="' + symbol + '"]');
        if (! row) return;

        var priceEl = row.querySelector('[data-field="price"]');
        if (! priceEl) return;

        var previousPrice = parseFloat(priceEl.dataset.rawPrice);

        priceEl.textContent = newPrice.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        if (! isNaN(previousPrice) && newPrice !== previousPrice) {
            var wentUp = newPrice > previousPrice;

            priceEl.classList.remove('text-slate-200', 'text-green-300', 'text-red-300', 'bg-green-500/20', 'bg-red-500/20');
            priceEl.classList.add(wentUp ? 'text-green-300' : 'text-red-300', wentUp ? 'bg-green-500/20' : 'bg-red-500/20');

            clearTimeout(priceEl._flashTimer);
            priceEl._flashTimer = setTimeout(function () {
                priceEl.classList.remove('text-green-300', 'text-red-300', 'bg-green-500/20', 'bg-red-500/20');
                priceEl.classList.add('text-slate-200');
            }, 800);
        }

        priceEl.dataset.rawPrice = newPrice;
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.startPolling !== 'function') return;

        // 5s fallback, not 1s: the live-trades WebSocket (startLiveTrades)
        // is what actually ticks prices sub-second; this REST poll only
        // covers symbols Binance doesn't list and ISPs that block its
        // streaming domains. A 1s cadence here kept the single-process dev
        // server so busy (each quotes request hits Binance, 1-3s on a bad
        // day) that a fire-and-forget POST /chat could sit unprocessed for
        // seconds — and get cancelled by a page navigation, silently losing
        // the message the user just typed.
        window.startPolling(@json($quotesUrl), function (data) {
            data.quotes.forEach(function (q) {
                updateTickerPrice(q.symbol, q.price);

                var row = document.querySelector('[data-ticker-symbol="' + q.symbol + '"]');
                if (! row) return;

                var changeEl = row.querySelector('[data-field="change_24h"]');
                var arrowEl = row.querySelector('[data-field="arrow"]');
                var positive = q.change_24h >= 0;

                if (changeEl) {
                    var valueEl = changeEl.querySelector('[data-field="change-value"]');
                    if (valueEl) valueEl.textContent = (positive ? '+' : '') + q.change_24h.toFixed(2) + '%';
                    changeEl.classList.remove('text-green-400', 'text-red-400');
                    changeEl.classList.add(positive ? 'text-green-400' : 'text-red-400');
                    if (arrowEl) arrowEl.textContent = positive ? '▲' : '▼';
                }
            });
        }, 5000);

        if (typeof window.startLiveTrades === 'function') {
            window.startLiveTrades(@json($binanceSymbols), updateTickerPrice);
        }
    });
</script>
