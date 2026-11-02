<?php

namespace Tests\Feature;

use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Notifications\WithdrawalStatusUpdated;
use App\Services\Withdrawal\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private function userWithWallet(string $balance = '1000', ?string $withdrawalPassword = '123456'): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'kyc_status' => 'verified',
            'withdrawal_password' => $withdrawalPassword ? Hash::make($withdrawalPassword) : null,
        ]);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => $balance]);

        return $user;
    }

    public function test_guest_cannot_submit_withdrawal(): void
    {
        $this->post('/withdrawals', [])->assertRedirect('/login');
    }

    public function test_user_can_submit_withdrawal_and_balance_is_debited_immediately(): void
    {
        $user = $this->userWithWallet('1000');

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertRedirect('/withdrawals');
        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
        $this->assertDatabaseHas('withdrawals', ['user_id' => $user->id, 'amount' => '100.00000000', 'status' => 'pending']);
    }

    public function test_withdrawal_requires_correct_withdrawal_password(): void
    {
        $user = $this->userWithWallet('1000');

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '999999',
        ]);

        $response->assertSessionHasErrors('withdrawal_password');
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_withdrawal_blocked_when_no_withdrawal_password_set(): void
    {
        $user = $this->userWithWallet('1000', null);

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertSessionHasErrors('withdrawal_password');
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_withdrawal_rejected_when_balance_insufficient(): void
    {
        $user = $this->userWithWallet('10');

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertSessionHasErrors('amount');
        $this->assertSame('10.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_withdrawal_requires_verified_kyc_by_default(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified', 'withdrawal_password' => Hash::make('123456')]);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertRedirect(route('kyc.show'));
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_crypto_withdrawal_requires_network(): void
    {
        $user = $this->userWithWallet('1000');

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'amount' => '10',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertSessionHasErrors('network');
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_crypto_withdrawal_rejects_unknown_network(): void
    {
        $user = $this->userWithWallet('1000');

        $response = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'NOT_A_NETWORK',
            'amount' => '10',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ]);

        $response->assertSessionHasErrors('network');
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_bank_transfer_withdrawal_requires_account_name_and_stores_details(): void
    {
        $user = $this->userWithWallet('1000');

        $missingName = $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'bank_transfer',
            'network' => 'BCA',
            'amount' => '50',
            'destination' => '1234567890',
            'withdrawal_password' => '123456',
        ]);
        $missingName->assertSessionHasErrors('account_name');
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);

        $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'bank_transfer',
            'network' => 'BCA',
            'account_name' => 'Budi Santoso',
            'amount' => '50',
            'destination' => '1234567890',
            'withdrawal_password' => '123456',
        ])->assertRedirect('/withdrawals');

        $this->assertDatabaseHas('withdrawals', [
            'user_id' => $user->id,
            'method' => 'bank_transfer',
            'network' => 'BCA',
            'account_name' => 'Budi Santoso',
            'destination' => '1234567890',
            'status' => 'pending',
        ]);
        $this->assertSame('950.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_e_wallet_withdrawal_stores_provider_and_account_name(): void
    {
        $user = $this->userWithWallet('1000');

        $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'e_wallet',
            'network' => 'GoPay',
            'account_name' => 'Budi Santoso',
            'amount' => '25.5',
            'destination' => '081234567890',
            'withdrawal_password' => '123456',
        ])->assertRedirect('/withdrawals');

        $this->assertDatabaseHas('withdrawals', [
            'user_id' => $user->id,
            'method' => 'e_wallet',
            'network' => 'GoPay',
            'account_name' => 'Budi Santoso',
            'destination' => '081234567890',
            'status' => 'pending',
        ]);
    }

    public function test_ajax_submission_returns_json_success(): void
    {
        $user = $this->userWithWallet('1000');

        $this->actingAs($user)->postJson('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'withdrawal-submitted')
            ->assertJsonPath('message', 'Permintaan penarikan berhasil dikirim dan sedang menunggu persetujuan admin.');

        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_ajax_submission_reports_wrong_password_and_insufficient_balance_as_json_errors(): void
    {
        $user = $this->userWithWallet('10');

        $this->actingAs($user)->postJson('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '999999',
        ])->assertStatus(422)->assertJsonValidationErrors(['withdrawal_password']);

        $this->actingAs($user)->postJson('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'TRC20',
            'amount' => '100',
            'destination' => 'TAddress123',
            'withdrawal_password' => '123456',
        ])->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $this->assertSame('10.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_crypto_networks_fall_back_to_payment_method_chains_when_configured(): void
    {
        PaymentMethod::create(['type' => 'crypto', 'label' => 'USDT TRON', 'asset' => 'USDT', 'chain' => 'TRC20', 'address' => 'TAdmin...', 'is_active' => true]);

        $this->assertSame(['TRC20'], WithdrawalService::cryptoNetworks());

        $user = $this->userWithWallet('100');

        $this->actingAs($user)->post('/withdrawals', [
            'asset' => 'USDT',
            'method' => 'crypto',
            'network' => 'ERC20',
            'amount' => '10',
            'destination' => '0xabc',
            'withdrawal_password' => '123456',
        ])->assertSessionHasErrors('network');
    }

    public function test_admin_can_approve_pending_withdrawal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('1000');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/approve");

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));
        $this->assertSame('approved', $withdrawal->fresh()->status);
        // Approval doesn't touch balance again (already debited on submit).
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_admin_reject_refunds_balance_to_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/reject", [
            'rejection_reason' => 'Suspicious activity.',
        ]);

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));
        $this->assertSame('rejected', $withdrawal->fresh()->status);
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_approve_sends_approved_notification_to_user(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('1000');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/approve");

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));
        $this->assertSame('approved', $withdrawal->fresh()->status);

        Notification::assertSentTo($user, WithdrawalStatusUpdated::class, function ($notification) {
            return $notification->event === 'approved';
        });
    }

    public function test_admin_reject_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/reject", []);

        $response->assertSessionHasErrors('rejection_reason', null, 'rejectWithdrawal');
        $this->assertSame('pending', $withdrawal->fresh()->status);
    }

    public function test_admin_can_complete_an_approved_withdrawal_with_tx_hash(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create([
            'user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr',
            'status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/complete", [
            'tx_hash' => '0xabc123',
            'processing_notes' => 'Sent manually via Binance.',
        ]);

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));
        $this->assertSame('completed', $withdrawal->fresh()->status);
        $this->assertSame('0xabc123', $withdrawal->fresh()->tx_hash);
    }

    public function test_admin_cannot_complete_a_pending_withdrawal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/complete", ['tx_hash' => '0xabc']);

        $response->assertSessionHas('error', 'withdrawal-not-approved');
        $this->assertSame('pending', $withdrawal->fresh()->status);
    }

    public function test_admin_cannot_approve_already_processed_withdrawal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create([
            'user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr',
            'status' => 'rejected', 'reviewed_by' => $admin->id, 'reviewed_at' => now(), 'rejection_reason' => 'x',
        ]);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/approve");

        $response->assertSessionHas('error', 'withdrawal-already-processed');
        $this->assertSame('rejected', $withdrawal->fresh()->status);
    }

    public function test_user_can_set_withdrawal_password_when_none_set(): void
    {
        $user = User::factory()->create(['role' => 'user', 'withdrawal_password' => null]);

        $response = $this->actingAs($user)->put('/withdrawal-password', [
            'withdrawal_password' => '111222',
            'withdrawal_password_confirmation' => '111222',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('111222', $user->fresh()->withdrawal_password));
    }

    public function test_user_must_provide_current_withdrawal_password_to_change_it(): void
    {
        $user = User::factory()->create(['role' => 'user', 'withdrawal_password' => Hash::make('111111')]);

        $response = $this->actingAs($user)->put('/withdrawal-password', [
            'current_withdrawal_password' => '999999',
            'withdrawal_password' => '222222',
            'withdrawal_password_confirmation' => '222222',
        ]);

        $response->assertSessionHasErrors('current_withdrawal_password', null, 'updateWithdrawalPassword');
        $this->assertTrue(Hash::check('111111', $user->fresh()->withdrawal_password));
    }

    public function test_user_only_sees_their_own_withdrawals(): void
    {
        $userA = $this->userWithWallet();
        $userB = $this->userWithWallet();
        Withdrawal::create(['user_id' => $userB->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '1', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($userA)->get('/withdrawals');

        $response->assertOk();
        $response->assertViewHas('withdrawals', fn ($w) => $w->total() === 0);
    }

    public function test_complete_with_admin_message_and_proof_image_notifies_user(): void
    {
        Storage::fake('public');
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create([
            'user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr',
            'status' => 'approved', 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/complete", [
            'tx_hash' => '0xabc123',
            'admin_message' => 'Dana telah dikirim ke wallet Anda.',
            'proof_image' => UploadedFile::fake()->createWithContent('bukti.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')),
        ]);

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));

        $withdrawal = $withdrawal->fresh();
        $this->assertSame('completed', $withdrawal->status);
        $this->assertSame('Dana telah dikirim ke wallet Anda.', $withdrawal->admin_message);
        $this->assertNotNull($withdrawal->proof_image);
        Storage::disk('public')->assertExists($withdrawal->proof_image);

        Notification::assertSentTo($user, WithdrawalStatusUpdated::class, function ($notification) {
            return $notification->event === 'completed';
        });
    }

    public function test_reject_sends_rejected_notification_to_user(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = $this->userWithWallet('900');
        $withdrawal = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/withdrawals/{$withdrawal->id}/reject", [
            'rejection_reason' => 'Suspicious activity.',
        ]);

        $response->assertRedirect(route('admin.withdrawals.show', $withdrawal));
        $this->assertSame('rejected', $withdrawal->fresh()->status);

        Notification::assertSentTo($user, WithdrawalStatusUpdated::class, function ($notification) {
            return $notification->event === 'rejected';
        });

        Notification::assertNotSentTo($user, WithdrawalStatusUpdated::class, fn ($notification) => $notification->event === 'completed');
    }

    public function test_user_can_fetch_notifications_and_mark_all_read(): void
    {
        $user = $this->userWithWallet();
        $completed = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '100', 'destination' => 'addr', 'status' => 'completed']);
        $rejected = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '50', 'destination' => 'addr', 'status' => 'rejected']);
        $user->notify(new WithdrawalStatusUpdated($completed, 'completed'));
        $user->notify(new WithdrawalStatusUpdated($rejected, 'rejected'));

        $response = $this->actingAs($user)->getJson('/notifications');

        $response->assertOk()
            ->assertJsonStructure([
                'unread_count',
                'notifications' => [['id', 'event', 'title', 'message', 'has_proof_image', 'read', 'time']],
            ])
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(2, 'notifications');

        $readAll = $this->actingAs($user)->postJson('/notifications/read-all');

        $readAll->assertOk();
        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());

        $after = $this->actingAs($user)->getJson('/notifications');
        $after->assertOk()->assertJsonPath('unread_count', 0);
    }
}
