<?php

namespace Tests\Feature\Auth;

use Database\Seeders\RestoreUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoredUsersLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RestoreUsersSeeder::class);
    }

    public function test_restored_admin_can_log_in_with_default_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@gmail.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_restored_user_can_log_in_with_default_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'bobby@gmail.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
