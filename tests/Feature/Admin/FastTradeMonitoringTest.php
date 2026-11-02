<?php

namespace Tests\Feature\Admin;

use App\Models\FastTrade;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FastTradeMonitoringTest extends TestCase
{
    use RefreshDatabase;

    private function makeFastTrade(User $user, array $overrides = []): FastTrade
    {
        return FastTrade::create(array_merge([
            'user_id' => $user->id,
            'pair' => 'BTC/USDT',
            'side' => 'up',
            'amount' => '100',
            'entry_price' => '60000',
            'duration_seconds' => 60,
            'payout_multiplier' => '1.8',
            'status' => 'active',
            'expires_at' => now()->addMinute(),
        ], $overrides));
    }

    public function test_guest_and_regular_user_cannot_access_trading_control(): void
    {
        $this->get('/admin/fast-trades')->assertRedirect('/login');

        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get('/admin/fast-trades')->assertForbidden();
    }

    public function test_admin_can_list_and_filter_fast_trades(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->makeFastTrade($user, ['status' => 'active']);
        $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'settled_at' => now()]);

        $response = $this->actingAs($admin)->get('/admin/fast-trades?status=active');

        $response->assertOk();
        $response->assertViewHas('fastTrades', fn ($trades) => $trades->total() === 1);
    }

    public function test_admin_can_view_fast_trade_detail(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $trade = $this->makeFastTrade($user);

        $response = $this->actingAs($admin)->get(route('admin.fast-trades.show', $trade));

        $response->assertOk();
        $response->assertSee($user->email);
        $response->assertSee('BTC/USDT');
    }

    public function test_active_or_lost_trade_detail_page_has_no_payout_actions(): void
    {
        // Settlement (win/lose/draw) is automatic/price-based; admin must
        // never be able to force a win/lose from this screen — the only
        // admin action anywhere on this page is confirming/denying an
        // already price-determined win's payout.
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $active = $this->makeFastTrade($user);
        $lost = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'lose', 'exit_price' => '58000', 'payout_amount' => '0', 'settled_at' => now()]);

        $this->actingAs($admin)->get(route('admin.fast-trades.show', $active))
            ->assertOk()->assertDontSee('form method="post"', false);

        $this->actingAs($admin)->get(route('admin.fast-trades.show', $lost))
            ->assertOk()->assertDontSee('form method="post"', false);
    }

    public function test_completed_or_rejected_win_payout_has_no_further_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $completed = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'completed', 'payout_confirmed_by' => $admin->id, 'payout_confirmed_at' => now(), 'settled_at' => now()]);
        $rejected = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'rejected', 'payout_confirmed_by' => $admin->id, 'payout_confirmed_at' => now(), 'payout_rejection_reason' => 'x', 'settled_at' => now()]);

        $this->actingAs($admin)->get(route('admin.fast-trades.show', $completed))
            ->assertOk()->assertDontSee('form method="post"', false);

        $this->actingAs($admin)->get(route('admin.fast-trades.show', $rejected))
            ->assertOk()->assertDontSee('form method="post"', false);
    }

    public function test_pending_win_payout_shows_confirmation_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'pending', 'settled_at' => now()]);

        $response = $this->actingAs($admin)->get(route('admin.fast-trades.show', $trade));

        $response->assertOk();
        $response->assertSee('Confirm &amp; Credit Payout', false);
        $response->assertSee('Reject Payout');
    }

    public function test_admin_can_confirm_pending_win_payout_via_http(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'pending', 'settled_at' => now()]);

        $response = $this->actingAs($admin)->post(route('admin.fast-trades.confirm-payout', $trade));

        $response->assertRedirect(route('admin.fast-trades.show', $trade));
        $this->assertSame('completed', $trade->fresh()->payout_status);
        $this->assertSame('180.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_admin_can_reject_pending_win_payout_via_http(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'pending', 'settled_at' => now()]);

        $response = $this->actingAs($admin)->post(route('admin.fast-trades.reject-payout', $trade), [
            'payout_rejection_reason' => 'Suspected exploit.',
        ]);

        $response->assertRedirect(route('admin.fast-trades.show', $trade));
        $this->assertSame('rejected', $trade->fresh()->payout_status);
        $this->assertSame('0.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_reject_payout_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'pending', 'settled_at' => now()]);

        $response = $this->actingAs($admin)->post(route('admin.fast-trades.reject-payout', $trade), []);

        $response->assertSessionHasErrors('payout_rejection_reason', null, 'rejectPayout');
        $this->assertSame('pending', $trade->fresh()->payout_status);
    }

    public function test_admin_cannot_confirm_an_already_processed_payout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'completed', 'payout_confirmed_by' => $admin->id, 'payout_confirmed_at' => now(), 'settled_at' => now()]);

        $response = $this->actingAs($admin)->post(route('admin.fast-trades.confirm-payout', $trade));

        $response->assertSessionHas('error', 'payout-not-pending');
    }

    public function test_regular_user_cannot_confirm_payouts(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $trade = $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'win', 'exit_price' => '65000', 'payout_amount' => '180', 'payout_status' => 'pending', 'settled_at' => now()]);

        $this->actingAs($user)->post(route('admin.fast-trades.confirm-payout', $trade))->assertForbidden();
    }

    public function test_user_detail_page_shows_fast_trading_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->makeFastTrade($user, ['status' => 'settled', 'result' => 'lose', 'exit_price' => '58000', 'settled_at' => now(), 'payout_amount' => '0']);

        $response = $this->actingAs($admin)->get(route('admin.users.show', $user));

        $response->assertOk();
        $response->assertSee('Fast Trading History');
        $response->assertSee('Lose');
    }

    public function test_admin_dashboard_recent_trades_includes_fast_trades(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $this->makeFastTrade($user);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewHas('recentTrades', fn ($trades) => $trades->contains(fn ($t) => $t['type'] === 'fast'));
    }
}
