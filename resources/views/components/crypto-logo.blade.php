@props(['symbol', 'size' => 'h-9 w-9'])

@php
    // Static, self-contained cryptocurrency marks for BTC/ETH/SOL — inline
    // SVG/text, hardcoded here. Deliberately independent from:
    //  - the market data provider / TradingView widgets (those only ever
    //    supply price data, never imagery for this component), and
    //  - the admin-uploadable per-asset logo override used by
    //    <x-coin-logo> elsewhere in the app (that override is meant for
    //    admin branding of arbitrary listed assets, but it can be misset
    //    to something that isn't actually the coin's logo — this
    //    component never reads it, so BTC/ETH/SOL here can't regress the
    //    same way again).
    // Colors match each network's real brand color; shapes are original
    // geometric marks (not traced from official logo artwork), same
    // approach already used by <x-coin-logo>'s built-in fallback.
    $symbol = strtoupper(trim(explode('/', (string) $symbol)[0]));
@endphp

@switch($symbol)
    @case('BTC')
        {{-- Drawn as SVG strokes (not a text glyph) so it never depends on
        whether the browser's font has the ₿ character — that gap is what
        silently degraded this mark to a plain "B" on some systems. --}}
        <span
            {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full shadow-sm ring-1 ring-black/10"]) }}
            style="background:#F7931A;">
            <svg class="h-1/2 w-1/2" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M8 4v16" />
                <path d="M8 5.5h5a3 3 0 010 6H8" />
                <path d="M8 11.5h5.5a3 3 0 010 6H8" />
                <path d="M10.5 2.5v3" />
                <path d="M13.5 2.5v3" />
                <path d="M10.5 18.5v3" />
                <path d="M13.5 18.5v3" />
            </svg>
        </span>
        @break

    @case('ETH')
        <span
            {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full shadow-sm ring-1 ring-black/10"]) }}
            style="background:#627EEA;">
            <svg class="h-1/2 w-1/2" viewBox="0 0 24 24" fill="#fff">
                <polygon points="12,2 20,12.2 12,16.8 4,12.2" opacity="0.85" />
                <polygon points="4,13.4 12,18 20,13.4 12,22.5" />
            </svg>
        </span>
        @break

    @case('SOL')
        <span
            {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full shadow-sm ring-1 ring-black/10"]) }}
            style="background: linear-gradient(135deg, #9945FF, #14F195);">
            <svg class="h-1/2 w-1/2" viewBox="0 0 24 24" fill="#fff">
                <rect x="3" y="4" width="18" height="3.4" rx="1.4" transform="skewX(-18)" />
                <rect x="3" y="10.3" width="18" height="3.4" rx="1.4" transform="skewX(-18)" opacity="0.85" />
                <rect x="3" y="16.6" width="18" height="3.4" rx="1.4" transform="skewX(-18)" opacity="0.7" />
            </svg>
        </span>
        @break

    @default
        <span
            {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-blue-400 to-blue-600 font-bold text-white shadow-sm ring-1 ring-black/10"]) }}>
            <span class="text-[0.85em] leading-none">{{ substr($symbol, 0, 1) }}</span>
        </span>
@endswitch
