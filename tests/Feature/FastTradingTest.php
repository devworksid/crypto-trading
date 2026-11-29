<?php

namespace Tests\Feature;

use App\Models\FastTrade;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Trading\FastTradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FastTradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_a_position_debits_stake_immediately(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = app(FastTradingService::class)->open($user, 'BTC/USDT', 'up', '100', 60);

        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
        $this->assertSame('active', $trade->status);
        $this->assertSame('65000.00000000', $trade->entry_price);
    }

    public function test_open_rejects_insufficient_balance(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '10']);

        $this->expectException(ValidationException::class);

        app(FastTradingService::class)->open($user, 'BTC/USDT', 'up', '100', 60);
    }

    public function test_open_rejects_invalid_duration(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $this->expectException(ValidationException::class);

        app(FastTradingService::class)->open($user, 'BTC/USDT', 'up', '100', 12345);
    }

    /**
 * Settlement must be decided by the market, never by our own connectivity.
 *
 * When getQuote() returns null at expiry (Binance unreachable, cache cold,
 * upstream blip) the old code substituted the entry price as the exit price.
 * That yields exit === entry, i.e. an automatic 'draw', i.e. an automatic
 * refund — so the outcome of a real-money position was decided by a network
 * hiccup rather than by the market. These tests pin the corrected policy:
 * retry while the price may still be recoverable, and refund rather than
 * decide someone's fate if it never comes back.
 */
public function test_settlement_defers_while_the_market_price_is_unavailable(): void
{
    $this->swapMarketData(new class extends \App\Services\MarketData\MockMarketDataProvider
    {
        public function getQuote(string $symbol): ?array
        {
            return null;
        }

        public function getPrice(string $symbol): ?float
        {
            return null;
        }
    });

    $user = User::factory()->create(['role' => 'user']);
    Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

    $trade = FastTrade::create([
        'user_id' => $user->id,
        'pair' => 'BTC/USDT',
        'side' => 'up',
        'amount' => '100',
        'entry_price' => '60000',
        'duration_seconds' => 60,
        'payout_multiplier' => '1.8',
        'status' => 'active',
        'expires_at' => now()->subSecond(),
    ]);

    app(FastTradingService::class)->settle($trade->id);

    $trade->refresh();

    $this->assertSame('active', $trade->status, 'Must stay active instead of being decided as a draw.');
    $this->assertNull($trade->result);
    $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
}

public function test_settlement_refunds_the_stake_when_the_price_never_comes_back(): void
{
    config(['fast_trading.settle_grace_seconds' => 300]);

    $this->swapMarketData(new class extends \App\Services\MarketData\MockMarketDataProvider
    {
        public function getQuote(string $symbol): ?array
        {
            return null;
        }

        public function getPrice(string $symbol): ?float
        {
            return null;
        }
    });

    $user = User::factory()->create(['role' => 'user']);
    Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

    $trade = FastTrade::create([
        'user_id' => $user->id,
        'pair' => 'BTC/USDT',
        'side' => 'up',
        'amount' => '100',
        'entry_price' => '60000',
        'duration_seconds' => 60,
        'payout_multiplier' => '1.8',
        'status' => 'active',
        // Well past the grace window: by now we owe the user an answer.
        'expires_at' => now()->subMinutes(30),
    ]);

    app(FastTradingService::class)->settle($trade->id);

    $trade->refresh();

    $this->assertSame('settled', $trade->status);
    $this->assertSame('draw', $trade->result);
    $this->assertSame('100.00000000', $trade->payout_amount);
    $this->assertSame(
        '1000.00000000',
        $user->wallets()->where('asset', 'USDT')->first()->balance,
        'A prolonged outage must refund the stake, never silently take it.'
    );
}

/**
 * Swaps in a provider that reports no quotes, then restores the real binding
 * so the rest of the test is unaffected.
 */
private function swapMarketData(\App\Contracts\MarketDataProvider $provider): void
{
    app()->instance(\App\Contracts\MarketDataProvider::class, $provider);
    app()->forgetInstance(\App\Services\Trading\FastTradingService::class);
}

