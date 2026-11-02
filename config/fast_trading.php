<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fast Trading Durations
    |--------------------------------------------------------------------------
    |
    | Seconds => label. The user picks one of these when opening a position.
    |
    */
    'durations' => [
        30 => '30 Detik',
        60 => '1 Menit',
        300 => '5 Menit',
        900 => '15 Menit',
        3600 => '1 Jam',
        14400 => '4 Jam',
        86400 => '1 Hari',
        604800 => '1 Minggu',
    ],

    /*
    |--------------------------------------------------------------------------
    | Payout Multipliers per Duration
    |--------------------------------------------------------------------------
    |
    | Profit percentage for each duration. Applied as multiplier: 1.125 = 12.5%
    | profit, 1.25 = 25% profit, etc. Settlement is price-based (did market
    | move the predicted direction by expiry) — never admin-decided.
    |
    */
    'payout_multipliers' => [
        30 => 1.125,      // 12.5% profit
        60 => 1.25,       // 25% profit
        300 => 1.375,     // 37.5% profit
        900 => 1.5,       // 50% profit
        3600 => 1.625,    // 62.5% profit
        14400 => 1.75,    // 75% profit
        86400 => 1.875,   // 87.5% profit
        604800 => 2.0,    // 100% profit
    ],

    /*
    |--------------------------------------------------------------------------
    | Legacy Payout Multiplier (deprecated)
    |--------------------------------------------------------------------------
    |
    | Kept for backward compatibility. Use 'payout_multipliers' above instead.
    |
    */
    'payout_multiplier' => 1.8,

    'min_amount' => 1,
    'max_amount' => 10000,

    /*
    |--------------------------------------------------------------------------
    | Visible Payout Cards
    |--------------------------------------------------------------------------
    |
    | How many pending-win payout trackers Fast Trading renders inline before
    | collapsing the rest behind "Lihat semua". Each card is tall and polls the
    | status endpoint, so the column grows fast with every approval still
    | waiting on an admin. Anything above this count is still fully listed —
    | just in the modal instead of stacked on the page.
    |
    */
    'payout_cards_visible' => (int) env('FAST_TRADING_PAYOUT_CARDS_VISIBLE', 3),

    /*
    |--------------------------------------------------------------------------
    | Settlement Grace Window
    |--------------------------------------------------------------------------
    |
    | How long after expiry settlement keeps retrying when the market price
    | cannot be read (exchange unreachable, cache cold, upstream blip).
    |
    | Inside the window the position stays 'active' and the scheduler tries
    | again on its next run. Past it, the position is settled as a draw and the
    | stake is refunded — deliberately the safe direction: an outage must never
    | quietly cost a user their stake, and a refund is auditable whereas a
    | guessed loss is not.
    |
    | Keep this comfortably longer than app:settle-fast-trades' everyMinute()
    | interval, so a single missed minute does not trigger a refund.
    |
    */
    'settle_grace_seconds' => (int) env('FAST_TRADING_SETTLE_GRACE_SECONDS', 300),
];

