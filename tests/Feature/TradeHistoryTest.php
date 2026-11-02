<?php

namespace Tests\Feature;

use App\Models\Trade;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TradeHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected(): void
    {
        $this->get('/trades')->assertRedirect('/login');
    }

    public function test_user_sees_only_their_own_trades(): void
    {
        $userA = User::factory()->create(['role' => 'user']);
        $userB = User::factory()->create(['role' => 'user']);
        Trade::create(['user_id' => $userA->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'amount' => '0.01', 'price' => '65000', 'status' => 'completed']);
        Trade::create(['user_id' => $userB->id, 'pair' => 'ETH/USDT', 'side' => 'buy', 'amount' => '1', 'price' => '3200', 'status' => 'completed']);

        $response = $this->actingAs($userA)->get('/trades');

        $response->assertOk();
        $response->assertViewHas('trades', fn ($trades) => $trades->total() === 1);
    }

    public function test_filter_by_side(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Trade::create(['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'amount' => '0.01', 'price' => '65000', 'status' => 'completed']);
        Trade::create(['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'sell', 'amount' => '0.01', 'price' => '65000', 'status' => 'completed']);

        $response = $this->actingAs($user)->get('/trades?side=sell');

        $response->assertOk();
        $response->assertViewHas('trades', fn ($trades) => $trades->total() === 1 && $trades->first()->side === 'sell');
    }

    public function test_filter_by_pair(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Trade::create(['user_id' => $user->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'amount' => '0.01', 'price' => '65000', 'status' => 'completed']);
        Trade::create(['user_id' => $user->id, 'pair' => 'ETH/USDT', 'side' => 'buy', 'amount' => '1', 'price' => '3200', 'status' => 'completed']);

        $response = $this->actingAs($user)->get('/trades?pair=ETH/USDT');

        $response->assertOk();
        $response->assertViewHas('trades', fn ($trades) => $trades->total() === 1);
    }
}
