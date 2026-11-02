{{-- =========================================================
KONVERSI ASET — crypto→IDR converter, single-column card, using the real
MarketDataProvider snapshot fetched by the including page (BTC/ETH/SOL
only — see the note on BNB/XRP wherever $converterAssets is built).
Pair mini-cards double as quick symbol pickers for the converter, so
there's no separate/duplicate market-card component.

Expects $converterAssets (Collection of ['symbol','name','price','change_24h']),
$converterRateIdr (float), and $converterUpdatedAt (string) to already be in
scope — every including page computes these the same way from
MarketDataProvider + config('currency.rates.IDR') before @include-ing this
partial. Originally built for /pasar; reused verbatim here (not
re-implemented) so both pages share the exact same converter markup and
the exact same window.assetConverter() Alpine logic (resources/js/app.js).
========================================================== --}}
<div class="text-center mb-10 lg:mb-12">
    <p class="text-[13px] font-bold tracking-[0.14em] text-[var(--blue-500)] mb-3">KONVERSI ASET</p>
    <h2 class="text-[26px] sm:text-[32px] font-extrabold text-white tracking-tight leading-tight mb-4">
        Konversi Aset
    </h2>
    <p class="text-[16px] text-white/60 leading-relaxed">
        Konversi nilai aset digital ke Rupiah secara real-time.
    </p>
</div>

@if ($converterAssets->isEmpty())
    <div class="rounded-2xl border border-white/10 p-10 text-center" style="background: var(--navy-900);">
        <p class="text-[14.5px] text-white/50">Data market sementara tidak tersedia. Silakan muat ulang
            halaman beberapa saat lagi.</p>
    </div>
