<?php

namespace App\Support;

/**
 * Deterministic per-symbol avatar colors so a coin looks the same on the
 * Markets list, Trade page, and anywhere else it's rendered.
 */
class CoinAvatar
{
    /**
     * @var array<string, array{bg: string, text: string}>
     */
    private const COLORS = [
        'BTC' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-600'],
        'ETH' => ['bg' => 'bg-indigo-50', 'text' => 'text-indigo-600'],
        'SOL' => ['bg' => 'bg-violet-50', 'text' => 'text-violet-600'],
        'SHIB' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600'],
        'XAU' => ['bg' => 'bg-yellow-50', 'text' => 'text-yellow-600'],
        'USDT' => ['bg' => 'bg-green-50', 'text' => 'text-green-600'],
    ];

    /**
     * @return array{bg: string, text: string}
     */
    public static function colors(string $symbol): array
    {
        return self::COLORS[strtoupper($symbol)] ?? ['bg' => 'bg-blue-50', 'text' => 'text-blue-600'];
    }
}
