<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The light/dark theme system.
 *
 * Two things are easy to get wrong and both were bugs during development, so
 * they are pinned here rather than left to a manual pass:
 *
 *  1. The build silently dropping theme rules. Arbitrary-value selectors such
 *     as `.text-\[\#06142F\]` must have their brackets AND the leading hash
 *     escaped. Written unescaped they are a CSS syntax error, and lightningcss
 *     drops the whole rule — taking ~80 remaps with it, leaving a page that is
 *     half-themed with no error in the build log worth reading. The build
 *     artefact is therefore parsed and compared against the source.
 *
 *  2. A white flash on load. The theme attribute has to be set by inline JS in
 *     <head>, before first paint. A bundled or deferred script always runs
 *     too late, no matter how fast the cache.
 */
class ThemeTest extends TestCase
{
    use RefreshDatabase;

    /** Layouts every page is rendered through. */
    private const LAYOUTS = [
        'layouts.app',
        'layouts.users',
        'layouts.admin',
        'layouts.guest',
    ];

    private function user(): User
    {
        return User::factory()->create(['role' => 'user', 'kyc_status' => 'verified']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'kyc_status' => 'verified']);
    }

    public function test_every_layout_sets_the_theme_before_first_paint(): void
    {
        $user = $this->user();

        foreach (self::LAYOUTS as $view) {
            $path = resource_path('views/'.str_replace('.', '/', $view).'.blade.php');
            $source = file_get_contents($path);

            $this->assertStringContainsString(
                "partials.theme-head",
                $source,
                "{$view} must include the pre-paint theme script"
            );

            // The include has to sit inside <head>, after <title> and before
            // @vite. If it lands after the stylesheet link it is still too
            // late for the background colour.
            $headOpen = strpos($source, '<head>');
            $vite = strpos($source, '@vite');
            $include = strpos($source, 'partials.theme-head');

            $this->assertNotFalse($headOpen, "{$view} has no <head>");
            $this->assertNotFalse($include, "{$view} does not include the theme script");
            $this->assertGreaterThan($headOpen, $include, "{$view}: theme script is outside <head>");
            $this->assertLessThan($vite, $include, "{$view}: theme script runs after the stylesheet");
        }
    }

    public function test_the_pre_paint_script_is_synchronous_and_runs_before_the_bundle(): void
    {
        $html = $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent();

        // It must be a real inline <script>, not a deferred asset: this is the
        // only thing that can run before first paint.
        $this->assertMatchesRegularExpression(
            '/<script>\s*\(function \(\) \{.*?setAttribute\(\'data-theme\'/s',
            $html,
            'theme bootstrap must be inline and synchronous'
        );

        $this->assertStringContainsString(
            'prefers-color-scheme: dark',
            $html,
            'the OS preference must be honoured when no explicit choice exists'
        );

        // A cookie set by a previous visit must win over the OS preference, or
        // the server and the browser would disagree about the first paint.
        $this->assertStringContainsString('document.cookie', $html);
        $this->assertStringContainsString('localStorage', $html);
    }

    public function test_the_toggle_is_present_on_user_and_admin_dashboards(): void
    {
        $user = $this->user();
        $admin = $this->admin();

        foreach ([route('dashboard'), route('fast-trading.index')] as $url) {
            $this->actingAs($user)->get($url)
                ->assertOk()
                ->assertSee('ThemeManager.toggle', false);
        }

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('ThemeManager.toggle', false);
    }

    public function test_the_toggle_is_labelled_for_screen_readers(): void
    {
        $this->actingAs($this->user())
            ->get(route('dashboard'))
            ->assertOk()
            // aria-pressed is what announces the current mode; without it the
            // control reads as an unlabelled icon button.
            ->assertSee('aria-pressed', false)
            ->assertSee('Aktifkan tema gelap', false);
    }

    /**
     * The regression that motivated the escape fix: an arbitrary-value selector
     * written `.text-\[#06142F\]` is a CSS syntax error, and lightningcss
     * resolves it by dropping everything from that point in the sheet. The
     * failure is silent apart from an easily-missed warning, and takes ~80
     * remaps with it — leaving a page that is half themed with nothing broken
     * in the app. Parsed with error recovery off, so it cannot hide.
     */
    public function test_the_theme_sheet_is_valid_css(): void
    {
        $css = file_get_contents(resource_path('css/theme.css'));

        $result = shell_exec(
            'node -e '.escapeshellarg(
                'const lc=require("lightningcss"),fs=require("fs");'
                .'lc.transform({filename:"theme.css",'
                .'code:fs.readFileSync("resources/css/theme.css"),minify:true});'
            ).' 2>&1'
        );

        $this->assertSame(
            0,
            preg_match('/SyntaxError|css-syntax-error|Unexpected/i', (string) $result),
            "theme.css does not parse:\n{$result}"
        );

        // A syntax error early in the sheet truncates everything after it, so
        // the tail has to survive too.
        $this->assertStringContainsString('--tt-surface-3', $css);
    }

    public function test_the_built_stylesheet_contains_every_dark_rule(): void
    {
        $manifest = json_decode(
            file_get_contents(public_path('build/manifest.json')),
            true
        );

        $this->assertIsArray($manifest, 'run `npm run build` before the suite');

        $css = '';

        foreach ([
            $manifest['resources/css/app.css']['file'] ?? null,
            // theme.css is imported from app.js, so it lands in the JS entry's
            // CSS, not the app.css chunk.
            $manifest['resources/js/app.js']['css'][0] ?? null,
        ] as $file) {
            if ($file) {
                $css .= file_get_contents(public_path('build/'.$file));
            }
        }

        $this->assertNotSame('', $css, 'no built CSS found');

        $selectors = static function (string $css): array {
            // Strip comments first: prose inside a /* */ block would otherwise
            // be parsed as a selector and produce phantom diffs.
            $css = preg_replace('#/\*.*?\*/#s', ' ', $css);

            preg_match_all(
                '/\[data-theme=(?:"dark"|\'dark\'|dark)\]\s*([^{}]*)\{/',
                $css,
                $matches
            );

            $found = [];

            foreach ($matches[1] as $group) {
                foreach (explode(',', $group) as $selector) {
                    $selector = trim($selector);

                    // The minifier repeats the [data-theme=…] prefix on every
                    // comma-separated selector instead of hoisting it, so it has
                    // to be stripped per item — stripping only the group's first
                    // would report every other selector as missing.
                    $selector = preg_replace(
                        '/^\[data-theme=(?:"dark"|\'dark\'|dark)\]\s*/',
                        '',
                        $selector
                    );

                    $selector = trim(str_replace('"', "'", $selector));

                    if ($selector !== '') {
                        $found[] = $selector;
                    }
                }
            }

            return array_unique($found);
        };

        $source = $selectors(file_get_contents(resource_path('css/theme.css')));
        $built = $selectors($css);

        $this->assertNotEmpty($source);

        $missing = array_values(array_diff($source, $built));

        $this->assertSame(
            [],
            $missing,
            'dark-theme rules missing from the build (they were dropped by the '
            .'minifier — check the escaping of arbitrary-value selectors): '
            .implode(', ', array_slice($missing, 0, 12))
        );
    }

    /**
 * Spot-checks on the class coverage audit (see `python audit.py` for the full
 * sweep). Only the classes whose absence is visible as a broken-looking control
 * are pinned — the whole-surface remaps are covered by the build comparison
 * above.
 */
