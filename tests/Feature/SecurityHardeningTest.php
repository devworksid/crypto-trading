<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_access_admin_withdrawal_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin/withdrawals')->assertForbidden();
    }

    public function test_frozen_user_is_logged_out_and_blocked_from_every_new_user_route(): void
    {
        $user = User::factory()->create(['role' => 'user', 'account_status' => 'frozen']);

        foreach (['/dashboard', '/wallet', '/deposits', '/withdrawals', '/trades', '/market', '/fast-trading', '/kyc'] as $path) {
            $response = $this->actingAs($user)->get($path);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_deposit_form_amount_is_mass_assignment_safe(): void
    {
        // Only fillable/validated fields should ever reach the database row —
        // a malicious extra field like `status=approved` must be ignored.
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = PaymentMethod::create([
            'type' => 'crypto',
            'label' => 'USDT deposit',
            'asset' => 'USDT',
            'chain' => 'TRC20 (Tron Network)',
            'address' => 'test-address',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
            'status' => 'approved',
            'reviewed_by' => 999,
            'proof_image' => UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
        ]);

        $this->assertDatabaseHas('deposits', [
            'user_id' => $user->id,
            'status' => 'pending',
            'reviewed_by' => null,
        ]);
    }

    public function test_trade_store_always_operates_on_the_authenticated_user_not_a_supplied_id(): void
    {
        $attacker = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $victim = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Wallet::create(['user_id' => $attacker->id, 'asset' => 'USDT', 'balance' => '1000']);
        Wallet::create(['user_id' => $victim->id, 'asset' => 'USDT', 'balance' => '1000']);

        // There is no user_id field on the trade form; even if one is spoofed
        // in the request, TradingService::buy() is always called with
        // $request->user(), so it cannot affect another user's wallet.
        $this->actingAs($attacker)->post('/trade', [
            'pair' => 'BTC/USDT',
            'side' => 'buy',
            'amount' => '0.01',
            'user_id' => $victim->id,
        ]);

        $this->assertSame('1000.00000000', $victim->wallets()->where('asset', 'USDT')->first()->balance);
        $this->assertSame('350.00000000', $attacker->wallets()->where('asset', 'USDT')->first()->balance);
    }
}
