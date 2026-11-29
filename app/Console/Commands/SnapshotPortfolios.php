<?php

namespace App\Console\Commands;

use App\Models\PortfolioSnapshot;
use App\Models\User;
use App\Services\Wallet\PortfolioService;
use Illuminate\Console\Command;

/**
 * Records every wallet-holding user's total portfolio value once a minute, so
 * the wallet chart has history even for minutes nobody had the page open.
 *
 * Prices come through PortfolioService → MarketDataProvider, whose quotes are
 * kept warm in cache by app:refresh-market-prices (every second, same
 * scheduler), so in normal operation this reads cache only.
 */
class SnapshotPortfolios extends Command
{
    protected $signature = 'app:snapshot-portfolios {--chunk=200 : Users per batch}';

    protected $description = 'Record a total-value snapshot of every user portfolio (wallet chart history).';

    public function handle(PortfolioService $portfolioService): int
    {
        $recordedAt = now();
        $count = 0;

        User::query()
            ->whereHas('wallets')
            ->select('id')
            ->chunkById(max(1, (int) $this->option('chunk')), function ($users) use ($portfolioService, $recordedAt, &$count) {
                $rows = [];

                foreach ($users as $user) {
                    $rows[] = [
                        'user_id' => $user->id,
                        'total_value' => number_format($portfolioService->forUser($user)['total_value'], 8, '.', ''),
                        'recorded_at' => $recordedAt,
                    ];
                }

                PortfolioSnapshot::insert($rows);
                $count += count($rows);
            });

        $this->info("Recorded {$count} portfolio snapshot(s).");

        return self::SUCCESS;
    }
}
