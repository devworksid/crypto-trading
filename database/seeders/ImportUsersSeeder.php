<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ImportUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'id' => 1,
                'name' => 'Administrator',
                'email' => 'admin@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$lhVCgstbjxRmkdyankfqUeKcyK36VUuAr8487Ojr1EqjY9/Y6EnTe',
                'withdrawal_password' => null,
                'role' => 'admin',
                'referral_code' => null,
                'kyc_status' => 'unverified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-09 00:59:45',
                'updated_at' => '2026-08-31 08:22:19',
            ],
            [
                'id' => 2,
                'name' => 'Test User',
                'email' => 'test@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => '2026-08-09 01:02:21',
                'password' => '$2y$12$GS4kYdXWRfjWWTTTL9UT0OPisGFyn.VfAA.0Z3I9BJyAfC3C/nkwW',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'pending',
                'account_status' => 'active',
                'remember_token' => 'sdxVu6OmUpxR9fQ9dBLHD79XloLA0DN2AkDqwy2oJ9O5nRbVTa4bXLmWK1l5',
                'created_at' => '2026-08-09 01:02:21',
                'updated_at' => '2026-08-31 10:35:58',
            ],
            [
                'id' => 27,
                'name' => 'Verified Demo User',
                'email' => 'demo.verified@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$KY1LmtfGL2Q.7Qqhfq6TX.2rg1KV53lDnsAZsSG9cQLMN.I3DHl7W',
                'withdrawal_password' => '$2y$12$e2MVMXnCZL.wTyoW3ewRy.dxctBs76fBgN05qNxBgrMUbMr9xfyb.',
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:51',
                'updated_at' => '2026-08-31 08:22:20',
            ],
            [
                'id' => 28,
                'name' => 'Alex Trader',
                'email' => 'alex.trader@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$wQlje6DyHCWClWxQVZ7.ieX/FPGEjZKgCtA06q9u5slEF.3tjLHP2',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:51',
                'updated_at' => '2026-08-31 08:21:51',
            ],
            [
                'id' => 29,
                'name' => 'Sarah Crypto',
                'email' => 'sarah.crypto@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$xcCEeQnLCO.OfzM5.x.K3OH4AdwHnRZynK8OrDdesNjNJfkaLcFNW',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:51',
                'updated_at' => '2026-08-31 08:21:51',
            ],
            [
                'id' => 30,
                'name' => 'Rian Investor',
                'email' => 'rian.investor@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$hBxSDGtngs1nr6QWBXs.EOJw0O7XnhNk4FtXvbK8BsYOceuzl1Jnq',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:52',
                'updated_at' => '2026-08-31 08:21:52',
            ],
            [
                'id' => 31,
                'name' => 'Dev Trader',
                'email' => 'dev.trader@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$gUolH43wYcqYbAz030LMMekmZa9q5Uc8ChsH6ZKoC1G34a0BT8Tv2',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:52',
                'updated_at' => '2026-08-31 08:21:52',
            ],
            [
                'id' => 32,
                'name' => 'Customer Test',
                'email' => 'customer.test@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$zauJyFIMI5mTmG6bYODIcuX6J14QNSwr3KHOYwoZEV475YpsO3adi',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:21:53',
                'updated_at' => '2026-08-31 08:21:53',
            ],
            [
                'id' => 34,
                'name' => 'Frozen Demo User',
                'email' => 'demo.frozen@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$MhYQ/ZCn1eRpdDl5/QENYu920t40QJNJckl7zTBPCfOVaOf34ATue',
                'withdrawal_password' => '$2y$12$5VbmtEXOLPcST33liBYZnOl..l8zoqH5l3Vshsck0zbWGw/EA.ii6',
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'verified',
                'account_status' => 'frozen',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:22:21',
                'updated_at' => '2026-08-31 08:22:21',
            ],
            [
                'id' => 35,
                'name' => 'KYC Pending Demo User',
                'email' => 'demo.kycpending@example.com',
                'profile_photo' => null,
                'phone' => null,
                'email_verified_at' => null,
                'password' => '$2y$12$i7sBhLDFIJP4Ju/D8MwUi.tedvO/zQWBJrdMqc6Dp7gwokCc4VAoq',
                'withdrawal_password' => null,
                'role' => 'user',
                'referral_code' => null,
                'kyc_status' => 'pending',
                'account_status' => 'active',
                'remember_token' => null,
                'created_at' => '2026-08-31 08:22:21',
                'updated_at' => '2026-08-31 08:22:21',
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['id' => $user['id']],
                $user
            );
        }

        $this->command->info('✅ Successfully imported ' . count($users) . ' users!');
        $this->command->newLine();
        $this->command->info('📋 Users imported:');
        foreach ($users as $user) {
            $this->command->line("   - {$user['name']} ({$user['email']}) - {$user['role']} - KYC: {$user['kyc_status']}");
        }
    }
}
