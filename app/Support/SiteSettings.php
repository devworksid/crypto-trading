<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Central place for site-wide config that admins can override from the
 * Settings pages. Any default below mirrors the content that was previously
 * hardcoded in the blade templates, so an untouched database keeps rendering
 * exactly what it did before — the overrides (stored as JSON in the settings
 * table) simply get deep-merged on top of these defaults at read time.
 */
class SiteSettings
{
    public static function all(): array
    {
        return Setting::allValues();
    }

    public static function landing(): array
    {
        return array_replace_recursive(self::landingDefaults(), self::json('landing_content'));
    }

    public static function sidebar(string $role): array
    {
        $role = in_array($role, ['admin', 'user'], true) ? $role : 'user';

        return array_replace_recursive(self::sidebarDefaults()[$role], self::json('sidebar_'.$role));
    }

    public static function json(string $key): array
    {
        $value = Setting::allValues()[$key] ?? null;

        if (is_array($value)) {
            return $value;
        }

        if (! $value) {
            return [];
        }

        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function landingDefaults(): array
    {
        return [
            'brand_name' => 'Nexora',
            'hero_badge' => 'Market aktif 24/7',
            'hero_title_1' => 'Trading Crypto,',
            'hero_title_2' => 'Dengan Kejelasan.',
            'hero_description' => 'Kelola wallet, verifikasi akun, dan mulai trading spot maupun fast trading — semua dalam satu platform dengan visualisasi market langsung dari TradingView.',
            'hero_primary_text' => 'Mulai Trading',
            'hero_secondary_text' => 'Jelajahi Pasar',
            'market_badge' => 'MARKET REAL-TIME',
            'market_title' => 'Pantau Pergerakan Market Secara Real-Time',
            'market_description' => 'Pantau pergerakan aset digital dengan visualisasi harga yang diperbarui secara real-time untuk membantu Anda memahami kondisi market sebelum mengambil keputusan trading.',
            'market_button' => 'Lihat Market',
            'features_badge' => 'FITUR PLATFORM',
            'features_title' => 'Semua yang dibutuhkan, dari satu tempat.',
            'features_description' => 'Dari verifikasi akun sampai eksekusi trading — dirancang agar setiap langkah terasa jelas dan terkendali.',
            'features' => [
                ['title' => 'Live Market', 'description' => 'Pantau pergerakan harga aset secara langsung melalui visualisasi TradingView.'],
                ['title' => 'Spot Trading', 'description' => 'Beli dan jual aset kripto langsung sesuai harga pasar saat ini.'],
                ['title' => 'Fast Trading', 'description' => 'Buka posisi dengan durasi yang Anda tentukan sendiri, hasil langsung terlihat.'],
                ['title' => 'Wallet', 'description' => 'Lihat saldo aset Anda dan kelola dalam satu tampilan terpusat.'],
                ['title' => 'Deposit & Withdraw', 'description' => 'Kirim dan tarik aset dengan jaringan pilihan Anda, terverifikasi oleh tim kami.'],
                ['title' => 'KYC Verification', 'description' => 'Verifikasi identitas untuk membuka akses penuh ke seluruh fitur trading.'],
            ],
            'why_title' => 'Dirancang untuk Pengalaman Trading yang Lebih Baik',
            'why_items' => [
                ['title' => 'Data Market Real-Time', 'description' => 'Pantau pergerakan harga aset digital dengan data yang diperbarui secara real-time.'],
                ['title' => 'Visualisasi Trading', 'description' => 'Pahami pergerakan market melalui chart yang jelas sebelum mengambil keputusan.'],
                ['title' => 'Wallet Terintegrasi', 'description' => 'Kelola saldo aset Anda dalam satu tampilan yang terhubung langsung dengan aktivitas trading.'],
                ['title' => 'Keamanan Akun', 'description' => 'Setiap akun melalui proses verifikasi untuk menjaga keamanan aktivitas trading Anda.'],
            ],
            'cta_title_1' => 'Siap Memulai Perjalanan',
            'cta_title_highlight' => 'Trading',
            'cta_title_2' => 'Anda?',
            'cta_subtitle' => 'Daftar sekarang dan lengkapi verifikasi akun untuk mulai trading.',
            'cta_primary_text' => 'Mulai Sekarang',
            'footer_description' => 'Platform trading crypto dengan visualisasi market real-time — pantau pasar, analisis pergerakan harga, dan kelola aktivitas trading dalam satu tempat.',
        ];
    }

    public static function sidebarDefaults(): array
    {
        $theme = [
            'background' => '#06142F',
            'border' => 'rgba(255, 255, 255, 0.1)',
            'section_title' => '#94a3b8',
            'text' => '#94a3b8',
            'icon' => '#64748b',
            'active_background' => 'rgba(255, 255, 255, 0.10)',
            'active_text' => '#FFFFFF',
        ];

        return [
            'admin' => [
                'theme' => $theme,
                'sections' => [
                    'main' => ['title' => 'Main', 'items' => ['dashboard' => ['label' => 'Dashboard', 'enabled' => true]]],
                    'management' => ['title' => 'Management', 'items' => ['users' => ['label' => 'Users', 'enabled' => true]]],
                    'finance' => ['title' => 'Finance', 'items' => [
                        'deposits' => ['label' => 'Deposits', 'enabled' => true],
                        'withdrawals' => ['label' => 'Withdrawals', 'enabled' => true],
                        'adjustment-history' => ['label' => 'Adjustment History', 'enabled' => true],
                        'payment-methods' => ['label' => 'Payment Methods', 'enabled' => true],
                    ]],
                    'compliance' => ['title' => 'Compliance', 'items' => ['kyc' => ['label' => 'KYC Verification', 'enabled' => true]]],
                    'support' => ['title' => 'Support', 'items' => ['chat' => ['label' => 'Customer Service', 'enabled' => true]]],
                    'trading' => ['title' => 'Trading', 'items' => ['fast-trades' => ['label' => 'Trading Control', 'enabled' => true]]],
                    'configuration' => ['title' => 'Configuration', 'items' => [
                        'settings' => ['label' => 'Settings', 'enabled' => true],
                        'sidebar' => ['label' => 'Sidebar', 'enabled' => true],
                    ]],
                ],
            ],
            'user' => [
                'theme' => $theme,
                'sections' => [
                    'main' => ['title' => 'Main', 'items' => ['dashboard' => ['label' => 'Dashboard', 'enabled' => true]]],
                    'trading' => ['title' => 'Trading', 'items' => [
                        'markets' => ['label' => 'Markets', 'enabled' => true],
                        'trade' => ['label' => 'Trading Spot', 'enabled' => true],
                        'fast-trading' => ['label' => 'Fast Trading', 'enabled' => true],
                    ]],
                    'portfolio' => ['title' => 'Portfolio', 'items' => [
                        'wallet' => ['label' => 'Wallet', 'enabled' => true],
                        'deposits' => ['label' => 'Deposits', 'enabled' => true],
                        'withdrawals' => ['label' => 'Withdrawals', 'enabled' => true],
                        'trade-history' => ['label' => 'Trade History', 'enabled' => true],
                    ]],
                    'account' => ['title' => 'Account', 'items' => [
                        'settings' => ['label' => 'Settings', 'enabled' => true],
                        'kyc' => ['label' => 'KYC Verification', 'enabled' => true],
                    ]],
                ],
            ],
        ];
    }
}