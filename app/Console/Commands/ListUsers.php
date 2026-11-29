<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;

class ListUsers extends Command
{
    protected $signature = 'users:list';
    protected $description = 'List all users in the database';

    public function handle()
    {
        $users = User::orderBy('id')->get();
        
        $this->info('📊 Total Users: ' . $users->count());
        $this->newLine();
        
        $headers = ['ID', 'Name', 'Email', 'Role', 'Email Verified', 'KYC Status', 'Account Status'];
        $rows = [];
        
        foreach ($users as $user) {
            $rows[] = [
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $user->email_verified_at ? '✅ Yes' : '❌ No',
                $user->kyc_status,
                $user->account_status,
            ];
        }
        
        $this->table($headers, $rows);
        
        return 0;
    }
}
