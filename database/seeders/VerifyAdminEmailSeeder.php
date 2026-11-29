<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Carbon\Carbon;

class VerifyAdminEmailSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first();
        
        if ($admin) {
            $admin->email_verified_at = Carbon::now();
            $admin->save();
            
            $this->command->info('✅ Admin email has been verified!');
            $this->command->newLine();
            $this->command->info('📧 Email: admin@example.com');
            $this->command->info('✓ Email Verified At: ' . $admin->email_verified_at);
            $this->command->info('🔑 Password: password123');
            $this->command->newLine();
            $this->command->info('You can now login to admin panel!');
        } else {
            $this->command->error('❌ Admin user not found!');
        }
    }
}
