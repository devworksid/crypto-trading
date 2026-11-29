<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Portfolio value history (wallet chart)
    |--------------------------------------------------------------------------
    |
    | app:snapshot-portfolios records every user's total value once a minute.
    | While the wallet page is open, its live poll (WalletController::value)
    | also records one, at most once per snapshot_throttle_seconds, so the
    | 1-minute candles of an active user have several real points each.
    |
    */
    'snapshot_throttle_seconds' => env('PORTFOLIO_SNAPSHOT_THROTTLE_SECONDS', 10),

    // Snapshots older than this are deleted by `model:prune` (daily).
    'retention_days' => env('PORTFOLIO_SNAPSHOT_RETENTION_DAYS', 30),

    // Upper bound on candles per /wallet/chart response.
    'max_candles' => 300,
];
