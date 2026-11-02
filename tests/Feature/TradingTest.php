<?php

namespace Tests\Feature;

use App\Contracts\MarketDataProvider;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Trading\TradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_market_buy_debits_quote_and_credits_base_atomically(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000.00000000']);

        $trade = app(TradingService::class)->buy($user, 'BTC/USDT', '0.01');

        // Mock BTC price is 65000, so 0.01 BTC costs 650 USDT.
        $this->assertSame('350.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
        $this->assertSame('0.01000000', $user->wallets()->where('asset', 'BTC')->first()->balance);
        $this->assertSame('completed', $trade->status);
        $this->assertSame('buy', $trade->side);
        $this->assertSame('650.00000000', $trade->total);
    }

    public function test_market_sell_debits_base_and_credits_quote(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '0']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0.05000000']);

        app(TradingService::class)->sell($user, 'BTC/USDT', '0.02');

        $this->assertSame('0.03000000', $user->wallets()->where('asset', 'BTC')->first()->balance);
        $this->assertSame('1300.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_buy_rejects_when_quote_balance_is_insufficient(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '10.00000000']);

        $this->expectException(ValidationException::class);

        app(TradingService::class)->buy($user, 'BTC/USDT', '0.01');
    }

    public function test_sell_rejects_when_base_balance_is_insufficient(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'BTC', 'balance' => '0.001']);

        $this->expectException(ValidationException::class);

        app(TradingService::class)->sell($user, 'BTC/USDT', '0.01');
    }

    public function test_rejects_unknown_market(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $this->expectException(ValidationException::class);

        app(TradingService::class)->buy($user, 'DOGE/USDT', '1');
    }

    public function test_rejects_zero_or_negative_amount(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $this->expectException(ValidationException::class);

        app(TradingService::class)->buy($user, 'BTC/USDT', '0');
    }

    public function test_mock_provider_returns_candles_for_known_symbol(): void
    {
        $candles = app(MarketDataProvider::class)->getCandles('BTC', '1h', 10);

        $this->assertCount(10, $candles);
        $this->assertArrayHasKey('open', $candles[0]);
        $this->assertArrayHasKey('close', $candles[0]);
    }

    public function test_mock_provider_returns_empty_candles_for_unknown_symbol(): void
    {
        $this->assertSame([], app(MarketDataProvider::class)->getCandles('DOGE', '1h', 10));
    }

    public function test_market_index_page_loads_for_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/market')->assertOk()->assertSee('BTC/USDT');
    }

    public function test_market_show_page_loads_for_known_symbol(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/market/BTC')->assertOk();
    }

    public function test_market_show_page_404_for_unknown_symbol(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/market/DOGE')->assertNotFound();
    }

    public function test_market_quotes_endpoint_returns_all_live_quotes(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->getJson('/market/quotes');

        $response->assertOk();
        $response->assertJsonStructure(['quotes' => [['symbol', 'price', 'change_24h', 'high_24h', 'low_24h', 'volume_24h']]]);
        $this->assertTrue(collect($response->json('quotes'))->contains(fn ($q) => $q['symbol'] === 'BTC'));
    }

    public function test_market_quotes_endpoint_requires_authentication(): void
    {
        $this->getJson('/market/quotes')->assertUnauthorized();
    }

    public function test_market_quote_endpoint_returns_single_symbol(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($user)->getJson('/market/BTC/quote');

        $response->assertOk();
        $response->assertJson(fn ($json) => $json->has('quote.price')->where('quote.symbol', 'BTC')->etc());
    }

    public function test_market_quote_endpoint_404_for_unknown_symbol(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->getJson('/market/DOGE/quote')->assertNotFound();
    }

    public function test_trade_requires_verified_kyc_by_default(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'unverified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $response = $this->actingAs($user)->post('/trade', [
            'pair' => 'BTC/USDT',
            'side' => 'buy',
            'amount' => '0.01',
        ]);

        $response->assertRedirect(route('kyc.show'));
        $this->assertSame('1000.00000000', $user->wallets()->where('asset', 'USDT')->first()->balance);
    }

    public function test_verified_user_can_execute_trade_via_http(): void
    {
        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        $response = $this->actingAs($user)->post('/trade', [
            'pair' => 'BTC/USDT',
            'side' => 'buy',
            'amount' => '0.01',
        ]);

        $response->assertRedirect(route('market.show', 'BTC'));
        $this->assertDatabaseHas('trades', ['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'buy']);
    }
}