public function test_settlement_marks_win_pending_confirmation_without_crediting_wallet_yet(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = FastTrade::create([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'up',
            'amount' => '100',
            'entry_price' => '60000', // below mock current price (65000) => price went up
            'duration_seconds' => 60,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->subSecond(),
        ]);

        app(FastTradingService::class)->settle($trade->id);

        $trade->refresh();
        $this->assertSame('settled', $trade->status);
        $this->assertSame('win', $trade->result);
        $this->assertSame('180.00000000', $trade->payout_amount);
        $this->assertSame('pending', $trade->payout_status);
        // The result (win) is final and price-determined, but the profit
        // isn't released to the wallet until an admin confirms it.
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_admin_confirm_payout_credits_wallet_and_marks_completed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '60000', 'exit_price' => '65000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
            'payout_amount' => '180', 'result' => 'win', 'payout_status' => 'pending',
            'status' => 'settled', 'expires_at' => now()->subMinute(), 'settled_at' => now(),
        ]);

        app(FastTradingService::class)->confirmPayout($trade, $admin);

        $trade->refresh();
        $this->assertSame('completed', $trade->payout_status);
        $this->assertSame($admin->id, $trade->payout_confirmed_by);
        $this->assertNotNull($trade->payout_confirmed_at);
        $this->assertSame('1180.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_admin_confirm_payout_is_idempotent_and_never_credits_twice(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '60000', 'exit_price' => '65000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
            'payout_amount' => '180', 'result' => 'win', 'payout_status' => 'pending',
            'status' => 'settled', 'expires_at' => now()->subMinute(), 'settled_at' => now(),
        ]);

        app(FastTradingService::class)->confirmPayout($trade, $admin);

        $this->expectException(ValidationException::class);
        app(FastTradingService::class)->confirmPayout($trade->fresh(), $admin);
    }

    public function test_admin_reject_payout_does_not_credit_wallet(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '60000', 'exit_price' => '65000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
            'payout_amount' => '180', 'result' => 'win', 'payout_status' => 'pending',
            'status' => 'settled', 'expires_at' => now()->subMinute(), 'settled_at' => now(),
        ]);

        app(FastTradingService::class)->rejectPayout($trade, $admin, 'Suspected exploit.');

        $trade->refresh();
        $this->assertSame('rejected', $trade->payout_status);
        $this->assertSame('Suspected exploit.', $trade->payout_rejection_reason);
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_settlement_results_in_loss_when_price_moved_the_wrong_direction(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

        $trade = FastTrade::create([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'down', // predicting price falls, but mock price (65000) is above entry
            'amount' => '100',
            'entry_price' => '60000',
            'duration_seconds' => 60,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->subSecond(),
        ]);

        app(FastTradingService::class)->settle($trade->id);

        $trade->refresh();
        $this->assertSame('lose', $trade->result);
        $this->assertSame('0.00000000', $trade->payout_amount);
        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_settlement_refunds_stake_on_exact_draw(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

        $trade = FastTrade::create([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'up',
            'amount' => '100',
            'entry_price' => '65000', // matches mock current price exactly
            'duration_seconds' => 60,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->subSecond(),
        ]);

        app(FastTradingService::class)->settle($trade->id);

        $trade->refresh();
        $this->assertSame('draw', $trade->result);
        $this->assertSame('100.00000000', $trade->payout_amount);
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_settle_is_a_noop_before_expiry(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

        $trade = FastTrade::create([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'up',
            'amount' => '100',
            'entry_price' => '60000',
            'duration_seconds' => 300,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->addMinutes(5),
        ]);

        app(FastTradingService::class)->settle($trade->id);

        $this->assertSame('active', $trade->fresh()->status);
    }

    public function test_settle_is_idempotent_and_never_marks_pending_twice(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

        $trade = FastTrade::create([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'up',
            'amount' => '100',
            'entry_price' => '60000',
            'duration_seconds' => 60,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->subSecond(),
        ]);

        app(FastTradingService::class)->settle($trade->id);
        app(FastTradingService::class)->settle($trade->id);
        app(FastTradingService::class)->settle($trade->id);

        $trade->refresh();
        $this->assertSame('win', $trade->result);
        $this->assertSame('pending', $trade->payout_status);
        // Repeated settle() calls must never touch the wallet — only a
        // single confirmPayout() call by an admin may credit it.
        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_http_open_position_requires_verified_kyc_by_default(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $response = $this->actingAs($user)->post('/fast-trading', [
            'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100', 'duration' => 60,
        ]);

        $response->assertRedirect(route('kyc.show'));
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_expired_positions_settle_automatically_when_page_is_visited(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);
        $trade = FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
            'status' => 'active', 'expires_at' => now()->subSecond(),
        ]);

        $this->actingAs($user)->get('/fast-trading')->assertOk();

        $this->assertSame('win', $trade->fresh()->result);
        $this->assertSame('pending', $trade->fresh()->payout_status);
        // Auto-settling on page visit determines the result but must never
        // release funds on its own — that still needs admin confirmation.
        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    /**
 * The countdown component relies on `status` here to avoid reload-looping while
 * a settlement is deferred. Pin the contract, plus ownership enforcement.
 */
public function test_status_endpoint_reports_live_trade_status(): void
{
    $user = User::factory()->create(['role' => 'user']);

    $active = FastTrade::create([
        'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
        'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
        'status' => 'active', 'expires_at' => now()->subMinute(),
    ]);

    $this->actingAs($user)->getJson(route('fast-trading.status', $active))
        ->assertOk()
        ->assertJson(['status' => 'active', 'result' => null]);

    $settled = FastTrade::create([
        'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'down', 'amount' => '100',
        'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
        'status' => 'settled', 'result' => 'lose', 'payout_amount' => '0',
        'payout_status' => 'none', 'exit_price' => '59000',
        'expires_at' => now()->subMinutes(5), 'settled_at' => now(),
    ]);

    $this->actingAs($user)->getJson(route('fast-trading.status', $settled))
        ->assertOk()
        ->assertJson([
            'status' => 'settled',
            'result' => 'lose',
            'payout_status' => 'none',
            'payout_amount' => 0,
        ]);
}

public function test_status_endpoint_forbids_reading_another_users_trade(): void
{
    $owner = User::factory()->create(['role' => 'user']);
    $other = User::factory()->create(['role' => 'user']);

    $trade = FastTrade::create([
        'user_id' => $owner->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
        'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
        'status' => 'active', 'expires_at' => now()->addMinute(),
    ]);

    $this->actingAs($other)
        ->getJson(route('fast-trading.status', $trade))
        ->assertForbidden();
}

/**
 * A user with many wins waiting on admin approval must not get an unbounded
 * stack of full tracker cards — each one is tall and polls the status endpoint,
 * so the column grew until the order ticket fell below the fold. Only the
 * configured number render inline; the rest move behind "Lihat semua".
 */
public function test_only_a_few_pending_payout_cards_render_inline(): void
{
    config(['fast_trading.payout_cards_visible' => 3]);

    $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
    Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '100']);

    foreach (range(1, 5) as $n) {
        FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '60000', 'exit_price' => '65000', 'duration_seconds' => 60,
            'payout_multiplier' => '1.8', 'status' => 'settled', 'result' => 'win',
            'payout_amount' => '180', 'payout_status' => 'pending',
            'expires_at' => now()->subMinute(), 'settled_at' => now()->subMinute(),
        ]);
    }

    $response = $this->actingAs($user)->get('/fast-trading');

    $response->assertOk();

    // Exactly 3 live tracker rows, not 5.
    $this->assertSame(
        3,
        substr_count($response->getContent(), 'x-data="payoutTracker('),
        'Expected exactly 3 inline payout rows.'
    );

    // The overflow is stated and reachable, and the running total is shown.
    $response->assertSee('Lihat semua');
    $response->assertSee('+2 proses lainnya');
    $response->assertSee('5 kemenangan menunggu verifikasi admin');

    // 5 wins x 180 payout each.
    $response->assertSee('+900 USDT');

    // The page itself no longer carries the full list (it is loaded when the
    // modal opens), so only the 3 inline rows' references are in the HTML…
    $this->assertSame(3, preg_match_all('/REF #\d{6}/', $response->getContent()));

    // …but nothing is hidden: the modal's endpoint lists every pending
    // payout, oldest included.
    $modal = $this->actingAs($user)->get('/fast-trading/payouts/pending')->assertOk();

    foreach (range(1, 5) as $n) {
        $modal->assertSee('REF #'.str_pad((string) $n, 6, '0', STR_PAD_LEFT));
    }
}

