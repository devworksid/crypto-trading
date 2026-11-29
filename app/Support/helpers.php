<?php

use App\Support\SiteSettings;

if (! function_exists('site_settings')) {
    /**
     * All settings as a cached key => value array (single 'settings:all' cache key).
     */
    function site_settings(): array
    {
        return SiteSettings::all();
    }
}

if (! function_exists('site_setting')) {
    /**
     * Read one plain-text setting with a fallback default.
     */
    function site_setting(string $key, mixed $default = null): mixed
    {
        $settings = site_settings();

        return $settings[$key] ?? $default;
    }
}

if (! function_exists('site_asset')) {
    /**
     * Resolve a stored setting that holds a public-disk file path, returning
     * null when nothing is stored so callers can fall back to a default.
     */
    function site_asset(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        return asset('files/'.$path);
    }
}

if (! function_exists('asset_logo')) {
    /**
     * Resolve the admin-uploaded logo for a market asset (e.g. "BTC"),
     * returning its public URL or null so the caller can fall back to the
     * built-in geometric mark.
     */
    function asset_logo(string $symbol): ?string
    {
        $path = site_setting('asset_logo_'.strtoupper($symbol));

        return isset($path) && $path !== '' ? site_asset($path) : null;
    }
}

if (! function_exists('asset_logo_path')) {
    /**
     * Resolve the stored public-disk path for an asset logo (used by the
     * admin panel so it can show which logo is currently saved).
     */
    function asset_logo_path(string $symbol): ?string
    {
        $path = site_setting('asset_logo_'.strtoupper($symbol));

        return $path ?: null;
    }
}

if (! function_exists('logo_size')) {
    /**
     * Displayed logo width in pixels (admin-configurable, clamped 16-160).
     * The image keeps its aspect ratio (height: auto), so the setting only
     * controls how large the navbar/sidebar logo is rendered.
     */
    function logo_size(): int
    {
        $size = filter_var(site_setting('logo_size', 32), FILTER_VALIDATE_INT);

        return min(max($size !== false ? $size : 32, 16), 160);
    }
}

if (! function_exists('decimal_string')) {
    /**
     * Plain decimal string for bcmath. A cast like (string) 0.00000471 gives
     * "4.71E-6", which bcmath rejects with a ValueError, so very cheap coins
     * (SHIB, PEPE) would break every trade and settlement that touches them.
     */
    function decimal_string(int|float|string $value, int $scale = 8): string
    {
        if (is_string($value) && preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            return $value;
        }

        return number_format((float) $value, $scale, '.', '');
    }
}

if (! function_exists('site_brand')) {
    /**
     * Brand name shown in the landing navbar, guest footer, page titles and
     * app logos. Controlled solely by the "Nama Platform" general setting
     * (app_name). Falls back to the application name from .env.
     */
    function site_brand(): string
    {
        $brand = site_setting('app_name');

        if (trim((string) $brand) !== '') {
            return (string) $brand;
        }

        return (string) config('app.name', 'Nexora');
    }
}

if (! function_exists('landing_settings')) {
    /**
     * Landing page content, defaults deep-merged with the JSON overrides.
     */
    function landing_settings(): array
    {
        return SiteSettings::landing();
    }
}

if (! function_exists('sidebar_settings')) {
    /**
     * Sidebar config (theme + section/item overrides) for a given role.
     */
    function sidebar_settings(string $role): array
    {
        return SiteSettings::sidebar($role);
    }
}

if (! function_exists('sidebar_theme')) {
    /**
     * Color palette applied to a role's sidebar via CSS variables.
     */
    function sidebar_theme(string $role): array
    {
        return sidebar_settings($role)['theme'] ?? [];
    }
}

if (! function_exists('sidebar_item')) {
    /**
     * Resolve one sidebar menu item: ['label' => string, 'enabled' => bool].
     */
    function sidebar_item(string $role, string $section, string $item, string $defaultLabel, bool $defaultEnabled = true): array
    {
        $settings = sidebar_settings($role);
        $itemConfig = $settings['sections'][$section]['items'][$item] ?? [];

        $enabled = array_key_exists('enabled', $itemConfig)
            ? filter_var($itemConfig['enabled'], FILTER_VALIDATE_BOOLEAN)
            : $defaultEnabled;

        $label = (isset($itemConfig['label']) && $itemConfig['label'] !== '')
            ? $itemConfig['label']
            : $defaultLabel;

        return ['label' => $label, 'enabled' => $enabled];
    }
}

if (! function_exists('sidebar_section_title')) {
    /**
     * Resolve one sidebar section title.
     */
    function sidebar_section_title(string $role, string $section, string $defaultTitle): string
    {
        $settings = sidebar_settings($role);
        $title = $settings['sections'][$section]['title'] ?? '';

        return $title !== '' ? $title : $defaultTitle;
    }
}

if (! function_exists('market_price_decimals')) {
    /**
     * Decimals for showing a USDT price/value: 2 from 1 up, otherwise enough
     * for ~4 significant digits (SHIB ~0.0000034 must never read "0.00").
     * Mirrors window.formatMarketPrice in layouts.users / layouts.admin.
     */
    function market_price_decimals(float|int|string|null $value): int
    {
        $abs = abs((float) $value);

        return ($abs > 0 && $abs < 1) ? min(10, (int) ceil(-log10($abs)) + 3) : 2;
    }
}

if (! function_exists('format_market_price')) {
    /**
     * Display-only formatting of a USDT price/value with dynamic decimals.
     */
    function format_market_price(float|int|string|null $value): string
    {
        $number = (float) $value;

        return number_format($number, market_price_decimals($number));
    }
}
