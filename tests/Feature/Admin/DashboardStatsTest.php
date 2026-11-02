<?php

namespace Tests\Feature\Admin;

use App\Models\Deposit;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_regular_user_cannot_access_admin_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_dashboard_shows_accurate_counts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        User::factory()->create(['role' => 'user', 'account_status' => 'active', 'kyc_status' => 'verified']);
        User::factory()->create(['role' => 'user', 'account_status' => 'frozen', 'kyc_status' => 'pending']);
        $u3 = User::factory()->create(['role' => 'user', 'account_status' => 'active', 'kyc_status' => 'unverified']);

        Wallet::create(['user_id' => $u3->id, 'asset' => 'USDT', 'balance' => '500']);
        Wallet::create(['user_id' => $u3->id, 'asset' => 'BTC', 'balance' => '0.1']);

        Deposit::create(['user_id' => $u3->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'status' => 'pending']);
        Withdrawal::create(['user_id' => $u3->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '10', 'destination' => 'a', 'status' => 'pending']);
        Trade::create(['user_id' => $u3->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'amount' => '0.01', 'price' => '65000', 'total' => '650', 'status' => 'completed']);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewHas('userStats', function ($stats) {
            return $stats['total'] === 3
                && $stats['active'] === 2
                && $stats['frozen'] === 1
                && $stats['kyc_pending'] === 1
                && $stats['kyc_verified'] === 1;
        });
        $response->assertViewHas('pendingDeposits', 1);
        $response->assertViewHas('pendingWithdrawals', 1);
        $response->assertViewHas('totalTrades', 1);
        // 500 USDT + 0.1 BTC * 65000 = 500 + 6500 = 7000
        $response->assertViewHas('totalAssetValue', 7000.0);
        $response->assertViewHas('totalTradingVolume', 650.0);
    }
}