public function test_batched_status_endpoint_returns_only_own_trades(): void
{
    $user = User::factory()->create(['role' => 'user']);
    $other = User::factory()->create(['role' => 'user']);

    $mine = FastTrade::create([
        'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
        'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
        'status' => 'active', 'expires_at' => now()->addMinute(),
    ]);
    $theirs = FastTrade::create([
        'user_id' => $other->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
        'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8',
        'status' => 'active', 'expires_at' => now()->addMinute(),
    ]);

    $response = $this->actingAs($user)
        ->getJson("/fast-trading/statuses?ids={$mine->id},{$theirs->id},abc")
        ->assertOk();

    $this->assertSame([(string) $mine->id], array_map('strval', array_keys($response->json('trades'))));
    $response->assertJsonPath("trades.{$mine->id}.status", 'active');
}

public function test_no_overflow_footer_when_there_are_few_pending_payouts(): void
{
    config(['fast_trading.payout_cards_visible' => 3]);

    $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
    Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '100']);

    FastTrade::create([
        'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
        'entry_price' => '60000', 'exit_price' => '65000', 'duration_seconds' => 60,
        'payout_multiplier' => '1.8', 'status' => 'settled', 'result' => 'win',
        'payout_amount' => '180', 'payout_status' => 'pending',
        'expires_at' => now()->subMinute(), 'settled_at' => now()->subMinute(),
    ]);

    $response = $this->actingAs($user)->get('/fast-trading');

    $response->assertOk();
    $this->assertSame(1, substr_count($response->getContent(), 'x-data="payoutTracker('));
    $response->assertSee('+180 USDT');
    $response->assertDontSee('proses lainnya');
}

