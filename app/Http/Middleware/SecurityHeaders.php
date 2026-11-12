<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser security headers for every web response.
 *
 * CSP is limited to frame-ancestors for now: the pages embed TradingView
 * widgets and inline scripts, so a full script-src policy needs its own
 * rollout. Camera and microphone stay allowed for self because chat records
 * voice notes and video.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // PHP adds X-Powered-By (with its version) when expose_php is on.
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(self), geolocation=(), payment=()',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ];

        // Behind the Hostinger CDN the origin request may arrive as plain
        // HTTP, so isSecure() alone would never send HSTS in production.
        // Browsers ignore HSTS received over HTTP, so this is safe.
        if ($request->isSecure() || app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
