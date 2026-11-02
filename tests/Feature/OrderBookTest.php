<?php

namespace Tests\Feature;

use App\Services\MarketData\BinanceHostResolver;
use App\Services\MarketData\OrderBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The order book under the chart is real per-asset Binance depth. Two failure
 * modes are pinned here because both look fine in the UI:
 *
 *  - showing one asset's levels under another asset's chart, and
 *  - fabricating levels when the source has none.
 *
 * XAU is the standing example of the second case: it is quoted through
 * CoinGecko but is not listed on Binance, so it must report no book rather than
 * borrow BTC's.
 */
class OrderBookTest extends TestCase
{
    use RefreshDatabase;

    private function fakeBinanceDepth(): void
    {
        // data-api.binance.vision resolves first; answer the host probe and the
        // depth request so nothing escapes to the real network.
        Http::fake([
            'data-api.binance.vision/api/v3/ping' => Http::response([], 200),
            'data-api.binance.vision/api/v3/depth*' => Http::response([
                'lastUpdateId' => 1,
                'bids' => [['86500.00', '1.5'], ['86490.00', '2.0']],
                'asks' => [['86510.00', '1.0'], ['86520.00', '3.0']],
            ], 200),
            'api.binance.com/*' => Http::response([], 200),
        ]);
    }

    public function test_it_returns_bids_asks_and_pressure_for_the_requested_asset(): void
    {
        $this->fakeBinanceDepth();

        $book = app(OrderBookService::class)->get('BTC', 12);

        $this->assertSame('BTC', $book['symbol']);
        $this->assertSame('BTCUSDT', $book['pair']);
        $this->assertCount(2, $book['bids']);
        $this->assertCount(2, $book['asks']);

        // Best bid/ask first, as Binance orders them.
        $this->assertSame(86500.0, $book['bids'][0]['price']);
        $this->assertSame(86510.0, $book['asks'][0]['price']);

        // Depth value, not bare size: 86500*1.5 then +86490*2.
        $this->assertSame(129750.0, $book['bids'][0]['total']);
        $this->assertSame(302730.0, $book['bids'][1]['total']);

        $bid = 86500 * 1.5 + 86490 * 2.0;
        $ask = 86510 * 1.0 + 86520 * 3.0;

        $this->assertEqualsWithDelta($bid, $book['bidVolume'], 0.01);
        $this->assertEqualsWithDelta($ask, $book['askVolume'], 0.01);
        $this->assertEqualsWithDelta(
            round($bid / ($bid + $ask) * 100, 1),
            $book['bidPressure'],
            0.05
        );
        $this->assertEqualsWithDelta(100 - $book['bidPressure'], $book['askPressure'], 0.05);

        $this->assertSame(10.0, $book['spread']);
        $this->assertNotNull($book['spreadPct']);
    }

    public function test_unsupported_symbol_gets_no_book_instead_of_another_assets(): void
    {
        $this->fakeBinanceDepth();

        // XAU is quoted via CoinGecko but is not a Binance pair.
        $book = app(OrderBookService::class)->get('XAU', 12);

        $this->assertSame([], $book['bids']);
        $this->assertSame([], $book['asks']);
        $this->assertSame(0.0, $book['bidPressure']);
        $this->assertSame(0.0, $book['askPressure']);
        $this->assertNull($book['spread']);

        // The UI must be able to tell "not listed on Binance" (a fact about the
        // asset) from "could not reach Binance" (a network condition), or a
        // blip reads as "this asset cannot be traded".
        $this->assertFalse($book['supported']);
        $this->assertNull($book['error']);
    }

    public function test_upstream_failure_yields_no_levels_rather_than_invented_ones(): void
    {
        Http::fake([
            'data-api.binance.vision/api/v3/ping' => Http::response([], 200),
            'data-api.binance.vision/api/v3/depth*' => Http::response([], 500),
            'api.binance.com/*' => Http::response([], 500),
        ]);

        $book = app(OrderBookService::class)->get('ETH', 12);

        $this->assertSame([], $book['bids']);
        $this->assertSame([], $book['asks']);

        // A pair that exists but could not be fetched stays "supported", so the
        // panel reports a connection problem instead of a missing market.
        $this->assertTrue($book['supported']);
        $this->assertNotNull($book['error']);
    }

