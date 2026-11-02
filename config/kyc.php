<?php

return [
    /*
    |--------------------------------------------------------------------------
    | KYC Gating
    |--------------------------------------------------------------------------
    |
    | Whether each feature requires users.kyc_status === 'verified' before
    | access is granted. Toggle here instead of hardcoding checks in
    | controllers/middleware. Enforced by App\Http\Middleware\EnsureKycVerified
    | via the 'kyc.verified:<feature>' middleware alias.
    |
    */
    'require_verified_for' => [
        'deposit' => true,
        'withdrawal' => true,
        'trading' => true,
    ],
];
