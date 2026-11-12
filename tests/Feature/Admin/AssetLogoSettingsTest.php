<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetLogoSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Uploads in these tests must not land in the real storage/app/public.
        Storage::fake('public');
    }

    public function test_admin_can_view_asset_logo_section_in_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee('Logo Aset Market');
        $response->assertSee('Pilih Gambar & Atur');
        $response->assertSee('Zoom');
        $response->assertSee('Miring');
        $response->assertSee('Ukuran Hasil');
        $response->assertSee('Terapkan');
        $response->assertSee('BTC');
        $response->assertSee('ETH');
        $response->assertSee('SOL');
        $response->assertSee('SHIB');
        $response->assertSee('XAU');
        $response->assertSee('USDT');
    }

    public function test_admin_can_upload_asset_logo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'app_name' => 'Nexora',
            'logo_size' => 32,
            'assets' => [
                'BTC' => UploadedFile::fake()->create('btc.png', 10, 'image/png'),
            ],
        ]);

        $response->assertRedirect(route('admin.settings.index'));

        $stored = Setting::where('key', 'asset_logo_BTC')->first();
        $this->assertNotNull($stored);
        Storage::disk('public')->assertExists($stored->value);
    }

    public function test_admin_can_remove_when_not_uploaded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'app_name' => 'Nexora',
            'logo_size' => 32,
        ]);

        $response->assertRedirect(route('admin.settings.index'));
        $this->assertNull(Setting::where('key', 'asset_logo_BTC')->first());
    }

    public function test_settings_page_uses_shared_editor_for_platform_logo_and_favicon(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee('window.logoEditor = function ()', false);
        $response->assertSee("openEditor('app_logo', 'Logo Platform', \$event)", false);
        $response->assertSee("openEditor('favicon', 'Favicon', \$event)", false);
        $response->assertSee('Ukuran Hasil');
    }

    public function test_admin_can_upload_platform_logo(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'app_name' => 'Nexora',
            'logo_size' => 32,
            'app_logo' => UploadedFile::fake()->create('logo.png', 10, 'image/png'),
        ]);

        $response->assertRedirect(route('admin.settings.index'));

        $stored = Setting::where('key', 'app_logo')->first();
        $this->assertNotNull($stored);
        Storage::disk('public')->assertExists($stored->value);
    }

    public function test_admin_can_upload_favicon(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->put(route('admin.settings.update'), [
            'app_name' => 'Nexora',
            'logo_size' => 32,
            'favicon' => UploadedFile::fake()->create('favicon.png', 10, 'image/png'),
        ]);

        $response->assertRedirect(route('admin.settings.index'));

        $stored = Setting::where('key', 'favicon')->first();
        $this->assertNotNull($stored);
        Storage::disk('public')->assertExists($stored->value);
    }
}