@else
    <div x-data="assetConverter(@js($converterAssets), {{ $converterRateIdr }})">
        {{-- Converter card --}}
        <div class="rounded-2xl border border-white/10 p-6 sm:p-8" style="background: var(--navy-900);">
            <label id="converter-symbol-label"
                class="block text-[12.5px] font-semibold text-white/50 uppercase tracking-wide mb-2">
                Dari
            </label>
            <div class="flex flex-col sm:flex-row gap-3 mb-5">
                {{-- Custom dropdown (replaces native <select> — native <option> lists
                render with a browser-controlled white background that can't be
                reliably dark-themed across browsers). `open` is local UI state only;
                `symbol`/`assets` still come from the parent assetConverter() scope
                via Alpine's scope chaining, so the converter's data/logic is
                untouched. --}}
                <div class="relative w-full sm:w-48 shrink-0" x-data="{ open: false }"
                    @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" id="converter-symbol" @click="open = !open"
                        aria-haspopup="listbox" :aria-expanded="open.toString()"
                        aria-labelledby="converter-symbol-label"
                        class="w-full flex items-center justify-between gap-2 rounded-xl border bg-white/[0.03] px-4 py-3 text-[15px] font-bold text-white transition-colors focus:outline-none focus:ring-2 focus:ring-[var(--gold-500)]/50"
                        :class="open ? 'border-[var(--gold-500)]/50' : 'border-white/10'">
                        <span class="flex items-center gap-2 min-w-0">
                            {{-- One <x-crypto-logo> per known asset, toggled by the currently
                            selected symbol — keeps the badge driven by Alpine's existing
                            `symbol` state without touching assetConverter() in app.js.
                            <x-crypto-logo> renders a static, hardcoded mark (not an
                            admin-uploaded/DB-backed image, not TradingView), so it can't
                            end up showing the wrong asset's picture. --}}
                            @foreach ($converterAssets as $asset)
                                <x-crypto-logo :symbol="$asset['symbol']" size="h-6 w-6"
                                    x-show="symbol === '{{ $asset['symbol'] }}'" x-cloak />
                            @endforeach
                            <span class="truncate" x-text="symbol"></span>
                        </span>
                        <svg class="w-4 h-4 shrink-0 text-white/50 transition-transform"
                            :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-cloak x-transition.origin.top.duration.150ms
                        class="absolute left-0 right-0 z-20 mt-2 rounded-xl border border-white/10 py-1.5 overflow-hidden"
                        style="background: #0B1120; box-shadow: 0 12px 28px rgba(0,0,0,0.45);"
                        role="listbox" aria-labelledby="converter-symbol-label">
                        <template x-for="asset in assets" :key="asset.symbol">
                            <button type="button" role="option" @click="symbol = asset.symbol; open = false"
                                :aria-selected="(symbol === asset.symbol).toString()"
                                class="w-full flex items-center gap-3 px-3.5 py-2.5 text-left transition-colors hover:bg-white/[0.06] focus:outline-none focus:bg-white/[0.06]"
                                :class="symbol === asset.symbol ? 'bg-white/[0.06]' : ''">
                                @foreach ($converterAssets as $a)
                                    <x-crypto-logo :symbol="$a['symbol']" size="h-7 w-7"
                                        x-show="asset.symbol === '{{ $a['symbol'] }}'" x-cloak />
                                @endforeach
                                <span class="min-w-0">
                                    <span class="block text-[14px] font-bold text-white"
                                        x-text="asset.symbol"></span>
                                    <span class="block text-[12px] text-white/50 truncate"
                                        x-text="asset.name"></span>
                                </span>
                                <svg x-show="symbol === asset.symbol" x-cloak
                                    class="w-4 h-4 ml-auto shrink-0 text-[var(--gold-500)]" fill="currentColor"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M16.7 5.3a1 1 0 010 1.4l-7.4 7.4a1 1 0 01-1.4 0L3.3 9.5a1 1 0 111.4-1.4l3.9 3.9 6.7-6.7a1 1 0 011.4 0z" />
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>
                <input id="converter-amount" type="text" inputmode="decimal" autocomplete="off"
                    x-model="amount" @input="sanitizeAmount"
                    aria-label="Jumlah aset yang dikonversi"
                    class="w-full min-w-0 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 text-[15px] font-semibold text-white placeholder-white/30 focus:outline-none focus:ring-2 focus:ring-[var(--gold-500)]/50 focus:border-[var(--gold-500)]/50"
                    placeholder="1.00">
            </div>

            <div class="flex justify-center py-1">
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-white/10 bg-white/[0.03] text-white/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 4v16m0 0l-6-6m6 6l6-6" />
                    </svg>
                </span>
            </div>

            <label class="block text-[12.5px] font-semibold text-white/50 uppercase tracking-wide mb-2">
                Ke
            </label>
            <div class="flex items-center gap-2.5 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-3 mb-6">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold text-[var(--navy-950)]"
                    style="background: linear-gradient(180deg, var(--gold-400), var(--gold-500));">
                    Rp
                </span>
                <span class="text-[15px] font-bold text-white">IDR</span>
                <span class="text-[13px] text-white/40">— Rupiah Indonesia</span>
            </div>

            <div class="border-t border-white/10 pt-5">
                <p class="text-[12.5px] font-semibold text-white/50 uppercase tracking-wide mb-2">
                    Estimasi Nilai
                </p>
                <p class="text-[28px] sm:text-[34px] font-extrabold text-white tabular-nums break-all"
                    x-text="formatIdr(estimatedIdr)"></p>

                <div
                    class="mt-4 pt-4 border-t border-white/5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                    <p class="text-[13px] text-white/50"
                        x-text="'1 ' + symbol + ' ≈ ' + formatIdr(priceIdr)"></p>
                    <p class="text-[12px] text-white/40">
                        Terakhir diperbarui: {{ $converterUpdatedAt }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Pasangan IDR populer — click to load into the converter above --}}
        <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <template x-for="asset in assets" :key="'pair-' + asset.symbol">
                <button type="button" @click="symbol = asset.symbol"
                    class="text-left rounded-xl border p-4 transition-colors focus:outline-none focus:ring-2 focus:ring-[var(--gold-500)]/50"
                    :class="symbol === asset.symbol ? 'border-[var(--gold-500)]/60' : 'border-white/10 hover:border-white/20'"
                    style="background: var(--navy-900);">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="flex items-center gap-2 min-w-0">
                            @foreach ($converterAssets as $a)
                                <x-crypto-logo :symbol="$a['symbol']" size="h-7 w-7"
                                    x-show="asset.symbol === '{{ $a['symbol'] }}'" x-cloak />
                            @endforeach
                            <span class="text-[13.5px] font-bold text-white truncate"
                                x-text="asset.symbol + '/IDR'"></span>
                        </span>
                        <span class="text-[12px] font-semibold tabular-nums shrink-0"
                            :class="asset.change_24h >= 0 ? 'text-[var(--green-600)]' : 'text-[var(--red-600)]'"
                            x-text="formatChange(asset.change_24h)"></span>
                    </div>
                    <p class="text-[15px] font-semibold text-white/90 tabular-nums"
                        x-text="formatIdr(asset.price * rateIdr)"></p>
                </button>
            </template>
        </div>
    </div>
@endif
