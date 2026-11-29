<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UpdateAllUsersPasswordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $newPassword = 'password123';
        $hashedPassword = Hash::make($newPassword);
        
        $users = User::whereIn('email', [
            'admin@example.com',
            'test@example.com',
            'demo.verified@example.com',
            'alex.trader@example.com',
            'sarah.crypto@example.com',
            'rian.investor@example.com',
            'dev.trader@example.com',
            'customer.test@example.com',
            'demo.frozen@example.com',
            'demo.kycpending@example.com',
        ])->get();
        
        $count = 0;
        foreach ($users as $user) {
            $user->password = $hashedPassword;
            $user->save();
            $count++;
            
            $this->command->line("✅ Updated: {$user->email}");
        }
        
        $this->command->newLine();
        $this->command->info("🎉 Successfully updated {$count} user passwords!");
        $this->command->info("🔑 New password for all users: {$newPassword}");
    }
}
