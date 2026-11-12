<?php

namespace Tests\Feature;

use App\Models\Deposit;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Notifications\AdminEventNotification;
use App\Notifications\DepositStatusUpdated;
use App\Notifications\WithdrawalStatusUpdated;
use App\Services\Trading\FastTradingService;
use App\Services\Withdrawal\WithdrawalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Uploads in these tests must not land in the real storage/app/public.
        Storage::fake('public');
    }

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_deposit_approval_notifies_user_with_clickable_url(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        $deposit = Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '50', 'status' => 'pending']);

        $response = $this->actingAs($admin)->post("/admin/deposits/{$deposit->id}/approve");

        $response->assertRedirect(route('admin.deposits.show', $deposit));

        Notification::assertSentTo($user, DepositStatusUpdated::class, function ($notification) {
            return $notification->event === 'approved'
                && str_contains($notification->toArray($notification->deposit)['url'] ?? '', '/deposits');
        });
    }

    public function test_new_deposit_submission_alerts_admins(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->post('/deposits', [
            'method' => 'bank_transfer',
            'currency' => 'IDR',
            'sender_provider' => 'BCA',
            'amount' => '150000',
            'proof_image' => UploadedFile::fake()->createWithContent('bukti.png', base64_decode(self::PNG)),
        ]);

        $response->assertRedirect(route('deposits.index'));

        Notification::assertSentTo($admin, AdminEventNotification::class, fn ($n) => $n->toArray($admin)['title'] === 'Permintaan Deposit Baru');
    }

    public function test_new_withdrawal_request_alerts_admins(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create([
            'role' => 'user',
            'withdrawal_password' => Hash::make('123456'),
        ]);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '100']);

        app(WithdrawalService::class)->request($user, [
            'method' => 'crypto',
            'asset' => 'USDT',
            'amount' => '10',
            'destination' => 'addr',
            'withdrawal_password' => '123456',
        ]);

        Notification::assertSentTo($admin, AdminEventNotification::class, fn ($n) => $n->toArray($admin)['title'] === 'Permintaan Penarikan Baru');
    }

    public function test_new_fast_trade_alerts_admins(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '100']);

        app(FastTradingService::class)->open($user, 'BTC/USDT', 'up', '10', 60);

        Notification::assertSentTo($admin, AdminEventNotification::class, fn ($n) => $n->toArray($admin)['title'] === 'Trade Cepat Baru');
    }

    public function test_winning_fast_trade_asks_admins_for_payout_confirmation(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '100']);

        $service = app(FastTradingService::class);
        $trade = $service->open($user, 'BTC/USDT', 'up', '10', 60);

        // Mock market sits at 65000 — force a winning entry below it and an
        // already-expired position so settle() marks it as a win.
        $trade->update(['entry_price' => '60000', 'expires_at' => now()->subMinute()]);

        $service->settle($trade->id);

        Notification::assertSentTo(
            $admin,
            AdminEventNotification::class,
            fn ($n) => $n->toArray($admin)['title'] === 'Menunggu Konfirmasi Payout',
        );
    }

    public function test_user_clicking_one_notification_clears_only_that_alert(): void
    {
        // No Notification::fake() here — database notifications must actually
        // be persisted for the endpoints under test to see them.
        $user = User::factory()->create(['role' => 'user']);
        $a = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '1', 'destination' => 'addr', 'status' => 'completed']);
        $b = Withdrawal::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '2', 'destination' => 'addr', 'status' => 'rejected']);
        $user->notify(new WithdrawalStatusUpdated($a, 'completed'));
        $user->notify(new WithdrawalStatusUpdated($b, 'rejected'));

        $index = $this->actingAs($user)->getJson('/notifications')->assertOk();
        $payload = $index->json();
        $this->assertSame(2, $payload['unread_count']);

        $first = $payload['notifications'][0];
        $this->actingAs($user)->postJson($first['read_url'])->assertOk();

        $after = $this->actingAs($user)->getJson('/notifications')->assertOk();
        $this->assertSame(1, $after->json('unread_count'));
        $this->assertTrue(collect($after->json('notifications'))->firstWhere('id', $first['id'])['read']);
        $this->assertFalse(collect($after->json('notifications'))->first(fn ($i) => $i['id'] !== $first['id'])['read']);
    }

    public function test_admin_can_fetch_notifications_and_mark_all_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Deposit::create(['user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT', 'amount' => '5', 'status' => 'pending']);
        $this->actingAs($user)->post('/deposits', [
            'method' => 'bank_transfer',
            'currency' => 'IDR',
            'sender_provider' => 'BCA',
            'amount' => '75000',
            'proof_image' => UploadedFile::fake()->createWithContent('bukti.png', base64_decode(self::PNG)),
        ]);

        $index = $this->actingAs($admin)->getJson('/admin/notifications');
        $index->assertOk()->assertJsonPath('unread_count', 1);

        $this->actingAs($admin)->postJson('/admin/notifications/read-all')->assertOk();

        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }
}
