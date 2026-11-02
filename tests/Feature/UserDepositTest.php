<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserDepositTest extends TestCase
{
    use RefreshDatabase;

    private function fakeProof(): UploadedFile
    {
        // ->create() avoids the GD extension requirement of ->image() while
        // still satisfying the 'image' validation rule via the mime type.
        return UploadedFile::fake()->create('proof.jpg', 10, 'image/jpeg');
    }

    private function cryptoMethod(string $asset = 'USDT', string $chain = 'TRC20 (Tron Network)'): PaymentMethod
    {
        return PaymentMethod::create([
            'type' => 'crypto',
            'label' => "{$asset} deposit",
            'asset' => $asset,
            'chain' => $chain,
            'address' => 'test-address',
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_submit_deposit(): void
    {
        $this->post('/deposits', [])->assertRedirect('/login');
    }

    public function test_unverified_user_cannot_submit_deposit(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified']);
        $method = $this->cryptoMethod();

        $response = $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertRedirect(route('kyc.show'));
        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_user_can_submit_a_deposit_request(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();

        $response = $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertRedirect('/deposits');
        $this->assertDatabaseHas('deposits', [
            'user_id' => $user->id,
            'asset' => 'USDT',
            'network' => $method->chain,
            'status' => 'pending',
        ]);
    }

    public function test_deposit_without_proof_is_rejected(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();

        $response = $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
        ]);

        $response->assertSessionHasErrors('proof_image');
        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_submitting_a_deposit_does_not_touch_wallet_balance(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);

        $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $this->assertSame('0.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_deposit_amount_must_be_positive(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();

        $response = $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '0',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionHasErrors('amount');
    }

    public function test_bank_transfer_deposit_converts_fiat_amount_to_usdt(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'bank_transfer',
            'currency' => 'IDR',
            'sender_provider' => 'BCA',
            'amount' => '16300000', // 16,300,000 IDR at 16300/USDT = 1000 USDT
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertRedirect('/deposits');
        $this->assertDatabaseHas('deposits', [
            'user_id' => $user->id,
            'asset' => 'USDT',
            'amount' => '1000.00000000',
            'fiat_currency' => 'IDR',
            'fiat_amount' => '16300000.00',
            'sender_provider' => 'BCA',
            'status' => 'pending',
        ]);
    }

    public function test_bank_transfer_deposit_requires_sender_provider(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'bank_transfer',
            'currency' => 'IDR',
            'amount' => '100000',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionHasErrors('sender_provider');
        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_e_wallet_deposit_requires_sender_provider(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'e_wallet',
            'currency' => 'IDR',
            'amount' => '100000',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionHasErrors('sender_provider');
        $this->assertDatabaseCount('deposits', 0);
    }

    public function test_crypto_deposit_does_not_require_sender_provider(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'crypto',
            'network' => $method->id,
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionDoesntHaveErrors('sender_provider');
    }

    public function test_fiat_deposit_requires_a_supported_currency(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'e_wallet',
            'currency' => 'XYZ',
            'amount' => '100000',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionHasErrors('currency');
    }

    public function test_crypto_deposit_does_not_require_currency(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod('BTC', 'Bitcoin Network');

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'crypto',
            'network' => $method->id,
            'amount' => '0.01',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('deposits', [
            'user_id' => $user->id,
            'asset' => 'BTC',
            'network' => $method->chain,
            'fiat_currency' => null,
        ]);
    }

    public function test_crypto_deposit_rejects_an_inactive_payment_method(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $method = $this->cryptoMethod();
        $method->update(['is_active' => false]);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'crypto',
            'network' => $method->id,
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $response->assertSessionHasErrors('network');
    }

    public function test_admin_can_view_uploaded_proof_image_on_deposit_detail(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $admin = User::factory()->create(['role' => 'admin']);
        $method = $this->cryptoMethod();

        $this->actingAs($user)->post('/deposits', [
            'network' => $method->id,
            'method' => 'crypto',
            'amount' => '100',
            'proof_image' => $this->fakeProof(),
        ]);

        $deposit = Deposit::first();
        Storage::disk('public')->assertExists($deposit->proof_image);

        $response = $this->actingAs($admin)->get(route('admin.deposits.show', $deposit));

        $response->assertOk();
        $response->assertSee($deposit->proof_image_url, false);
    }

    public function test_user_only_sees_their_own_deposits(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        Deposit::create(['user_id' => $userB->id, 'method' => 'crypto', 'asset' => 'BTC', 'amount' => '1', 'status' => 'pending']);

        $response = $this->actingAs($userA)->get('/deposits');

        $response->assertOk();
        $response->assertViewHas('deposits', fn ($deposits) => $deposits->total() === 0);
    }

    public function test_admin_can_reject_pending_deposit_with_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $deposit = Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'BTC', 'amount' => '1', 'status' => 'pending']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0']);

        $response = $this->actingAs($admin)->post("/admin/deposits/{$deposit->id}/reject", [
            'rejection_reason' => 'Invalid proof of payment.',
        ]);

        $response->assertRedirect(route('admin.deposits.show', $deposit));
        $deposit->refresh();
        $this->assertSame('rejected', $deposit->status);
        $this->assertSame('Invalid proof of payment.', $deposit->rejection_reason);
        $this->assertSame($admin->id, $deposit->reviewed_by);
        // Balance must stay untouched on rejection.
        $this->assertSame('0.00000000', $user->wallets()->where('asset', 'BTC')->first()->balance);
    }

    public function test_admin_reject_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $deposit = Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'BTC', 'amount' => '1', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/deposits/{$deposit->id}/reject", []);

        $response->assertSessionHasErrors('rejection_reason', null, 'rejectDeposit');
        $this->assertSame('pending', $deposit->fresh()->status);
    }

    public function test_admin_cannot_reject_an_already_approved_deposit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $deposit = Deposit::create([
            'user_id' => $user->id,
            'method' => 'crypto',
            'asset' => 'BTC',
            'amount' => '1',
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/deposits/{$deposit->id}/reject", [
            'rejection_reason' => 'Too late.',
        ]);

        $response->assertRedirect(route('admin.deposits.show', $deposit));
        $response->assertSessionHas('error', 'deposit-already-processed');
        $this->assertSame('approved', $deposit->fresh()->status);
    }
}
