<?php

namespace App\Console\Commands;

use App\Services\Trading\FastTradingService;
use Illuminate\Console\Command;

class SettleFastTrades extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:settle-fast-trades';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Settle any fast trades that have passed their expiry time';

    /**
     * Execute the console command.
     */
    public function handle(FastTradingService $fastTradingService): int
    {
        [$settled, $deferred] = $fastTradingService->settleAllExpired();

        $this->info("Settled {$settled} fast trade(s).");

        if ($deferred > 0) {
            $grace = (int) config('fast_trading.settle_grace_seconds', 300);

            $this->warn(
                "{$deferred} expired trade(s) deferred: no market price available, "
                ."still inside the {$grace}s grace window. They will settle on a later run."
            );
        }

        return self::SUCCESS;
    }
}
