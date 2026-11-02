<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_cannot_access_user_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard')->assertForbidden();
    }

    public function test_user_dashboard_reflects_their_own_wallet_balances(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000.00000000']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0.01000000']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        // 0.01 BTC @ mock price 65000 = 650.00, plus 1000 USDT = 1650.00 total.
        $response->assertSee('1,650.00');
        $response->assertSee('1,000.00');
    }

    public function test_user_dashboard_shows_pending_deposits_and_withdrawals_count(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'status' => 'pending']);
        Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '50', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('pendingDeposits', fn ($deposits) => $deposits->count() === 1);
        $response->assertViewHas('pendingWithdrawals', fn ($withdrawals) => $withdrawals->count() === 1);
    }

    public function test_user_dashboard_does_not_leak_other_users_data(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);

        Wallet::create(['user_id' => $userA->id, 'asset' => 'USDT', 'balance' => '10.00000000']);
        Wallet::create(['user_id' => $userB->id, 'asset' => 'USDT', 'balance' => '999999.00000000']);

        $response = $this->actingAs($userA)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('999,999.00');
    }

    public function test_user_dashboard_lists_recent_settled_trades(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        Trade::create(['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'amount' => '0.01', 'price' => '65000', 'status' => 'completed']);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('recentSettledTrades', fn ($trades) => $trades->count() === 1);
    }
}
