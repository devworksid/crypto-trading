<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKycVerified
{
    /**
     * Block access to a feature when config('kyc.require_verified_for.<feature>')
     * is true and the user's KYC has not been verified.
     *
     * Usage: ->middleware('kyc.verified:withdrawal')
     */
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (! config("kyc.require_verified_for.{$feature}", false)) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || $user->kyc_status !== 'verified') {
            return redirect()->route('kyc.show')->with('error', 'kyc-required');
        }

        return $next($request);
    }
}
