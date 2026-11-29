<?php

namespace Tests\Feature;

use App\Models\PortfolioSnapshot;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Wallet\PortfolioSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WalletChartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function snap(User $user, string $value, string $at): void
    {
        PortfolioSnapshot::create(['user_id' => $user->id, 'total_value' => $value, 'recorded_at' => Carbon::parse($at)]);
    }

    public function test_one_minute_range_aggregates_ohlc_per_minute(): void
    {
        // 2026-11-17 10:00:00 UTC == 17:00:00 WIB (app timezone).
        Carbon::setTestNow(Carbon::parse('2026-11-17 17:01:30', 'Asia/Jakarta'));
        $user = User::factory()->create(['role' => 'user']);

        $this->snap($user, '100', '2026-11-17 17:00:05');
        $this->snap($user, '105', '2026-11-17 17:00:20');
        $this->snap($user, '98', '2026-11-17 17:00:40');
        $this->snap($user, '101', '2026-11-17 17:00:55');
        $this->snap($user, '102', '2026-11-17 17:01:10');

        $result = app(PortfolioSnapshotService::class)->candles($user, '1M');

        $this->assertSame(60, $result['bucket_seconds']);
        $this->assertCount(2, $result['candles']);

        $base = Carbon::parse('2026-11-17 10:00:00', 'UTC')->getTimestamp();
        $this->assertSame(['time' => $base, 'open' => 100.0, 'high' => 105.0, 'low' => 98.0, 'close' => 101.0], $result['candles'][0]);
        // Next candle opens at the previous close.
        $this->assertSame(['time' => $base + 60, 'open' => 101.0, 'high' => 102.0, 'low' => 101.0, 'close' => 102.0], $result['candles'][1]);
    }

    public function test_empty_buckets_are_carried_forward_up_to_now(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 17:03:10', 'Asia/Jakarta'));
        $user = User::factory()->create(['role' => 'user']);

        $this->snap($user, '50', '2026-11-17 17:00:30');

        $candles = app(PortfolioSnapshotService::class)->candles($user, '1M')['candles'];

        $this->assertCount(4, $candles);
        $times = array_column($candles, 'time');
        $this->assertSame($times, array_values(array_unique($times)));
        $this->assertSame([60, 60, 60], array_map(fn ($a, $b) => $b - $a, array_slice($times, 0, -1), array_slice($times, 1)));
        foreach ($candles as $c) {
            $this->assertSame(50.0, $c['close']);
        }
    }

    public function test_range_buckets(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '10']);

        foreach (['1M' => 60, '5M' => 300, '15M' => 900, '1H' => 3600] as $range => $seconds) {
            $this->actingAs($user)
                ->getJson('/wallet/chart?range='.$range)
                ->assertOk()
                ->assertJsonPath('bucket_seconds', $seconds)
                ->assertJsonStructure(['bucket_seconds', 'candles', 'server_time']);
        }

        $this->actingAs($user)->getJson('/wallet/chart?range=ALL')->assertOk()->assertJsonPath('bucket_seconds', 60);
    }

    public function test_all_range_picks_a_bucket_that_fits_the_cap(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 12:00:00', 'Asia/Jakarta'));
        $user = User::factory()->create(['role' => 'user']);
        $this->snap($user, '10', '2026-11-07 12:00:00'); // 10 days ago

        $result = app(PortfolioSnapshotService::class)->candles($user, 'ALL');

        $this->assertSame(3600, $result['bucket_seconds']);
        $this->assertLessThanOrEqual(300, count($result['candles']));
    }

    public function test_invalid_range_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        foreach (['1m', '1D', '', 'foo'] as $range) {
            $this->actingAs($user)->getJson('/wallet/chart?range='.$range)->assertStatus(422);
        }
    }

    public function test_chart_only_reads_the_signed_in_users_snapshots(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-17 17:00:30', 'Asia/Jakarta'));
        $alice = User::factory()->create(['role' => 'user']);
        $bob = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $alice->id, 'asset' => 'USDT', 'balance' => '10']);
        $this->snap($bob, '999999', '2026-11-17 17:00:10');

        $response = $this->actingAs($alice)->getJson('/wallet/chart?range=1M&user_id='.$bob->id)->assertOk();

        foreach ($response->json('candles') as $c) {
            $this->assertNotEquals(999999.0, $c['high']);
        }
        $this->assertSame(10.0, (float) $response->json('candles.0.close'));
    }

    public function test_chart_requires_authentication(): void
    {
        $this->getJson('/wallet/chart?range=1M')->assertUnauthorized();
    }

    public function test_value_adds_server_time_and_records_throttled_snapshots(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '10']);

        $response = $this->actingAs($user)->getJson('/wallet/value')->assertOk();
        $response->assertJsonStructure(['total_value', 'available_balance', 'holdings', 'server_time']);
        $this->assertEqualsWithDelta(time(), $response->json('server_time'), 5);

        $this->actingAs($user)->getJson('/wallet/value')->assertOk();

        $this->assertSame(1, PortfolioSnapshot::where('user_id', $user->id)->count());
    }

    public function test_snapshot_command_records_users_with_wallets(): void
    {
        $holder = User::factory()->create(['role' => 'user']);
        User::factory()->create(['role' => 'user']); // no wallets
        Wallet::create(['user_id' => $holder->id, 'asset' => 'USDT', 'balance' => '12.5']);
        Wallet::create(['user_id' => $holder->id, 'asset' => 'BTC', 'balance' => '0.001']);

        $this->artisan('app:snapshot-portfolios')->assertExitCode(0);

        $this->assertSame(1, PortfolioSnapshot::count());
        // Mock BTC price is 65000 → 12.5 + 65.
        $this->assertSame('77.50000000', PortfolioSnapshot::first()->total_value);
    }

    public function test_old_snapshots_are_prunable(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->snap($user, '1', now()->subDays(40)->toDateTimeString());
        $this->snap($user, '2', now()->subDays(1)->toDateTimeString());

        $this->artisan('model:prune', ['--model' => [PortfolioSnapshot::class]])->assertExitCode(0);

        $this->assertSame(['2.00000000'], PortfolioSnapshot::pluck('total_value')->all());
    }

    public function test_wallet_page_renders_chart_controls(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/wallet')
            ->assertOk()
            ->assertSee('Candle')
            ->assertSee('15M')
            ->assertDontSee('data points');
    }
}
