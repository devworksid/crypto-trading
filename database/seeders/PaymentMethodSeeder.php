<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

/**
 * Seeds the client's real custody wallet addresses (received 2026-08-22,
 * not placeholders). Verify every address character-by-character in the
 * admin Payment Methods panel before going live — a wrong address means
 * lost funds with no way to recover them.
 */
class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'asset' => 'BTC'],
            [
                'label' => 'Bitcoin (BTC)',
                'chain' => 'Bitcoin Network',
                'address' => 'bc1q4gtj20g6v0lfw7dj2creg5c6c7ammuzy56fmpg',
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'asset' => 'ETH'],
            [
                'label' => 'Ethereum (ETH)',
                'chain' => 'ERC20 (Ethereum Network)',
                'address' => '0x86a7519b21B468bc34401633318e9Cbd6eA540B6',
                'is_active' => true,
                'sort_order' => 2,
            ]
        );

        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'asset' => 'SOL'],
            [
                'label' => 'Solana (SOL)',
                'chain' => 'Solana Network',
                'address' => 'CpyK8GxGGcDLhm1GqTQFxDF7umKVqiPPRSXuLEYpZJsT',
                'is_active' => true,
                'sort_order' => 3,
            ]
        );

        // SHIB is an ERC20 token. Its address is NOT invented here: each entry
        // above carries its own client-supplied address and none is shared, so
        // the SHIB address comes from DEPOSIT_SHIB_ERC20_ADDRESS (.env, filled
        // in by the client) or is entered in the admin Payment Methods panel.
        // Without an address the entry is created INACTIVE, so the deposit
        // form never shows an empty address. An existing row (e.g. already
        // filled in via the admin panel) is never overwritten with nothing.
        $shibAddress = trim((string) config('services.deposit.shib_erc20_address', ''));
        $shib = PaymentMethod::firstOrNew(['type' => 'crypto', 'asset' => 'SHIB']);
        $shib->fill([
            'label' => 'Shiba Inu (SHIB)',
            'chain' => 'ERC20 (Ethereum Network)',
            'sort_order' => 4,
        ]);

        if ($shibAddress !== '') {
            $shib->address = $shibAddress;
            $shib->is_active = true;
        } elseif (! $shib->exists) {
            $shib->address = null;
            $shib->is_active = false;
        }

        $shib->save();

        PaymentMethod::updateOrCreate(
            ['type' => 'crypto', 'chain' => 'TRC20 (Tron Network)'],
            [
                'label' => 'USDT (TRC20 - Tron Network)',
                'asset' => 'USDT',
                'address' => 'TE3g1CXD92tsKq3tT7U7PQk13wtCESL5RW',
                'is_active' => true,
                'sort_order' => 5,
            ]
        );
    }
}
