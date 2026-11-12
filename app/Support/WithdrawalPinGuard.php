<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Checks a 6-digit withdrawal PIN with a per-account attempt limit. Only
 * 1,000,000 combinations exist, so without a limit a hijacked session could
 * brute-force the PIN through the withdrawal or change-PIN form. Keyed on the
 * user, not the IP: behind the CDN many visitors can share one address.
 */
class WithdrawalPinGuard
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 900;

    public static function check(User $user, string $pin, string $field = 'withdrawal_password'): bool
    {
        $key = 'withdrawal-pin:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            throw ValidationException::withMessages([
                $field => "Terlalu banyak percobaan password penarikan. Coba lagi dalam {$minutes} menit.",
            ]);
        }

        if (! Hash::check($pin, (string) $user->withdrawal_password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);

            return false;
        }

        RateLimiter::clear($key);

        return true;
    }
}