    public function test_a_dropped_request_keeps_the_previous_snapshot_marked_stale(): void
    {
        $fail = false;

        // One toggle rather than two Http::fake() calls: Laravel appends stubs
        // and matches first-hit-wins, so a later "fail everything" fake would
        // never fire behind the earlier "good depth" fake.
        Http::fake([
            '*/api/v3/ping' => Http::response([], 200),
            '*/api/v3/depth*' => function () use (&$fail) {
                if ($fail) {
                    return Http::response([], 500);
                }

                return Http::response([
                    'lastUpdateId' => 1,
                    'bids' => [['86500.00', '1.5']],
                    'asks' => [['86510.00', '1.0']],
                ], 200);
            },
        ]);

        $service = app(OrderBookService::class);

        $good = $service->get('SOL', 12);

        $this->assertCount(1, $good['bids']);
        $this->assertFalse($good['stale']);

        // Let the 2s fresh-cache entry expire so the next call really refetches.
        Cache::forget('market:binance:depth:SOLUSDT:12');

        $fail = true;

        $afterFailure = $service->get('SOL', 12);

        // Real levels survive the blip instead of vanishing.
        $this->assertCount(1, $afterFailure['bids']);
        $this->assertSame(86500.0, $afterFailure['bids'][0]['price']);
        $this->assertTrue($afterFailure['stale']);
        $this->assertNotNull($afterFailure['error']);
    }

    public function test_a_dead_host_is_dropped_so_the_next_poll_can_recover(): void
    {
        $depthAttempts = 0;

        Http::fake([
            '*/api/v3/ping' => Http::response([], 200),
            '*/api/v3/depth*' => function () use (&$depthAttempts) {
                $depthAttempts++;

                // First depth attempt fails, second succeeds: the memoised host
                // must be discarded on failure, otherwise the resolver keeps
                // handing back the same dead host for its full 5 minute TTL and
                // the panel can never recover without a manual cache flush.
                return $depthAttempts === 1
                    ? Http::response([], 500)
                    : Http::response([
                        'lastUpdateId' => 2,
                        'bids' => [['86500.00', '1.5']],
                        'asks' => [['86510.00', '1.0']],
                    ], 200);
            },
        ]);

        $service = app(OrderBookService::class);

        $service->get('BTC', 12);
        $this->assertNull(
            Cache::get(BinanceHostResolver::WORKING_HOST_KEY),
            'a host that fails a real request must not stay memoised'
        );

        Cache::forget('market:binance:depth:BTCUSDT:12');

        $recovered = $service->get('BTC', 12);

        $this->assertCount(1, $recovered['bids']);
        $this->assertFalse($recovered['stale']);
    }

    public function test_endpoint_is_per_symbol_and_never_cacheable(): void
    {
        $this->fakeBinanceDepth();

        $user = \App\Models\User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $btc = $this->actingAs($user)->getJson(route('market.order-book', ['symbol' => 'BTC', 'limit' => 12]));
        $btc->assertOk();
        $btc->assertJsonPath('order_book.symbol', 'BTC');
        $btc->assertJsonPath('order_book.pair', 'BTCUSDT');
        $this->assertNotEmpty($btc->json('order_book.bids'));

        $this->assertStringContainsString(
            'no-store',
            strtolower((string) $btc->headers->get('Cache-Control'))
        );

        // Switching assets must switch the book, not reuse the previous one.
        $xau = $this->actingAs($user)->getJson(route('market.order-book', ['symbol' => 'XAU']));
        $xau->assertOk();
        $xau->assertJsonPath('order_book.symbol', 'XAU');
        $this->assertSame([], $xau->json('order_book.bids'));
    }

