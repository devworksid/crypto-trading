<?php

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Extra checks behind GET /up so an uptime monitor (ISU-12) sees more than
 * "PHP boots". Throwing here makes Laravel answer 500.
 *
 * The scheduler check matters because fast trades are settled by
 * schedule:run: if the cron line disappears the site still loads, but open
 * positions stop settling. The heartbeat is written by routes/console.php.
 *
 * Messages are shown on the public /up page, so they stay generic.
 */
class CheckApplicationHealth
{
    public const HEARTBEAT_KEY = 'health:scheduler-heartbeat';

    public const HEARTBEAT_MAX_AGE_SECONDS = 180;

    public function handle(DiagnosingHealth $event): void
    {
        try {
            DB::select('select 1');
        } catch (\Throwable $e) {
            throw new RuntimeException('Database tidak dapat dihubungi.', previous: $e);
        }

        if (! config('app.health_check_scheduler')) {
            return;
        }

        $beat = Cache::get(self::HEARTBEAT_KEY);

        if (! $beat || Carbon::parse($beat)->diffInSeconds(now()) > self::HEARTBEAT_MAX_AGE_SECONDS) {
            throw new RuntimeException('Scheduler (cron) tidak berjalan.');
        }
    }
}
