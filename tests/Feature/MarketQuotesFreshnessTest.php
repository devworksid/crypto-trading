<?php

namespace Tests\Feature;

use App\Contracts\MarketDataProvider;
use App\Models\FastTrade;
use App\Models\User;
use App\Models\Wallet;
use App\Services\MarketData\MockMarketDataProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression cover for the reported "market price gets stuck after opening a
 * position, so the second position opens against a frozen price" bug.
 *
 * Two things could produce that symptom, and both are pinned here:
 *
 *  1. The quotes endpoint serving a cached/stale body after the open POST, so
 *     the page kept rendering the pre-open price.
 *  2. The browser being allowed to cache the response at all. A live price
 *     endpoint must be uncacheable, otherwise an intermediary or a back/forward
 *     navigation can legitimately replay an old quote.
 */
class MarketQuotesFreshnessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Mock provider whose BTC price can be moved between assertions, so "did
     * the page see the new price" is testable without waiting on a real
     * market. Extends the existing mock so listSymbols()/getCandles() keep
     * working; only the BTC price becomes settable.
     */
    private function mutableProvider(): MarketDataProvider
    {
        $provider = new class extends MockMarketDataProvider
        {
            public ?float $btcOverride = null;

            public function setPrice(float $price): void
            {
                $this->btcOverride = $price;
            }

            public function getQuote(string $symbol): ?array
            {
                $quote = parent::getQuote($symbol);

                if ($quote && $this->btcOverride !== null && strtoupper($symbol) === 'BTC') {
                    $quote['price'] = $this->btcOverride;
                }

                return $quote;
            }
        };

        app()->instance(MarketDataProvider::class, $provider);
        app()->forgetInstance(\App\Services\Trading\FastTradingService::class);

        return $provider;
    }

    public function test_quotes_are_not_stale_after_opening_a_position(): void
    {
        $provider = $this->mutableProvider();

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        // --- open the FIRST position through the real HTTP endpoint ---
        $this->actingAs($user)->post('/fast-trading', [
            'pair' => 'BTC/USDT', 'side' => 'up', 'amount' => '100', 'duration' => 60,
        ])->assertRedirect(route('fast-trading.index'));

        $this->assertSame(1, FastTrade::where('user_id', $user->id)->count());

        // Price as the page sees it immediately after opening.
        $first = $this->actingAs($user)->getJson(route('market.quotes'));
        $first->assertOk();
        $priceAfterOpen = $this->priceOf($first->json('quotes'), 'BTC');

        $this->assertSame(65000.0, $priceAfterOpen, 'Quote right after open should be current.');

        // --- market moves while position #1 is running ---
        $provider->setPrice(66000.0);

        // --- the page must now see the NEW price, not the frozen one ---
        $second = $this->actingAs($user)->getJson(route('market.quotes'));
        $second->assertOk();
        $priceAfterMove = $this->priceOf($second->json('quotes'), 'BTC');

        $this->assertSame(66000.0, $priceAfterMove, 'Price must keep updating while a position is open.');
        $this->assertNotSame(
            $priceAfterOpen,
            $priceAfterMove,
            'Price was stuck after opening a position.'
        );

        // --- and the second position records the NEW price, not the old one ---
        $this->actingAs($user)->post('/fast-trading', [
            'pair' => 'BTC/USDT', 'side' => 'down', 'amount' => '100', 'duration' => 60,
        ])->assertRedirect(route('fast-trading.index'));

        $second_trade = FastTrade::where('user_id', $user->id)->orderByDesc('id')->first();

        $this->assertSame(2, FastTrade::where('user_id', $user->id)->count());
        $this->assertSame('66000.00000000', $second_trade->entry_price);
        $this->assertSame(
            '800.00000000',
            $user->wallets()->where('asset', 'USDT')->first()->balance,
            'Both stakes should be debited.'
        );
    }

    public function test_live_price_responses_are_never_cacheable(): void
    {
        $this->mutableProvider();

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        Wallet::create(['user_id' => $user->id, 'asset' => 'USDT', 'balance' => '1000']);

        foreach ([route('market.quotes'), route('market.quote', 'BTC')] as $url) {
            $response = $this->actingAs($user)->getJson($url);

            $response->assertOk();

            $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));

            $this->assertStringContainsString(
                'no-store',
                $cacheControl,
                "{$url} must not be stored by browsers or proxies."
            );
            $this->assertStringContainsString(
                'no-cache',
                $cacheControl,
                "{$url} must be revalidated before reuse."
            );
        }
    }

    private function priceOf(?array $quotes, string $symbol): float
    {
        foreach ($quotes ?? [] as $quote) {
            if (($quote['symbol'] ?? null) === $symbol) {
                return (float) $quote['price'];
            }
        }

        $this->fail("Symbol {$symbol} missing from quotes response.");
    }
}