public function test_settle_all_expired_command_settles_across_users(): void
    {
        $u1 = User::factory()->create(['role' => 'user']);
        $u2 = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $u1->id, 'asset' => 'USDT', 'balance' => '900']);
        Wallet::create(['user_id' => $u2->id, 'asset' => 'USDT', 'balance' => '900']);

        FastTrade::create(['user_id' => $u1->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100', 'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8', 'status' => 'active', 'expires_at' => now()->subSecond()]);
        FastTrade::create(['user_id' => $u2->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100', 'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8', 'status' => 'active', 'expires_at' => now()->subSecond()]);

        $this->artisan('app:settle-fast-trades')
            ->expectsOutputToContain('Settled 2 fast trade(s).')
            ->assertExitCode(0);

        $this->assertSame('settled', FastTrade::where('user_id', $u1->id)->first()->status);
        $this->assertSame('settled', FastTrade::where('user_id', $u2->id)->first()->status);
    }

    /**
     * The scheduler must not report deferred positions as settled — that is
     * exactly the case where an operator needs to notice something is wrong.
     */
    public function test_settle_command_warns_when_positions_are_deferred(): void
    {
        $this->swapMarketData(new class extends \App\Services\MarketData\MockMarketDataProvider
        {
            public function getQuote(string $symbol): ?array
            {
                return null;
            }

            public function getPrice(string $symbol): ?float
            {
                return null;
            }
        });

        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);

        FastTrade::create(['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100', 'entry_price' => '60000', 'duration_seconds' => 60, 'payout_multiplier' => '1.8', 'status' => 'active', 'expires_at' => now()->subSecond()]);

        $this->artisan('app:settle-fast-trades')
            ->expectsOutputToContain('Settled 0 fast trade(s).')
            ->expectsOutputToContain('deferred')
            ->assertExitCode(0);

        $this->assertSame('active', FastTrade::where('user_id', $user->id)->first()->status);
    }
}
