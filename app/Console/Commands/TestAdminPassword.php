<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TestAdminPassword extends Command
{
    protected $signature = 'admin:test-password {email} {password}';
    protected $description = 'Test admin password validation';

    public function handle()
    {
        $email = $this->argument('email');
        $password = $this->argument('password');
        
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            $this->error("❌ User not found: {$email}");
            return 1;
        }
        
        $this->info("📧 Email: {$user->email}");
        $this->info("👤 Name: {$user->name}");
        $this->info("🔑 Role: {$user->role}");
        $this->info("📊 Account Status: {$user->account_status}");
        $this->newLine();
        
        if (Hash::check($password, $user->password)) {
            $this->info("✅ Password '{$password}' is VALID!");
        } else {
            $this->error("❌ Password '{$password}' is INVALID!");
            $this->newLine();
            $this->warn("Would you like to reset it? Run:");
            $this->line("php artisan db:seed --class=UpdateAdminPasswordSeeder");
        }
        
        return 0;
    }
}
