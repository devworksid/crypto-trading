<?php

namespace Tests\Feature;

use App\Listeners\CheckApplicationHealth;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * GET /up is what the uptime monitor polls (ISU-12). It must fail when the
 * database is gone or cron has stopped running schedule:run.
 */
class HealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The health route rethrows in debug mode; production runs without it.
        config(['app.debug' => false]);
    }

    public function test_up_is_ok_without_scheduler_check(): void
    {
        config(['app.health_check_scheduler' => false]);

        $this->get('/up')->assertOk();
    }

    public function test_up_fails_when_scheduler_heartbeat_is_missing(): void
    {
        config(['app.health_check_scheduler' => true]);
        Cache::forget(CheckApplicationHealth::HEARTBEAT_KEY);

        $this->get('/up')->assertStatus(500);
    }

    public function test_up_fails_when_scheduler_heartbeat_is_stale(): void
    {
        config(['app.health_check_scheduler' => true]);
        Cache::put(CheckApplicationHealth::HEARTBEAT_KEY, now()->subMinutes(10)->toIso8601String());

        $this->get('/up')->assertStatus(500);
    }

    public function test_up_is_ok_with_fresh_heartbeat_from_the_scheduler(): void
    {
        config(['app.health_check_scheduler' => true]);
        Cache::forget(CheckApplicationHealth::HEARTBEAT_KEY);

        $heartbeat = collect(app(Schedule::class)->events())
            ->first(fn ($event) => $event->description === 'health:scheduler-heartbeat');
        $this->assertNotNull($heartbeat, 'heartbeat is not scheduled');
        $this->assertSame('* * * * *', $heartbeat->expression);

        $heartbeat->run($this->app);

        $this->get('/up')->assertOk();
    }

    public function test_up_fails_when_database_is_unreachable(): void
    {
        config(['app.health_check_scheduler' => false]);
        config(['database.connections.broken' => [
            'driver' => 'sqlite',
            'database' => '/nonexistent/dir/db.sqlite',
        ], 'database.default' => 'broken']);

        $this->get('/up')->assertStatus(500);
    }
}
