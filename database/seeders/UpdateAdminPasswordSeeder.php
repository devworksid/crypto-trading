<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UpdateAdminPasswordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        
        if ($admin) {
            $admin->password = Hash::make('password123');
            $admin->save();
            
            $this->command->info('✅ Admin password has been updated successfully!');
            $this->command->newLine();
            $this->command->info('📧 Email: admin@example.com');
            $this->command->info('🔑 New Password: password123');
        } else {
            $this->command->error('❌ Admin user not found!');
        }
    }
}