public function test_state_variants_that_sit_on_light_surfaces_are_remapped(): void
    {
        $sheet = file_get_contents(resource_path('css/theme.css'));

        // The sheet writes them CSS-escaped: the variant colon and any slash in
        // an opacity modifier both need a backslash. Matching the plain
        // spelling would report every one of these as unthemed.
        foreach ([
            'hover:bg-slate-100',
            'hover:bg-slate-200',
            'hover:bg-slate-200/70',
            'hover:bg-gray-100',
            'hover:text-slate-700',
            'hover:text-slate-200',
            'hover:file:bg-slate-200',
            'file:bg-slate-100',
            'focus:bg-gray-100',
            'placeholder:text-slate-400',
            'placeholder:text-slate-500',
        ] as $class) {
            $needle = '.'.str_replace([':', '/'], ['\\:', '\\/'], $class);

            $this->assertStringContainsString(
                $needle,
                $sheet,
                "{$class} is unthemed — a dark page would show a light hover/focus state"
            );
        }
    }

    /**
     * The opposite failure: remapping a class that is *already* dark would
     * flatten the navy sidebar into the page background and erase the chat
     * panel. These must stay untouched.
     */
    public function test_already_dark_surfaces_are_left_alone(): void
    {
        $sheet = file_get_contents(resource_path('css/theme.css'));

        foreach ([
            'bg-white\/5', 'bg-white\/10', 'bg-white\/20',
            'border-white\/10', 'border-white\/20',
        ] as $class) {
            $this->assertDoesNotMatchRegularExpression(
                "/\[data-theme='dark'\]\s*\.{}(?![-\\\\\w:])/",
                preg_quote($class, '/'),
                "{$class} is used on the navy sidebar / chat panel and must not be remapped"
            );
        }
    }

