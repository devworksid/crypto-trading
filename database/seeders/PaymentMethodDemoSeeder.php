<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

/**
 * Fake payment methods for local/QA testing of the admin Payment Methods
 * CRUD (create, edit, delete, active/inactive states, index sorting).
 *
 * Deliberately NOT called from DatabaseSeeder::run() — that chain also
 * seeds PaymentMethodSeeder, which holds the client's real custody wallet
 * addresses, and may run against non-local environments. Run this seeder
 * on its own, only where fake payment methods are actually wanted:
 *
 *   php artisan db:seed --class=PaymentMethodDemoSeeder
 *
 * All addresses/account numbers below are placeholders and receive
 * nothing — never real credentials or custody addresses. Safe to re-run
 * (updateOrCreate throughout, matched on type+label).
 */
class PaymentMethodDemoSeeder extends Seeder
{
    public function run(): void
    {
        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'label' => '[Demo] USDT (BEP20)'],
            [
                'asset' => 'USDT',
                'chain' => 'BEP20 (BNB Smart Chain) [Demo]',
                'address' => 'DEMO-BEP20-0000000000000000000000000000',
                'is_active' => true,
                'sort_order' => 101,
            ]
        );

        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'label' => '[Demo] Bitcoin (BTC) - Testnet'],
            [
                'asset' => 'BTC',
                'chain' => 'Bitcoin Testnet [Demo]',
                'address' => 'DEMO-BTC-TESTNET-0000000000000000',
                'is_active' => false,
                'sort_order' => 102,
            ]
        );

        PaymentMethod::updateOrCreate(
            ['type' => 'bank', 'label' => '[Demo] Bank Transfer - Contoh Sejahtera'],
            [
                'bank_name' => 'Bank Contoh Sejahtera',
                'account_number' => '0000-0000-0000 (demo)',
                'account_holder' => 'PT Contoh Demo Indonesia',
                'notes' => 'Data demo untuk keperluan testing, bukan rekening asli.',
                'is_active' => true,
                'sort_order' => 103,
            ]
        );

        PaymentMethod::updateOrCreate(
            ['type' => 'e_wallet', 'label' => '[Demo] E-Wallet - ContohPay'],
            [
                'bank_name' => 'ContohPay',
                'account_number' => '0812-0000-0000 (demo)',
                'account_holder' => 'Demo Merchant',
                'notes' => 'Contoh e-wallet nonaktif untuk menguji tampilan status di halaman index.',
                'is_active' => false,
                'sort_order' => 104,
            ]
        );
    }
}
