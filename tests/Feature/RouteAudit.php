<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** TEMPORARY route audit */
class RouteAudit extends TestCase
{
    use RefreshDatabase;

    /** Classes that are already dark and must stay that way. */
    private const ALREADY_DARK = [
        'bg-black', 'bg-black/60', 'bg-black/70', 'bg-black/85', 'hover:bg-black/80',
        'bg-slate-700', 'bg-slate-800', 'bg-slate-900', 'bg-slate-950', 'bg-slate-950/0',
        'bg-white/5', 'bg-white/10', 'bg-white/20', 'bg-white/25', 'bg-white/[0.03]',
        'bg-white/[0.06]', 'hover:bg-white/5', 'hover:bg-white/10', 'hover:bg-white/20',
        'hover:bg-white/40', 'hover:bg-white/[0.06]', 'bg-[#020817]', 'bg-[#0B1F41]',
        'bg-gradient-to-br', 'bg-gradient-to-r', 'bg-gradient-to-b', 'from-blue-50',
        'to-transparent', 'from-emerald-50', 'from-red-50', 'ring-slate-950',
        'shadow-black/40', 'shadow-black/20', 'shadow-blue-900/30', 'shadow-blue-900/40',
        'shadow-2xl', 'shadow-lg', 'shadow-xl', 'shadow-md', 'shadow-xs', 'shadow-sm',
        'border-black/10', 'border-white', 'border-white/10', 'border-white/15',
        'border-white/18', 'border-white/20', 'border-white/40', 'border-white/5',
        'border-t-white', 'border-b-2', 'border-t-2', 'border-t-blue-600', 'border-2',
        'border-4', 'divide-y', 'ring-1', 'ring-2', 'ring-inset',
        'text-white', 'text-white/30', 'text-white/40', 'text-white/50', 'text-white/55',
        'text-white/60', 'text-white/65', 'text-white/70', 'text-white/80', 'text-white/90',
        'text-[#66EFF2]', 'text-[#070B14]', 'text-slate-100', 'text-slate-200',
        'placeholder-white/30', 'focus:ring-white/70', 'focus:ring-white/20',
        'focus:ring-offset-[#070B14]', 'focus:ring-offset-slate-900',
        'focus:ring-offset-2', 'focus-visible:ring-red-500',
        'lg:bg-slate-900/10', 'lg:shadow-slate-900/10', 'group-hover:bg-slate-950/40',
        'hover:border-white/20', 'hover:text-white', 'focus:bg-white/[0.06]',
        'border-t-blue-600', 'last:border-0',
    ];

    /** A real colour utility: utility prefix + a light palette value. */
    private const LIGHT = '/^(bg|text|border|ring|divide|from|to|via|placeholder|shadow|outline|decoration|accent|caret)-((white|black)([\/\[\]0-9a-z.]+)?|(gray|slate|zinc|neutral|stone|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|red|orange)-[0-9]{2,3})(\/|\[)?/';

    private function covered(): array
    {
        $css = file_get_contents(resource_path('css/theme.css'));
        $bs = chr(92);

        preg_match_all(
            '/\[data-theme=\'dark\'\]' . '\s*\.((?:' . preg_quote($bs, '/') . '.|[^\s,{:])+)/',
            $css,
            $m
        );

        $rules = [];

        foreach ($m[1] as $t) {
            $rules[$t] = true;
            $rules[str_replace($bs, '', $t)] = true;
        }

        return $rules;
    }

    public function test_audit(): void
    {
        $covered = $this->covered();

        $user = User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
        $admin = User::factory()->create(['role' => 'admin', 'kyc_status' => 'verified']);

        $userRoutes = [
            'dashboard', 'kyc.show', 'wallet.index', 'deposits.index', 'market.index',
            'market.show', 'trades.index', 'withdrawals.index', 'fast-trading.index',
            'chat.show', 'notifications.index', 'settings.index',
        ];

        $adminRoutes = [
            'admin.dashboard', 'admin.users.index', 'admin.deposits.index', 'admin.kyc.index',
            'admin.withdrawals.index', 'admin.fast-trades.index', 'admin.adjustment-history.index',
            'admin.payment-methods.index', 'admin.chat.index', 'admin.notifications.index',
            'admin.settings.index',
        ];

        $counts = [];

        foreach ([['user', $user, $userRoutes], ['admin', $admin, $adminRoutes]] as [$who, $actor, $names]) {
            foreach ($names as $name) {
                try {
                    $url = route($name, $name === 'market.show' ? ['symbol' => 'BTC'] : []);
                    $html = $this->actingAs($actor)->get($url)->getContent();
                } catch (\Throwable $e) {
                    $counts["! $who/$name ERROR: ".substr($e->getMessage(), 0, 80)] = true;
                    continue;
                }

                // Every quoted string in the markup: class attributes, but also
                // the ternaries inside :class and the JS that swaps classes at
                // runtime, which a class-attribute-only scan misses.
                preg_match_all('/"([^"]*)"|\'([^\']*)\'/', $html, $q);

                foreach ($q[0] as $chunk) {
                    $chunk = trim($chunk, "\"'");

                    foreach (preg_split('/\s+/', $chunk) as $cls) {
                        // A class is only ever letters, digits and - _ [ ] # / . : %
// Everything from the first other character onwards is markup that rode
// along on the token (`bg-red-600"></span>`), so cut there.
                        $cls = preg_replace('/^([A-Za-z0-9_\-\[\]#\.\/:%]+).*/', '$1', $cls);

                        if ($cls === '' || ! preg_match(self::LIGHT, $cls)) {
                            continue;
                        }

                        if (isset($covered[$cls]) || isset($covered[str_replace('/', '\/', $cls)])) {
                            continue;
                        }

                        if (in_array($cls, self::ALREADY_DARK, true)) {
                            continue;
                        }

                        $counts[$cls] = true;
                    }
                }
            }
        }

        ksort($counts);

        fwrite(STDERR, "\n===== UNTHEMED ".count($counts)." =====\n");

        foreach (array_keys($counts) as $cls) {
            fwrite(STDERR, "  $cls\n");
        }

        $this->assertTrue(true);
    }
}
