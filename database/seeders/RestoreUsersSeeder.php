<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Restores 5 accounts from the production users dump (users (2).sql).
 *
 * Idempotent: matches on email and updates in place, otherwise inserts.
 * Uses the query builder (not the User model) so the model's 'hashed'
 * casts never touch these values: password is hashed exactly once here,
 * and bobby's withdrawal_password hash is copied verbatim (not re-hashed)
 * from RESTORE_BOBBY_WITHDRAWAL_HASH in .env. When that is not set, an
 * existing withdrawal_password is left untouched (and a new row gets NULL).
 *
 * admin@gmail.com has no fixed id: id 2 is already used locally by
 * test@example.com, so it gets the next auto-increment id instead.
 *
 * Run: php artisan db:seed --class=RestoreUsersSeeder
 */
class RestoreUsersSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $password = Hash::make('password');

        $users = [
            [
                'id' => null,
                'name' => 'Administrator',
                'email' => 'admin@gmail.com',
                'profile_photo' => null,
                'withdrawal_password' => null,
                'role' => 'admin',
                'kyc_status' => 'unverified',
                'created_at' => '2026-08-14 09:47:33',
                'updated_at' => '2026-09-06 07:30:08',
            ],
            [
                'id' => 7,
                'name' => 'bobby',
                'email' => 'bobby@gmail.com',
                'profile_photo' => 'profile-photos/V5aQGzBB6lRrhgaUgaueIpA3lFSNDQiZaHgwut77.png',
                // Real hash is kept out of git: set RESTORE_BOBBY_WITHDRAWAL_HASH in .env.
                'withdrawal_password' => env('RESTORE_BOBBY_WITHDRAWAL_HASH') ?: null,
                'role' => 'user',
                'kyc_status' => 'verified',
                'created_at' => '2026-08-25 13:56:12',
                'updated_at' => '2026-11-22 02:27:34',
            ],
            [
                'id' => 11,
                'name' => 'Imelda Fransisca irwanto',
                'email' => 'imelfrans82@gmail.com',
                'profile_photo' => null,
                'withdrawal_password' => null,
                'role' => 'user',
                'kyc_status' => 'verified',
                'created_at' => '2026-11-18 22:01:13',
                'updated_at' => '2026-11-18 22:15:18',
            ],
            [
                'id' => 12,
                'name' => 'eko setiawan',
                'email' => '1593578462qaz@gmail.com',
                'profile_photo' => null,
                'withdrawal_password' => null,
                'role' => 'user',
                'kyc_status' => 'unverified',
                'created_at' => '2026-11-18 22:06:38',
                'updated_at' => '2026-11-18 22:06:38',
            ],
            [
                'id' => 13,
                'name' => 'John Gray',
                'email' => 'johngray5934@euploading.com',
                'profile_photo' => null,
                'withdrawal_password' => null,
                'role' => 'user',
                'kyc_status' => 'unverified',
                'created_at' => '2026-11-19 04:38:48',
                'updated_at' => '2026-11-19 04:38:48',
            ],
        ];

        DB::transaction(function () use ($users, $password, $now) {
            foreach ($users as $user) {
                $values = [
                    'name' => $user['name'],
                    'profile_photo' => $user['profile_photo'],
                    'password' => $password,
                    'withdrawal_password' => $user['withdrawal_password'],
                    'role' => $user['role'],
                    'kyc_status' => $user['kyc_status'],
                    'account_status' => 'active',
                    'email_verified_at' => $now,
                    'created_at' => $user['created_at'],
                    'updated_at' => $user['updated_at'],
                ];

                $exists = DB::table('users')->where('email', $user['email'])->exists();

                // Never wipe an existing withdrawal password when no hash is provided.
                if ($exists && $values['withdrawal_password'] === null) {
                    unset($values['withdrawal_password']);
                }

                // Only set the id on insert, and only if that id is still free.
                if (! $exists && $user['id'] !== null
                    && ! DB::table('users')->where('id', $user['id'])->exists()) {
                    $values['id'] = $user['id'];
                }

                DB::table('users')->updateOrInsert(['email' => $user['email']], $values);
            }
        });
    }
}
