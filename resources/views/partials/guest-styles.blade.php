{{-- Shared dark-navy/gold design system for guest-facing pages (landing, pasar).
Kept as one include so every guest page renders with the exact same tokens,
navbar transition, hero grid/gradient, and widget chrome — no drift between
pages that are meant to feel like one site. --}}
<style>
    :root {
        --navy-950: #070B14;
        --navy-900: #0B1120;
        --navy-800: #121A2E;
        --navy-700: #1B2540;
        --blue-600: #2563EB;
        --blue-500: #3B82F6;
        --gold-500: #D4A94C;
        --gold-400: #E0BE72;
        --ink-900: #0F172A;
        --muted-500: #64748B;
        --green-600: #16A34A;
        --red-600: #DC2626;
    }

    * {
        font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }

    body {
        background: var(--navy-950);
        color: rgba(255, 255, 255, 0.92);
        overflow-x: hidden;
    }

    .navbar-transparent {
        background: transparent;
        border-bottom: 1px solid transparent;
    }

    .navbar-solid {
        background: rgba(7, 11, 20, 0.85);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.5);
    }

    .navbar-transition {
        transition: background-color .25s ease, border-color .25s ease, box-shadow .25s ease, backdrop-filter .25s ease;
    }

    /* NOTE: .hero-bg sets the full `background` shorthand and .hero-grid sets only
       `background-image` — combining both classes on one element used to make the
       later-declared .hero-grid silently overwrite .hero-bg's gradients (equal
       specificity, later rule wins), leaving the section background white and every
       white-text element invisible on it. Fixed by merging into one rule below. */
    .hero-bg {
        background-color: var(--navy-900);
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
            radial-gradient(60% 50% at 82% 12%, rgba(37, 99, 235, 0.22), transparent 60%),
            radial-gradient(45% 45% at 8% 90%, rgba(212, 169, 76, 0.10), transparent 60%),
            linear-gradient(180deg, var(--navy-950) 0%, var(--navy-900) 55%, var(--navy-800) 100%);
        background-size: 44px 44px, 44px 44px, auto, auto, auto;
    }

    /* Still used standalone (e.g. the CTA section's overlay div) where there's no
       background-shorthand conflict. */
    .hero-grid {
        background-image:
            linear-gradient(rgba(255, 255, 255, 0.035) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
        background-size: 44px 44px;
    }

    .gold-text {
        color: var(--gold-500);
    }

    .chart-card {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.02));
        border: 1px solid rgba(255, 255, 255, 0.09);
        border-radius: 20px;
    }

    [x-cloak] {
        display: none !important;
    }

    @keyframes fade-up {
        from {
            opacity: 0;
            transform: translateY(14px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .fade-up {
        animation: fade-up .7s ease both;
    }

    .fade-up-1 {
        animation-delay: .05s;
    }

    .fade-up-2 {
        animation-delay: .15s;
    }

    .fade-up-3 {
        animation-delay: .25s;
    }

    .fade-up-4 {
        animation-delay: .35s;
    }

    @keyframes float-slow {

        0%,
        100% {
            transform: translateY(0px);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    .float-slow {
        animation: float-slow 6s ease-in-out infinite;
    }

    @media (prefers-reduced-motion: reduce) {

        .fade-up,
        .float-slow {
            animation: none !important;
        }
    }

    .tv-widget-container {
        border-radius: 16px;
        overflow: hidden;
    }

    /* Skeleton loading overlay for TradingView chart widgets — opt-in via
       `js-chart-skeleton` on the `.tradingview-widget-container` wrapper
       (see resources/js/app.js). Only applied to fixed-height, chart-shaped
       widgets (advanced chart, market overview, symbol overview) — never to
       the ticker tape / tickers-grid widgets, which have no fixed height
       and would collapse to 0px if given an absolutely-positioned overlay. */
    .js-chart-skeleton {
        position: relative;
    }

    .chart-skeleton {
        position: absolute;
        inset: 0;
        z-index: 5;
        display: flex;
        flex-direction: column;
        gap: 14px;
        padding: 18px;
        background: var(--navy-900);
        overflow: hidden;
        transition: opacity .35s ease, visibility .35s ease;
    }

    .chart-skeleton.is-hidden {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    .chart-skeleton__bar {
        border-radius: 6px;
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.04) 25%, rgba(255, 255, 255, 0.10) 37%, rgba(255, 255, 255, 0.04) 63%);
        background-size: 400% 100%;
        animation: chart-skeleton-shimmer 1.8s ease-in-out infinite;
    }

    .chart-skeleton__chart-area {
        flex: 1;
        min-height: 0;
        border-radius: 10px;
        background: rgba(255, 255, 255, 0.02);
        overflow: hidden;
    }

    .chart-skeleton__line {
        width: 100%;
        height: 100%;
        opacity: .35;
    }

    .chart-skeleton__line polyline {
        fill: none;
        stroke: var(--gold-500);
        stroke-width: 2;
        vector-effect: non-scaling-stroke;
    }

    @keyframes chart-skeleton-shimmer {
        0% {
            background-position: 100% 50%;
        }

        100% {
            background-position: 0 50%;
        }
    }

    .chart-skeleton__error {
        position: absolute;
        inset: 0;
        z-index: 6;
        display: none;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        background: var(--navy-900);
        text-align: center;
        padding: 20px;
    }

    .chart-skeleton__error.is-visible {
        display: flex;
    }

    .chart-skeleton__error-text {
        font-size: 13.5px;
        color: rgba(255, 255, 255, 0.5);
    }

    .chart-skeleton__retry {
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 8px;
        padding: 6px 14px;
        font-size: 13px;
        font-weight: 600;
        color: #fff;
        background: rgba(255, 255, 255, 0.04);
        transition: background-color .15s ease;
    }

    .chart-skeleton__retry:hover {
        background: rgba(255, 255, 255, 0.09);
    }

    @media (prefers-reduced-motion: reduce) {
        .chart-skeleton__bar {
            animation: none;
        }
    }

    .marquee-track {
        display: flex;
        width: max-content;
        animation: marquee 32s linear infinite;
    }

    @media (prefers-reduced-motion: reduce) {
        .marquee-track {
            animation: none;
            overflow-x: auto;
        }
    }

    @keyframes marquee {
        from {
            transform: translateX(0);
        }

        to {
            transform: translateX(-50%);
        }
    }
</style>
