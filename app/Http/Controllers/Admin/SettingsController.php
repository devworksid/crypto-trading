<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Market assets whose logo/icon admins can override from Settings →
     * Pengaturan Umum → Aset. Matches the tradable symbols (config/market.php)
     * plus USDT, the universal settlement currency.
     *
     * @var array<string, string> symbol => display name
     */
    public const ASSETS = [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'SOL' => 'Solana',
        'SHIB' => 'Shiba Inu',
        'XAU' => 'Gold',
        'USDT' => 'Tether',
    ];

    public function index(): View
    {
        $settings = SiteSettings::all();
        $assets = [];

        foreach (self::ASSETS as $symbol => $name) {
            $assets[$symbol] = [
                'symbol' => $symbol,
                'name' => $name,
                'logo' => asset_logo_path($symbol),
            ];
        }

        return view('admin.settings.index', ['settings' => $settings, 'assets' => $assets, 'user' => request()->user()]);
    }

    public function sidebar(): View
    {
        return view('admin.settings.sidebar', [
            'roles' => [
                'admin' => sidebar_settings('admin'),
                'user' => sidebar_settings('user'),
            ],
        ]);
    }

    public function updateSidebar(Request $request)
    {
        $payload = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.admin.theme' => ['sometimes', 'array'],
            'roles.user.theme' => ['sometimes', 'array'],
            'roles.*.theme.*' => ['nullable', 'string', 'max:50'],
            'roles.*.sections.*.title' => ['nullable', 'string', 'max:60'],
            'roles.*.sections.*.items.*.label' => ['nullable', 'string', 'max:60'],
            'roles.*.sections.*.items.*.enabled' => ['nullable', 'in:0,1'],
        ]);

        foreach (['admin', 'user'] as $role) {
            if (! isset($payload['roles'][$role])) {
                continue;
            }

            $data = [
                'theme' => array_filter(
                    $payload['roles'][$role]['theme'] ?? [],
                    static fn ($value) => trim((string) $value) !== ''
                ),
                'sections' => [],
            ];

            foreach (($payload['roles'][$role]['sections'] ?? []) as $section => $sect) {
                $items = [];

                foreach (($sect['items'] ?? []) as $key => $item) {
                    $items[$key] = [
                        'label' => trim((string) ($item['label'] ?? '')),
                        'enabled' => filter_var($item['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    ];
                }

                $data['sections'][$section] = [
                    'title' => trim((string) ($sect['title'] ?? '')),
                    'items' => $items,
                ];
            }

            Setting::set('sidebar_'.$role, json_encode($data, JSON_UNESCAPED_SLASHES));
        }

        return redirect()->route('admin.settings.sidebar')->with('status', 'sidebar-updated');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:255'],
            'logo_size' => ['nullable', 'integer', 'min:16', 'max:160'],
            'app_logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp,gif,bmp', 'max:4096'],
            'favicon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp,gif,bmp,ico', 'max:2048'],
            'assets' => ['nullable', 'array'],
            'assets.*' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp,gif,bmp', 'max:4096'],
        ]);

        Setting::set('app_name', $validated['app_name']);
        Setting::set('logo_size', $validated['logo_size'] ?? 32);

        if ($request->hasFile('app_logo')) {
            $old = site_setting('app_logo');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            $path = $request->file('app_logo')->store('logo', 'public');
            Setting::set('app_logo', $path);
        }

        if ($request->hasFile('favicon')) {
            $old = site_setting('favicon');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            $path = $request->file('favicon')->store('logo', 'public');
            Setting::set('favicon', $path);
        }

        // Asset logos: for each uploaded file, delete the previous stored
        // logo (if any) and save the new one under the per-symbol setting key.
        foreach (self::ASSETS as $symbol => $name) {
            $file = $request->file("assets.{$symbol}");

            if (! $file) {
                continue;
            }

            $key = 'asset_logo_'.$symbol;
            $old = site_setting($key);
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            $path = $file->store('assets', 'public');
            Setting::set($key, $path);
        }

        return redirect()->route('admin.settings.index')->with('status', 'settings-updated');
    }

    public function profile(): View
    {
        return view('admin.settings.profile', ['user' => request()->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('admin.settings.profile')->with('status', 'profile-updated');
    }

    public function password(): View
    {
        return view('admin.settings.password');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $request->user()->update(['password' => bcrypt($validated['password'])]);

        return redirect()->route('admin.settings.password')->with('status', 'password-updated');
    }
}