    /**
 * The ladder animates only the levels that actually moved.
 *
 * The change-detection is pure client-side JS, so it is reproduced here in JS
 * against the same shape the server returns. A re-keyed :key is what lets the
 * CSS animation replay; without the counter in the key the first flash per
 * price would never fire again.
 */
public function test_ladder_animation_marks_only_levels_that_changed(): void
{
    $previous = null;
    // Tokens accumulate across polls rather than resetting, matching the JS.
    $tokens = ['bid' => [], 'ask' => []];
    $pulse = ['bid' => [], 'ask' => []];

    $track = function (array $book) use (&$previous, &$pulse, &$tokens): array {
        $entries = [];
        $fired = ['bid' => [], 'ask' => []];

        if ($previous !== null) {
            foreach ([['bid', $book['bids']], ['ask', $book['asks']]] as [$side, $levels]) {
                foreach ($levels as $level) {
                    $before = $previous[$side][$level['price']] ?? null;
                    $amount = (float) $level['amount'];
                    $added = $before === null ? $amount : $amount - (float) $before;

                    if ($before === null || $added > 0) {
                        $pulse[$side][$level['price']] = ($pulse[$side][$level['price']] ?? 0) + 1;
                        $fired[$side][$level['price']] = true;
                        $entries[] = ['side' => $side, 'price' => $level['price'], 'amount' => $added];
                    }
                }
            }
        }

        // Keep the accumulated token map, but only surface prices that moved on
        // this poll, so classes for older ticks are not left hanging on rows.
        $pulse = ['bid' => [], 'ask' => []];

        foreach ($fired as $side => $rows) {
            foreach (array_keys($rows) as $price) {
                $pulse[$side][$price] = $tokens[$side][$price] = ($tokens[$side][$price] ?? 0) + 1;
            }
        }

        $previous = [
            'bid' => array_column($book['bids'], 'amount', 'price'),
            'ask' => array_column($book['asks'], 'amount', 'price'),
        ];

        return $entries;
    };

    // First snapshot establishes the baseline and must stay silent, otherwise
    // opening the page fires a flash on all 24 rows at once.
    $this->assertSame([], $track([
        'bids' => [['price' => 100.0, 'amount' => 5.0]],
        'asks' => [['price' => 101.0, 'amount' => 2.0]],
    ]));
    $this->assertSame([], $pulse['bid'] + $pulse['ask']);

    // An order arrives on the bid side: only that price pulses.
    $entries = $track([
        'bids' => [['price' => 100.0, 'amount' => 8.5]],
        'asks' => [['price' => 101.0, 'amount' => 2.0]],
    ]);

    $this->assertCount(1, $entries);
    $this->assertSame('bid', $entries[0]['side']);
    $this->assertSame(100.0, $entries[0]['price']);
    $this->assertEqualsWithDelta(3.5, $entries[0]['amount'], 0.001);
    $this->assertArrayHasKey(100.0, $pulse['bid']);
    $this->assertArrayNotHasKey(101.0, $pulse['ask']);

    // A shrinking amount is a cancellation, not an arrival: nothing pulses.
    $this->assertSame([], $track([
        'bids' => [['price' => 100.0, 'amount' => 1.0]],
        'asks' => [['price' => 101.0, 'amount' => 2.0]],
    ]));

    // Repeated arrivals at the same price must keep incrementing the token,
    // otherwise the CSS animation only ever plays once per price.
    $track(['bids' => [['price' => 100.0, 'amount' => 2.0]], 'asks' => [['price' => 101.0, 'amount' => 2.0]]]);
    $this->assertSame(2, $pulse['bid'][100.0]);
}

public function test_fast_trading_page_embeds_the_order_book(): void
    {
        $this->fakeBinanceDepth();

        $user = \App\Models\User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);

        $response = $this->actingAs($user)->get('/fast-trading');

        $response->assertOk();
        $response->assertSee('Pembelian &amp; Penjualan', false);
        // The seeded book travels to the client as JSON so the panel has real
        // levels on first paint instead of flashing empty.
        $response->assertSee('BTCUSDT', false);

        // Motion assets: level flash, best-price pulse, depth-bar grow and the
        // latest-order tape. Asserted individually because a typo in one
        // keyframe name would silently disable just that effect.
        foreach ([
            'ob-flash-bid',
            'ob-flash-ask',
            'ob-top-pulse',
            'ob-bar-grow',
            'ob-tape-in',
        ] as $animation) {
            $response->assertSee($animation, false);
        }

        // The latest-order readout must be described as book activity, not as
        // trades: a growing bid is a waiting order, not a filled one.
        $response->assertSee('Order terbaru', false);
    }
}