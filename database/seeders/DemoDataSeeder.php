<?php

namespace Database\Seeders;

use App\Models\AdjustmentHistory;
use App\Models\Deposit;
use App\Models\FastTrade;
use App\Models\KycSubmission;
use App\Models\Trade;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Realistic demo/QA data covering every status a reviewer needs to see:
 * account states, KYC states, deposit/withdrawal lifecycles, and fast-trade
 * outcomes. Safe to re-run (updateOrCreate throughout).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@gmail.com')->first();

        $verified = User::updateOrCreate(
            ['email' => 'demo.verified@example.com'],
            [
                'name' => 'Verified Demo User',
                'password' => Hash::make('password'),
                'withdrawal_password' => Hash::make('123456'),
                'role' => 'user',
                'kyc_status' => 'verified',
                'account_status' => 'active',
            ],
        );

        $frozen = User::updateOrCreate(
            ['email' => 'demo.frozen@example.com'],
            [
                'name' => 'Frozen Demo User',
                'password' => Hash::make('password'),
                'withdrawal_password' => Hash::make('123456'),
                'role' => 'user',
                'kyc_status' => 'verified',
                'account_status' => 'frozen',
            ],
        );

        $kycPending = User::updateOrCreate(
            ['email' => 'demo.kycpending@example.com'],
            [
                'name' => 'KYC Pending Demo User',
                'password' => Hash::make('password'),
                'role' => 'user',
                'kyc_status' => 'pending',
                'account_status' => 'active',
            ],
        );

        // --- Wallets -------------------------------------------------------
        foreach (['USDT' => 5000, 'BTC' => 0.15, 'ETH' => 2.5, 'SOL' => 20, 'SHIB' => 50_000_000] as $asset => $balance) {
            Wallet::updateOrCreate(['user_id' => $verified->id, 'asset' => $asset], ['balance' => $balance]);
        }
        Wallet::updateOrCreate(['user_id' => $frozen->id, 'asset' => 'USDT'], ['balance' => 250]);
        Wallet::updateOrCreate(['user_id' => $kycPending->id, 'asset' => 'USDT'], ['balance' => 100]);

        // --- KYC submissions -------------------------------------------------
        KycSubmission::updateOrCreate(
            ['user_id' => $verified->id, 'status' => 'verified'],
            ['name' => $verified->name, 'nationality' => 'Indonesia', 'id_number' => 'DEMO-0001', 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(10)],
        );
        KycSubmission::updateOrCreate(
            ['user_id' => $frozen->id, 'status' => 'verified'],
            ['name' => $frozen->name, 'nationality' => 'Indonesia', 'id_number' => 'DEMO-0002', 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(20)],
        );
        KycSubmission::updateOrCreate(
            ['user_id' => $kycPending->id, 'status' => 'pending'],
            ['name' => $kycPending->name, 'nationality' => 'Indonesia', 'id_number' => 'DEMO-0003'],
        );

        // --- Deposits: pending / approved / rejected ------------------------
        Deposit::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'pending'],
            ['method' => 'bank_transfer', 'amount' => 1000],
        );
        Deposit::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'approved'],
            ['method' => 'crypto', 'network' => 'TRC20', 'amount' => 2000, 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(5)],
        );
        Deposit::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'BTC', 'status' => 'rejected'],
            ['method' => 'crypto', 'network' => 'BTC', 'amount' => 0.02, 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(3), 'rejection_reason' => 'Proof of payment image was unreadable.'],
        );

        // --- Withdrawals: pending / approved / rejected / completed --------
        Withdrawal::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'pending'],
            ['method' => 'crypto', 'amount' => 200, 'destination' => 'TDemoAddressPending'],
        );
        Withdrawal::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'approved'],
            ['method' => 'crypto', 'amount' => 150, 'destination' => 'TDemoAddressApproved', 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(2)],
        );
        Withdrawal::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'rejected'],
            ['method' => 'crypto', 'amount' => 300, 'destination' => 'TDemoAddressRejected', 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(4), 'rejection_reason' => 'Destination address failed compliance check.'],
        );
        Withdrawal::updateOrCreate(
            ['user_id' => $verified->id, 'asset' => 'USDT', 'status' => 'completed'],
            ['method' => 'crypto', 'amount' => 400, 'destination' => 'TDemoAddressCompleted', 'reviewed_by' => $admin?->id, 'reviewed_at' => now()->subDays(6), 'tx_hash' => '0xdemo1234567890', 'processing_notes' => 'Sent manually via exchange.'],
        );

        // --- Spot trades -----------------------------------------------------
        Trade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'BTC/USDT', 'side' => 'buy', 'status' => 'completed'],
            ['amount' => 0.05, 'price' => 64000, 'fee' => 0, 'total' => 3200],
        );
        Trade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'ETH/USDT', 'side' => 'sell', 'status' => 'completed'],
            ['amount' => 0.8, 'price' => 3150, 'fee' => 0, 'total' => 2520],
        );
        Trade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'SOL/USDT', 'side' => 'buy', 'status' => 'completed'],
            ['amount' => 10, 'price' => 140, 'fee' => 0, 'total' => 1400],
        );

        // --- Fast trades: active / settled win / settled loss ---------------
        FastTrade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'BTC/USDT', 'status' => 'active'],
            ['side' => 'up', 'amount' => 50, 'entry_price' => 65000, 'duration_seconds' => 300, 'payout_multiplier' => 1.8, 'expires_at' => now()->addMinutes(5)],
        );
        FastTrade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'ETH/USDT', 'result' => 'win'],
            ['side' => 'up', 'amount' => 100, 'entry_price' => 3100, 'exit_price' => 3200, 'duration_seconds' => 60, 'payout_multiplier' => 1.8, 'payout_amount' => 180, 'status' => 'settled', 'expires_at' => now()->subHours(2), 'settled_at' => now()->subHours(2)],
        );
        FastTrade::updateOrCreate(
            ['user_id' => $verified->id, 'pair' => 'SOL/USDT', 'result' => 'lose'],
            ['side' => 'down', 'amount' => 75, 'entry_price' => 140, 'exit_price' => 145.5, 'duration_seconds' => 60, 'payout_multiplier' => 1.8, 'payout_amount' => 0, 'status' => 'settled', 'expires_at' => now()->subHours(3), 'settled_at' => now()->subHours(3)],
        );

        // --- One admin balance adjustment for realism ------------------------
        if ($admin) {
            $usdtWallet = Wallet::where('user_id', $verified->id)->where('asset', 'USDT')->first();

            if ($usdtWallet) {
                AdjustmentHistory::updateOrCreate(
                    ['user_id' => $verified->id, 'wallet_id' => $usdtWallet->id, 'reason' => 'Welcome bonus credit.'],
                    [
                        'admin_id' => $admin->id,
                        'asset' => 'USDT',
                        'type' => 'add',
                        'amount' => 100,
                        'balance_before' => $usdtWallet->balance,
                        'balance_after' => bcadd((string) $usdtWallet->balance, '100', 8),
                    ],
                );
            }
        }
    }
}