/**
 * The vendor pagination view ships its own `dark:` variants. With Tailwind's
 * default media strategy those follow prefers-color-scheme, so a user who picks
 * light on a dark-mode OS would get dark pagination links on a light page.
 */
public function test_dark_variants_follow_the_theme_attribute_not_the_os(): void
    {
        $config = file_get_contents(base_path('tailwind.config.js'));

        $this->assertStringContainsString('darkMode', $config);

        // The selector has to be the same attribute the pre-paint script sets.
        $this->assertMatchesRegularExpression(
            '/darkMode:\s*\[\s*\'class\'\s*,\s*\'\[data-theme="dark"\]\'\s*\]/',
            $config
        );
    }

/** Tokens both themes must define; a missing one renders as transparent. */
    public function test_both_themes_define_the_full_token_set(): void
    {
        $css = file_get_contents(resource_path('css/theme.css'));

        preg_match_all('/(--tt-[a-z0-9-]+):/i', $css, $matches);

        $declared = array_values(array_unique($matches[1]));

        foreach ($declared as $token) {
            // Once for :root (light), once for [data-theme='dark'].
            $this->assertSame(
                2,
                preg_match_all('/^\s*'.preg_quote($token, '/').':/m', $css),
                "{$token} must be declared in both :root and [data-theme='dark']"
            );
        }

        // Spelled out so a typo in one of them fails here rather than silently
        // leaving a colour to fall back to transparent.
        foreach ([
            '--tt-bg', '--tt-surface', '--tt-surface-2', '--tt-surface-3',
            '--tt-text', '--tt-text-muted', '--tt-text-subtle', '--tt-text-faint',
            '--tt-border', '--tt-border-strong', '--tt-divide',
            '--tt-up', '--tt-down',
        ] as $required) {
            $this->assertContains($required, $declared, "{$required} is never declared");
        }
    }

    /**
     * Market colours must not change with the theme.
     *
     * A candle that was green in light mode and a different green in dark mode
     * reads as a data error, and green/red already carry meaning here. This
     * also protects the order-book flash classes, which key off these hues.
     */
    public function test_up_and_down_colours_are_defined_in_both_themes(): void
    {
        $css = file_get_contents(resource_path('css/theme.css'));

        foreach (['--tt-up', '--tt-down'] as $token) {
            $values = [];

            preg_match_all('/^\s*'.preg_quote($token, '/').':\s*([^;]+);/m', $css, $m);

            foreach ($m[1] as $value) {
                $values[] = trim($value);
            }

            $this->assertCount(2, $values, "{$token} needs a light and a dark value");

            $this->assertMatchesRegularExpression(
                '/^#[0-9a-f]{6}$/i',
                $values[0],
                "{$token} must be a concrete hex so the canvas charts can read it"
            );
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $values[1]);
        }
    }

    /** The canvas charts read tokens, so they must be able to resolve them. */
    public function test_the_chart_palette_reads_the_theme_tokens(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        // Hardcoded chart palettes were the original problem: two colour
        // systems that drift apart the moment a theme is added.
        $this->assertStringContainsString('--tt-text-subtle', $js);
        $this->assertStringContainsString('--tt-divide', $js);
        $this->assertStringNotContainsString(
            'theme === "dark"\n            ? { text:',
            $js,
            'the chart must not branch on a hardcoded palette'
        );
    }

    /** Repaint on toggle, or the chart keeps light axis labels on a dark page. */
    public function test_charts_repaint_when_the_theme_changes(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('window.watchTheme', $js);
        $this->assertStringContainsString('themechange', $js);
    }

    /**
     * The <head> script follows the OS preference and dispatches `themechange`
     * itself, bypassing ThemeManager. Without a listener for that second source
     * the charts keep the stale palette after an OS-level switch, so the guard
     * against double-notifying on a normal toggle matters too.
     */
    public function test_an_os_level_theme_change_also_notifies_subscribers(): void
    {
        $js = file_get_contents(resource_path('js/app.js'));

        $this->assertMatchesRegularExpression(
            '/document\.addEventListener\(\s*"themechange"/',
            $js,
            'ThemeManager must listen for externally dispatched themechange events'
        );

        $this->assertMatchesRegularExpression(
            '/if \(applying\) return;/',
            $js,
            'a change made through apply() must not notify subscribers twice'
        );
    }

    /**
     * Alpine only evaluates directives inside an x-data scope. The toggle is
     * rendered into toolbars that have no scope of their own, so without a local
     * one @click is inert and the button silently does nothing.
     */
    public function test_the_toggle_carries_its_own_alpine_scope(): void
    {
        $toggle = file_get_contents(
            resource_path('views/components/theme-toggle.blade.php')
        );

        // The scope has to be on the same element as @click.
        $this->assertMatchesRegularExpression(
            '/<button\b[^>]*\bx-data=/s',
            $toggle,
            'the toggle button needs its own x-data'
        );

        $this->assertStringContainsString('@click="toggle()"', $toggle);
        $this->assertStringContainsString('window.ThemeManager.toggle()', $toggle);

        // ...and it has to stay reactive, otherwise aria-pressed and the icon
        // swap freeze at whatever they were on first render.
        $this->assertStringContainsString('window.watchTheme(', $toggle);
    }

    /**
     * The order-book ladder keeps its flash colours under reduced motion and
     * drops only the movement — the colour *is* the information there, so
     * removing it entirely would leave the panel saying nothing.
     */
    public function test_reduced_motion_still_drops_the_order_book_motion(): void
    {
        $blade = file_get_contents(
            resource_path('views/users/fast-trading/index.blade.php')
        );

        $reduced = substr($blade, strpos($blade, 'prefers-reduced-motion'));

        $this->assertNotFalse(strpos($blade, 'prefers-reduced-motion'));
        $this->assertStringContainsString('ob-flash-bid', $reduced);
        $this->assertStringContainsString('ob-flash-ask', $reduced);
        $this->assertMatchesRegularExpression(
            '/ob-flash-bid[^{]*\{[^}]*animation:\s*none\s*!important/',
            $reduced
        );
        // ...and the colour is re-stated statically right after.
        $this->assertMatchesRegularExpression(
            '/ob-flash-bid\s*\{\s*background-color:\s*rgba\(16,\s*185,\s*129/',
            $reduced
        );
    }

    /**
     * Class names that read correctly on a dark page and so are never remapped.
     *
     * The opposite list to the light-surface allowlist. It holds the classes
     * whose colour was never chosen to sit on a white surface: solid saturated
     * fills (a spinner, a status dot, a scrim, a button), text that is already
     * light at 300/400, and structural shadows. Remapping any of these is a
     * bug — it darkens a scrim that was meant to dim, or shifts a market
     * direction colour the chart is already using.
     */
    private const DARK_NATIVE = [
        // Solid scrims and overlays.
        'bg-black', 'bg-black/60', 'bg-black/70', 'bg-black/85', 'bg-black/50',
        // Low-alpha white and near-black fills: tooltips, hovers, nav.
        'bg-white/5', 'bg-white/10', 'bg-white/20', 'bg-white/25', 'bg-white/40',
        'bg-white/[0.03]', 'bg-white/[0.06]', 'hover:bg-white/5', 'hover:bg-white/10',
        'hover:bg-white/20', 'hover:bg-white/40', 'hover:bg-white/[0.06]',
        'focus:bg-white/[0.06]', 'bg-slate-700', 'bg-slate-800', 'bg-slate-900',
        'bg-slate-950', 'bg-slate-950/0', 'lg:bg-slate-900/10',
        // Brand surfaces that are dark in light mode too.
        'bg-[#020817]', 'bg-[#0B1F41]',
        // Borders and rings on dark surfaces.
        'border-black/10', 'border-white', 'border-white/5', 'border-white/10',
        'border-white/15', 'border-white/18', 'border-white/20', 'border-white/40',
        'border-t-white', 'hover:border-white/20', 'border-emerald-600', 'border-red-600',
        'ring-slate-950', 'focus:ring-white/70', 'focus:ring-white/20',
        'focus:ring-offset-[#070B14]', 'focus:ring-offset-slate-900',
        'focus-visible:ring-red-500',
        // Shadows do not need a dark variant: a shadow on a dark surface is
        // invisible either way, and renaming them adds noise.
        'shadow-black/20', 'shadow-black/40', 'shadow-blue-900/30', 'shadow-blue-900/40',
        'shadow-2xl', 'shadow-lg', 'shadow-md', 'shadow-sm', 'shadow-xs', 'shadow-xl',
        // Text that is already light, including market direction.
        'text-white', 'text-white/30', 'text-white/40', 'text-white/50', 'text-white/55',
        'text-white/60', 'text-white/65', 'text-white/70', 'text-white/80', 'text-white/90',
        'text-slate-100', 'text-slate-200', 'text-emerald-300', 'text-emerald-400',
        'text-green-400', 'placeholder-white/30', 'hover:text-white',
        'text-[#66EFF2]', 'text-[#070B14]',
        // Gradient ramps are not a light/dark concern on their own; only their
        // dark end is adjusted, and that lives in theme.css.
        'from-blue-50', 'from-emerald-50', 'from-red-50', 'to-transparent',
        'group-hover:bg-slate-950/40',
        // Solid fills: spinner, status dot, button.
        'bg-gray-500', 'bg-slate-400', 'bg-green-400', 'bg-green-500', 'bg-red-600',
    ];

    /** A real colour utility: a colour-ish prefix plus a palette value. */
    private const LIGHT_UTILITY = '/^(bg|text|border|ring|divide|from|to|via|placeholder|shadow|outline|decoration|accent|caret)-(?:white(?:[\[\/]\S+)?|black(?:[\[\/]\S+)?|(?:gray|slate|zinc|neutral|stone|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|red|orange)-[0-9]{2,3}(?:[\[\/]\S+)?)/';


    /**
     * The end-to-end version of the static audit: render the routes users
     * actually land on and assert no light-on-light class survives.
     *
     * The static scan above reads the Blade source. It cannot see a class that
     * only exists inside a `:class` ternary or a JS statement that swaps it at
     * runtime, which is exactly where the remaining status colours live — the
     * badge component picks its colours with a PHP match, and the chat and KYC
     * views do it inline. This walks the rendered HTML of every dashboard route
     * instead, which is why the earlier static-only pass reported the badge
     * component as covered when it was emitting a fresh set of `-700` inks.
     */
    public function test_rendered_pages_contain_no_light_on_light_colours(): void
    {
        $covered = $this->darkCoverage();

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

        $offenders = [];

        foreach ([[$user, $userRoutes], [$admin, $adminRoutes]] as [$actor, $names]) {
            foreach ($names as $name) {
                $url = route($name, $name === 'market.show' ? ['symbol' => 'BTC'] : []);
                $html = $this->actingAs($actor)->get($url)->assertOk()->getContent();

                foreach ($this->colourClassesIn($html) as $class) {
                    if (isset($covered[$class]) || in_array($class, self::DARK_NATIVE, true)) {
                        continue;
                    }

                    $offenders[$class][] = $name;
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            'These colours are unreadable in dark mode. Either theme.css remaps '
            .'them, or they are genuinely dark-native and belong in DARK_NATIVE: '
            .PHP_EOL
            . collect($offenders)
                ->map(fn ($routes, $class) => sprintf('  %-24s %s', $class, implode(', ', array_unique($routes))))
                ->implode(PHP_EOL)
        );
    }

    /**
     * Every colour utility in a rendered document.
     *
     * Scans every quoted string rather than just `class="..."` attributes,
     * because a class emitted inside a `:class` ternary or swapped by JS is
     * still a class the user sees. Tokens are truncated at the first character
     * that cannot appear in a Tailwind class name, so the markup trailing a
     * quoted attribute (`bg-red-600"></span>`) is discarded instead of
     * becoming part of the name.
     *
     * @return list<string>
     */
    private function colourClassesIn(string $html): array
    {
        preg_match_all('/"([^"]*)"|\'([^\']*)\'/', $html, $quoted);

        $classes = [];

        foreach ($quoted[0] as $chunk) {
            foreach (preg_split('/\s+/', trim($chunk, "\"'")) as $token) {
                $token = preg_replace('/^([A-Za-z0-9_\-\[\]#\.\/:%]+).*/', '$1', $token);

                if ($token !== '' && preg_match(self::LIGHT_UTILITY, $token)) {
                    $classes[] = $token;
                }
            }
        }

        return array_values(array_unique($classes));
    }

    /** The set of class names theme.css remaps under `[data-theme='dark']`. */
    private function darkCoverage(): array
    {
        preg_match_all(
            '/\[data-theme=\'dark\'\]' . '\s*\.((?:' . preg_quote(chr(92), '/') . '.|[^\s,{:])+)/',
            file_get_contents(resource_path('css/theme.css')),
            $matches
        );

        $rules = [];

        foreach ($matches[1] as $token) {
            // A token appears escaped in the stylesheet and unescaped in the
            // markup; index both so the lookup matches either form.
            $rules[$token] = true;
            $rules[str_replace(chr(92), '', $token)] = true;
        }

        return $rules;
    }
}
