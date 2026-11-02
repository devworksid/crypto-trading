<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/wallet')->assertRedirect('/login');
    }

    public function test_user_sees_their_own_portfolio_value(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '500.00000000']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'ETH', 'balance' => '1.00000000']);

        $response = $this->actingAs($user)->get('/wallet');

        $response->assertOk();
        // 1 ETH @ mock price 3200 + 500 USDT = 3700.00
        $response->assertSee('3,700.00');
    }

    public function test_transaction_history_combines_deposits_and_withdrawals(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'status' => 'approved']);
        Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '20', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($user)->get('/wallet');

        $response->assertOk();
        $response->assertViewHas('history', fn ($history) => $history->total() === 2);
    }

    public function test_asset_filter_narrows_history(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0']);
        Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'status' => 'approved']);
        Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'BTC', 'amount' => '0.01', 'status' => 'approved']);

        $response = $this->actingAs($user)->get('/wallet?asset=BTC');

        $response->assertOk();
        $response->assertViewHas('history', fn ($history) => $history->total() === 1);
    }

    public function test_wallet_page_does_not_leak_other_users_transactions(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $userA->id, 'asset' => 'USDT', 'balance' => '0']);
        Deposit::create(['user_id' => $userB->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '999999', 'status' => 'approved']);

        $response = $this->actingAs($userA)->get('/wallet');

        $response->assertOk();
        $response->assertViewHas('history', fn ($history) => $history->total() === 0);
    }

    public function test_wallet_value_endpoint_returns_live_portfolio_json(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '500.00000000']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'ETH', 'balance' => '1.00000000']);

        $response = $this->actingAs($user)->getJson('/wallet/value');

        $response->assertOk();
        $response->assertJsonStructure(['total_value', 'available_balance', 'holdings' => [['asset', 'balance', 'price', 'value', 'allocation']]]);
        // 1 ETH @ mock price 3200 + 500 USDT = 3700.00
        $this->assertEquals(3700.0, $response->json('total_value'));
    }

    public function test_wallet_value_endpoint_requires_authentication(): void
    {
        $this->getJson('/wallet/value')->assertUnauthorized();
    }

    public function test_wallet_value_endpoint_does_not_leak_other_users_balance(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $userA->id, 'asset' => 'USDT', 'balance' => '10']);
        Wallet::create(['user_id' => $userB->id, 'asset' => 'USDT', 'balance' => '999999']);

        $response = $this->actingAs($userA)->getJson('/wallet/value');

        $response->assertOk();
        $this->assertEquals(10.0, $response->json('total_value'));
    }
}
