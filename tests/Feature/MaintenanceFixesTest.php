<?php

namespace Tests\Feature;

use App\Contracts\MarketDataProvider;
use App\Models\Deposit;
use App\Models\FastTrade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\MarketData\IndodaxMarketDataProvider;
use App\Services\MarketData\MockMarketDataProvider;
use App\Services\Trading\FastTradingService;
use App\Services\Withdrawal\WithdrawalService;
use App\Support\WithdrawalPinGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Regression tests for the November 2026 maintenance fixes (ISU-03 to
 * ISU-14 in the maintenance issue list).
 */
class MaintenanceFixesTest extends TestCase
{
    use RefreshDatabase;

    private array $createdFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->createdFiles as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    private function storeFile(string $relative): string
    {
        $full = storage_path('app/public/'.$relative);
        File::ensureDirectoryExists(dirname($full));
        File::put($full, 'test-file');
        $this->createdFiles[] = $full;

        return $relative;
    }

    // ISU-03: path traversal on /files and /storage

    public function test_files_route_cannot_escape_the_public_storage_folder(): void
    {
        foreach (['/files/../../.env', '/files/..%2F..%2F.env', '/storage/../../.env', '/files/%2e%2e/%2e%2e/.env'] as $url) {
            // /storage/ is answered by Laravel's signed local-disk route (403),
            // /files/ by StorageFileController (404); neither may serve the file.
            $this->assertContains($this->get($url)->status(), [403, 404], $url);
        }
    }

    public function test_files_route_still_serves_public_uploads(): void
    {
        $path = $this->storeFile('logo/maintenance-test.png');

        $this->get('/files/'.$path)->assertOk();
    }

    // ISU-06: identity and money documents are not public

    public function test_private_uploads_are_not_served_publicly(): void
    {
        $path = $this->storeFile('kyc/1/maintenance-test.jpg');

        $this->get('/files/'.$path)->assertNotFound();
        $this->assertContains($this->get('/storage/'.$path)->status(), [403, 404]);
        $this->get('/secure-files/'.$path)->assertRedirect('/login');
    }

    public function test_secure_files_are_served_to_owner_and_admin_only(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $other = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        $path = $this->storeFile("deposits/{$owner->id}/maintenance-test.jpg");

        $deposit = Deposit::create([
            'user_id' => $owner->id, 'method' => 'crypto', 'asset' => 'USDT',
            'amount' => '100', 'status' => 'pending', 'proof_image' => $path,
        ]);

        $this->assertStringContainsString('/secure-files/', $deposit->proof_image_url);

        $this->actingAs($owner)->get('/secure-files/'.$path)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($other)->get('/secure-files/'.$path)->assertForbidden();
        $this->actingAs($admin)->get('/secure-files/'.$path)->assertOk();
    }

    // ISU-04: very small prices (SHIB)

    public function test_decimal_string_never_uses_scientific_notation(): void
    {
        $this->assertSame('0.00000471', decimal_string(0.00000471));
        $this->assertSame('0.00000471', decimal_string('4.71E-6'));
        $this->assertSame('65000.5', decimal_string('65000.5'));
    }

    public function test_fast_trade_opens_and_settles_on_a_shib_sized_price(): void
    {
        app()->instance(MarketDataProvider::class, new class extends MockMarketDataProvider
        {
            public function getQuote(string $symbol): ?array
            {
                return ['symbol' => $symbol, 'name' => $symbol, 'price' => 0.00000471, 'change_24h' => 0.0];
            }

            public function listSymbols(): array
            {
                return ['BTC', 'SHIB'];
            }
        });
        app()->forgetInstance(FastTradingService::class);

        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $trade = app(FastTradingService::class)->open($user, 'SHIB/USDT', 'up', '10', 60);
        $this->assertSame('0.00000471', $trade->entry_price);

        $trade->update(['entry_price' => '0.00000470', 'expires_at' => now()->subSeconds(5)]);

        $this->assertTrue(app(FastTradingService::class)->settle($trade->id));
        $this->assertSame('win', $trade->fresh()->result);
    }

    // ISU-05: withdrawal approval cannot be processed twice

    public function test_withdrawal_cannot_be_rejected_after_it_was_approved(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->create(['role' => 'admin']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '900']);
        $withdrawal = Withdrawal::create([
            'user_id' => $user->id, 'method' => 'crypto', 'asset' => 'USDT',
            'amount' => '100', 'destination' => 'addr', 'status' => 'pending',
        ]);

        $service = app(WithdrawalService::class);
        $stale = Withdrawal::find($withdrawal->id);

        $service->approve($withdrawal, $admin);

        // $stale still says 'pending' in memory, like a second admin tab.
        try {
            $service->reject($stale, $admin, 'double click');
            $this->fail('A processed withdrawal was rejected again.');
        } catch (ValidationException) {
        }

        $this->assertSame('approved', $withdrawal->fresh()->status);
        $this->assertSame('900.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    // ISU-07: security headers

    public function test_responses_carry_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('X-Powered-By');
    }

    // ISU-09: a dropped Indodax connection is handled per pair

    public function test_indodax_connection_error_is_handled_as_a_failed_pair(): void
    {
        Log::spy();
        Http::fake([
            'indodax.com/*' => fn () => throw new ConnectionException('cURL error 28: timed out'),
            '*' => Http::response([], 200),
        ]);

        app(IndodaxMarketDataProvider::class)->refresh();

        Log::shouldHaveReceived('warning')
            ->withArgs(fn ($message, $context = []) => $message === 'Indodax pair ticker failed.'
                && str_contains((string) ($context['error'] ?? ''), 'timed out'))
            ->atLeast()->once();
        Log::shouldNotHaveReceived('error', [
            \Mockery::on(fn ($message) => true),
            \Mockery::on(fn ($context) => str_contains((string) ($context['error'] ?? ''), 'successful')),
        ]);
    }

    // ISU-13: withdrawal PIN attempt limit

    public function test_withdrawal_pin_locks_after_repeated_wrong_attempts(): void
    {
        $user = User::factory()->create(['role' => 'user', 'withdrawal_password' => Hash::make('123456')]);
        RateLimiter::clear('withdrawal-pin:'.$user->id);

        for ($i = 0; $i < WithdrawalPinGuard::MAX_ATTEMPTS; $i++) {
            $this->assertFalse(WithdrawalPinGuard::check($user, '000000'));
        }

        $this->expectException(ValidationException::class);
        WithdrawalPinGuard::check($user, '123456');
    }

    // ISU-14: payout multiplier precision

    public function test_payout_multiplier_keeps_three_decimals(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $trade = FastTrade::create([
            'user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100',
            'entry_price' => '65000', 'duration_seconds' => 30, 'payout_multiplier' => 1.125,
            'status' => 'active', 'expires_at' => now()->addSeconds(30),
        ]);

        $this->assertSame('1.125', $trade->fresh()->payout_multiplier);
    }
}
