<?php

namespace App\Services\Wallet;

use App\Models\PortfolioSnapshot;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Records portfolio value snapshots and serves them back as OHLC candles for
 * the wallet chart.
 */
class PortfolioSnapshotService
{
    /**
     * Chart range → bucket size in seconds.
     *
     * NOTE: on the wallet chart "M" means MINUTE (1M = 1 menit, 5M = 5 menit,
     * 15M = 15 menit), unlike Binance where '1M' is a month. 'ALL' has no
     * fixed bucket; see autoBucketSeconds().
     */
    public const RANGE_BUCKETS = [
        '1M' => 60,
        '5M' => 300,
        '15M' => 900,
        '1H' => 3600,
    ];

    public const RANGES = ['1M', '5M', '15M', '1H', 'ALL'];

    /**
     * Bucket ladder for 'ALL': the smallest one that fits the whole history
     * into max_candles is used.
     */
    private const AUTO_BUCKETS = [60, 300, 900, 3600, 14400, 86400, 604800];

    public function record(User $user, float $totalValue, ?CarbonInterface $at = null): PortfolioSnapshot
    {
        return PortfolioSnapshot::create([
            'user_id' => $user->id,
            'total_value' => number_format($totalValue, 8, '.', ''),
            'recorded_at' => $at ?? now(),
        ]);
    }

    /**
     * Records a snapshot unless this user already got one within the throttle
     * window. Used on the live poll path, which fires about once a second per
     * open tab — far more often than the chart needs rows.
     */
    public function recordThrottled(User $user, float $totalValue): bool
    {
        $seconds = (int) config('portfolio.snapshot_throttle_seconds', 10);

        if ($seconds > 0 && ! Cache::add("portfolio:snapshot:throttle:{$user->id}", true, $seconds)) {
            return false;
        }

        $this->record($user, $totalValue);

        return true;
    }

    /**
     * OHLC candles of the user's total portfolio value.
     *
     * Aggregation happens in one SQL query (window functions pick each
     * bucket's first and last snapshot); PHP only walks the ≤ max_candles
     * aggregated rows to carry the previous close across empty buckets, so
     * the series has no holes and each candle opens where the last one closed
     * — the same rule the browser applies to live ticks.
     *
     * @return array{bucket_seconds: int, candles: list<array{time: int, open: float, high: float, low: float, close: float}>}
     */
    public function candles(User $user, string $range, ?CarbonInterface $now = null): array
    {
        $nowTs = ($now ?? now())->getTimestamp();
        $max = max(1, (int) config('portfolio.max_candles', 300));

        if ($range === 'ALL') {
            $first = PortfolioSnapshot::where('user_id', $user->id)->min('recorded_at');
            $firstTs = $first ? Carbon::parse($first)->getTimestamp() : $nowTs;
            $bucket = $this->autoBucketSeconds($nowTs - $firstTs, $max);
            $startTs = intdiv($firstTs, $bucket) * $bucket;
        } else {
            $bucket = self::RANGE_BUCKETS[$range];
            $startTs = (intdiv($nowTs, $bucket) - ($max - 1)) * $bucket;
        }

        $currentBucket = intdiv($nowTs, $bucket) * $bucket;
        $start = Carbon::createFromTimestamp($startTs, config('app.timezone'));

        $rows = $this->aggregate($user->id, $bucket, $start, $max);

        // Last value before the window, so the first candle (and any empty
        // buckets before the first in-window snapshot) continue from it.
        $prevClose = PortfolioSnapshot::where('user_id', $user->id)
            ->where('recorded_at', '<', $start)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->value('total_value');
        $prevClose = $prevClose !== null ? (float) $prevClose : null;

        if ($rows === [] && $prevClose === null) {
            return ['bucket_seconds' => $bucket, 'candles' => []];
        }

        $from = $prevClose !== null ? $startTs : min(array_keys($rows));
        $candles = [];

        for ($t = $from; $t <= $currentBucket; $t += $bucket) {
            $row = $rows[$t] ?? null;

            if ($row === null) {
                if ($prevClose === null) {
                    continue;
                }

                $candles[] = ['time' => $t, 'open' => $prevClose, 'high' => $prevClose, 'low' => $prevClose, 'close' => $prevClose];

                continue;
            }

            $open = $prevClose ?? $row['open'];
            $candles[] = [
                'time' => $t,
                'open' => $open,
                'high' => max($row['high'], $open),
                'low' => min($row['low'], $open),
                'close' => $row['close'],
            ];
            $prevClose = $row['close'];
        }

        return [
            'bucket_seconds' => $bucket,
            'candles' => array_slice($candles, -$max),
        ];
    }

    private function autoBucketSeconds(int $spanSeconds, int $max): int
    {
        foreach (self::AUTO_BUCKETS as $bucket) {
            if (intdiv(max(0, $spanSeconds), $bucket) + 1 <= $max) {
                return $bucket;
            }
        }

        return (int) (ceil(($spanSeconds + 1) / $max / 86400) * 86400);
    }

    /**
     * @return array<int, array{open: float, high: float, low: float, close: float}> keyed by bucket start (unix seconds)
     */
    private function aggregate(int $userId, int $bucket, CarbonInterface $start, int $max): array
    {
        $driver = DB::connection()->getDriverName();

        // recorded_at holds wall-clock time in the app timezone. Diffing it
        // against the Unix epoch expressed in that same timezone yields true
        // Unix seconds without depending on the DB session time zone.
        // (Asia/Jakarta has no DST, so a fixed offset is exact.)
        $epoch = Carbon::createFromTimestamp(0, config('app.timezone'))->format('Y-m-d H:i:s');

        $bucketExpr = match ($driver) {
            'sqlite' => "((CAST(strftime('%s', recorded_at) AS INTEGER) - CAST(strftime('%s', ?) AS INTEGER)) / {$bucket}) * {$bucket}",
            'pgsql' => "FLOOR(EXTRACT(EPOCH FROM (recorded_at - CAST(? AS timestamp))) / {$bucket}) * {$bucket}",
            default => "FLOOR(TIMESTAMPDIFF(SECOND, ?, recorded_at) / {$bucket}) * {$bucket}",
        };

        $sql = <<<SQL
            SELECT bucket,
                   MIN(v) AS low_v,
                   MAX(v) AS high_v,
                   MAX(CASE WHEN rn_first = 1 THEN v END) AS open_v,
                   MAX(CASE WHEN rn_last = 1 THEN v END) AS close_v
            FROM (
                SELECT {$bucketExpr} AS bucket,
                       total_value AS v,
                       ROW_NUMBER() OVER (PARTITION BY {$bucketExpr} ORDER BY recorded_at ASC, id ASC) AS rn_first,
                       ROW_NUMBER() OVER (PARTITION BY {$bucketExpr} ORDER BY recorded_at DESC, id DESC) AS rn_last
                FROM portfolio_snapshots
                WHERE user_id = ? AND recorded_at >= ?
            ) t
            GROUP BY bucket
            ORDER BY bucket DESC
            LIMIT {$max}
            SQL;

        $rows = DB::select($sql, [$epoch, $epoch, $epoch, $userId, $start->format('Y-m-d H:i:s')]);

        $byBucket = [];

        foreach (array_reverse($rows) as $row) {
            $byBucket[(int) $row->bucket] = [
                'open' => (float) $row->open_v,
                'high' => (float) $row->high_v,
                'low' => (float) $row->low_v,
                'close' => (float) $row->close_v,
            ];
        }

        return $byBucket;
    }
}
