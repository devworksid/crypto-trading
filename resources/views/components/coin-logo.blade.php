@props(['symbol', 'size' => 'h-9 w-9'])

@php
    // Accept both a bare symbol ("BTC") and a pair ("BTC/USDT"), always
    // matching the logo against the base asset.
    $symbol = strtoupper(trim(explode('/', (string) $symbol)[0]));

    // Admins can upload a custom logo per market asset (Settings → Pengaturan
    // Umum → Aset). When one is stored we render it as a circular image and
    // fall back to the built-in geometric mark below.
    $logo = asset_logo($symbol);
@endphp

@if ($logo)
    <span {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-white shadow-sm ring-1 ring-black/10"]) }}>
        <img src="{{ $logo }}" alt="{{ $symbol }}" class="h-full w-full object-contain" />
    </span>
@else
    @php
        // Original geometric marks (not traces of real brand logos) — a
        // gradient badge + a simple glyph/shape per asset, consistent enough
        // to feel "branded" across Markets/Trading Spot/Dashboard/Wallet.
        $styles = [
            'BTC' => ['from' => 'from-orange-400', 'to' => 'to-orange-600', 'glyph' => '₿'],
            'ETH' => ['from' => 'from-indigo-400', 'to' => 'to-indigo-600', 'glyph' => 'Ξ'],
            'SOL' => ['from' => 'from-purple-400', 'to' => 'to-teal-400', 'bars' => true],
            'SHIB' => ['from' => 'from-amber-400', 'to' => 'to-orange-500', 'glyph' => 'S'],
            'XAU' => ['from' => 'from-yellow-300', 'to' => 'to-yellow-600', 'bar' => true],
            'USDT' => ['from' => 'from-green-400', 'to' => 'to-green-600', 'glyph' => '₮'],
        ];

        $style = $styles[$symbol] ?? ['from' => 'from-blue-400', 'to' => 'to-blue-600', 'glyph' => substr($symbol, 0, 1)];
    @endphp

    <span {{ $attributes->merge(['class' => "$size inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br {$style['from']} {$style['to']} font-bold text-white shadow-sm ring-1 ring-black/10"]) }}>
        @if (! empty($style['bars']))
            <svg class="h-1/2 w-1/2" viewBox="0 0 24 24" fill="currentColor">
                <rect x="3" y="4" width="18" height="3.2" rx="1.6" transform="skewX(-18)" />
                <rect x="3" y="10.4" width="18" height="3.2" rx="1.6" transform="skewX(-18)" opacity="0.85" />
                <rect x="3" y="16.8" width="18" height="3.2" rx="1.6" transform="skewX(-18)" opacity="0.7" />
            </svg>
        @elseif (! empty($style['bar']))
            <svg class="h-1/2 w-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="8" width="18" height="9" rx="1.5" />
                <path stroke-linecap="round" d="M7 12h10" />
            </svg>
        @else
            <span class="text-[0.85em] leading-none">{{ $style['glyph'] }}</span>
        @endif
    </span>
@endif